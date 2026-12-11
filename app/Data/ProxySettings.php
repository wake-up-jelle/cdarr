<?php

namespace App\Data;

use App\Enums\CertificateValidation;
use App\Enums\ProxyType;
use App\Models\Setting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\IpUtils;

final readonly class ProxySettings
{
    public const string ENABLED = 'proxy_enabled';

    public const string TYPE = 'proxy_type';

    public const string HOSTNAME = 'proxy_hostname';

    public const string PORT = 'proxy_port';

    public const string USERNAME = 'proxy_username';

    public const string PASSWORD = 'proxy_password';

    public const string BYPASS_FILTER = 'proxy_bypass_filter';

    public const string BYPASS_LOCAL_ADDRESSES = 'proxy_bypass_local_addresses';

    public const int DEFAULT_PORT = 8080;

    public function __construct(
        public bool $enabled = false,
        public ProxyType $type = ProxyType::Http,
        public string $hostname = '',
        public int $port = self::DEFAULT_PORT,
        public string $username = '',
        #[\SensitiveParameter] public string $password = '',
        public string $bypassFilter = '',
        public bool $bypassLocalAddresses = true,
    ) {}

    public static function current(): self
    {
        try {
            $values = Setting::query()
                ->whereIn('key', [
                    self::ENABLED,
                    self::TYPE,
                    self::HOSTNAME,
                    self::PORT,
                    self::USERNAME,
                    self::PASSWORD,
                    self::BYPASS_FILTER,
                    self::BYPASS_LOCAL_ADDRESSES,
                ])
                ->pluck('value', 'key');
        } catch (QueryException) {
            return new self;
        }

        $port = $values->get(self::PORT);
        $bypassLocal = $values->get(self::BYPASS_LOCAL_ADDRESSES);

        return new self(
            enabled: $values->get(self::ENABLED) === '1',
            type: ProxyType::tryFrom((string) ($values->get(self::TYPE) ?? '')) ?? ProxyType::Http,
            hostname: trim((string) ($values->get(self::HOSTNAME) ?? '')),
            port: is_numeric($port) && (int) $port >= 1 && (int) $port <= 65535
                ? (int) $port
                : self::DEFAULT_PORT,
            username: trim((string) ($values->get(self::USERNAME) ?? '')),
            password: self::decryptPassword($values->get(self::PASSWORD)),
            bypassFilter: trim((string) ($values->get(self::BYPASS_FILTER) ?? '')),
            bypassLocalAddresses: $bypassLocal === null ? true : $bypassLocal === '1',
        );
    }

    public function save(): void
    {
        $hostname = trim($this->hostname);
        $username = trim($this->username);
        $password = $username === '' ? '' : $this->password;
        $bypassFilter = trim($this->bypassFilter);

        DB::transaction(function () use ($hostname, $username, $password, $bypassFilter): void {
            Setting::write(self::ENABLED, $this->enabled ? '1' : '0');
            Setting::write(self::TYPE, $this->type->value);
            Setting::write(self::PORT, (string) $this->port);
            Setting::write(self::BYPASS_LOCAL_ADDRESSES, $this->bypassLocalAddresses ? '1' : '0');

            $this->writeOrForget(self::HOSTNAME, $hostname);
            $this->writeOrForget(self::USERNAME, $username);
            $this->writeOrForget(self::BYPASS_FILTER, $bypassFilter);

            if ($password !== '') {
                Setting::write(self::PASSWORD, Crypt::encryptString($password));
            } else {
                Setting::forget(self::PASSWORD);
            }
        });
    }

    public function proxyUrlFor(string $url): ?string
    {
        $hostname = trim($this->hostname);

        if (! $this->enabled || $hostname === '') {
            return null;
        }

        if ($this->bypassLocalAddresses && CertificateValidation::isLocalUrl($url)) {
            return null;
        }

        if ($this->matchesBypassFilter($url)) {
            return null;
        }

        $credentials = ($this->username !== '' && $this->password !== '')
            ? rawurlencode($this->username).':'.rawurlencode($this->password).'@'
            : '';

        $host = Str::contains($hostname, ':') && ! Str::startsWith($hostname, '[')
            ? "[{$hostname}]"
            : $hostname;

        return "{$this->type->scheme()}://{$credentials}{$host}:{$this->port}";
    }

    /**
     * @return array{
     *     proxyEnabled: bool,
     *     proxyType: string,
     *     proxyHostname: string,
     *     proxyPort: int,
     *     proxyUsername: string,
     *     hasProxyPassword: bool,
     *     proxyBypassFilter: string,
     *     proxyBypassLocalAddresses: bool,
     * }
     */
    public function toArray(): array
    {
        return [
            'proxyEnabled' => $this->enabled,
            'proxyType' => $this->type->value,
            'proxyHostname' => $this->hostname,
            'proxyPort' => $this->port,
            'proxyUsername' => $this->username,
            'hasProxyPassword' => $this->password !== '',
            'proxyBypassFilter' => $this->bypassFilter,
            'proxyBypassLocalAddresses' => $this->bypassLocalAddresses,
        ];
    }

    private function matchesBypassFilter(string $url): bool
    {
        if ($this->bypassFilter === '') {
            return false;
        }

        $host = parse_url($url, PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            return false;
        }

        $host = Str::lower(trim($host, '[]'));
        $isIp = filter_var($host, FILTER_VALIDATE_IP) !== false;

        return Str::of($this->bypassFilter)
            ->explode(',')
            ->map(fn (string $entry): string => Str::lower(trim($entry)))
            ->filter(fn (string $entry): bool => $entry !== '')
            ->contains(function (string $pattern) use ($host, $isIp): bool {
                if ($pattern === '*') {
                    return true;
                }

                if ($isIp && $this->isIpOrCidr($pattern)) {
                    return IpUtils::checkIp($host, $pattern);
                }

                if (Str::startsWith($pattern, '*.')) {
                    $suffix = Str::after($pattern, '*.');

                    return $host === $suffix || Str::endsWith($host, ".{$suffix}");
                }

                if (Str::contains($pattern, '*')) {
                    return Str::is($pattern, $host);
                }

                return $host === $pattern;
            });
    }

    private function isIpOrCidr(string $pattern): bool
    {
        $ip = Str::before($pattern, '/');

        return filter_var($ip, FILTER_VALIDATE_IP) !== false;
    }

    private function writeOrForget(string $key, string $value): void
    {
        if ($value !== '') {
            Setting::write($key, $value);
        } else {
            Setting::forget($key);
        }
    }

    private static function decryptPassword(mixed $stored): string
    {
        if (! is_string($stored) || $stored === '') {
            return '';
        }

        try {
            return Crypt::decryptString($stored);
        } catch (DecryptException) {
            return '';
        }
    }
}
