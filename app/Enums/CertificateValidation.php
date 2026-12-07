<?php

namespace App\Enums;

use App\Models\Setting;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\IpUtils;

enum CertificateValidation: string
{
    case Enabled = 'enabled';
    case DisabledForLocalAddresses = 'disabled_for_local_addresses';
    case Disabled = 'disabled';

    private const string SETTING = 'certificate_validation';

    private const array LOCAL_SUBNETS = [
        '127.0.0.0/8',
        '10.0.0.0/8',
        '172.16.0.0/12',
        '192.168.0.0/16',
        '169.254.0.0/16',
        '::1/128',
        'fe80::/10',
        'fc00::/7',
        'fec0::/10',
    ];

    public static function current(): self
    {
        try {
            return self::tryFrom((string) Setting::read(self::SETTING)) ?? self::Enabled;
        } catch (QueryException) {
            return self::Enabled;
        }
    }

    public function save(): void
    {
        Setting::write(self::SETTING, $this->value);
    }

    public static function forget(): void
    {
        Setting::forget(self::SETTING);
    }

    public function shouldVerify(string $url): bool
    {
        return match ($this) {
            self::Enabled => true,
            self::Disabled => false,
            self::DisabledForLocalAddresses => ! self::isLocalUrl($url),
        };
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->map(fn (self $case): array => ['value' => $case->value, 'label' => $case->label()])
            ->all();
    }

    public function label(): string
    {
        return match ($this) {
            self::Enabled => 'Enabled',
            self::DisabledForLocalAddresses => 'Disabled for Local Addresses',
            self::Disabled => 'Disabled',
        };
    }

    private static function isLocalUrl(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            return false;
        }

        $host = Str::lower(trim($host, '[]'));

        if ($host === 'localhost' || ! Str::contains($host, '.') || Str::endsWith($host, ['.local', '.lan', '.internal', '.home.arpa'])) {
            return true;
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return IpUtils::checkIp($host, self::LOCAL_SUBNETS);
        }

        return false;
    }
}
