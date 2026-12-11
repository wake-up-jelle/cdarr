<?php

namespace App\Http\Integrations\Arr;

use App\Data\ProxySettings;
use App\Enums\CertificateValidation;
use Saloon\Http\Auth\HeaderAuthenticator;
use Saloon\Http\Connector;
use Saloon\Traits\Plugins\AcceptsJson;
use Saloon\Traits\Plugins\AlwaysThrowOnErrors;
use Saloon\Traits\Plugins\HasTimeout;

class ArrConnector extends Connector
{
    use AcceptsJson;
    use AlwaysThrowOnErrors;
    use HasTimeout;

    protected int $connectTimeout = 5;

    protected int $requestTimeout = 30;

    public function __construct(
        protected readonly string $url,
        #[\SensitiveParameter] protected readonly string $apiKey,
    ) {}

    public function resolveBaseUrl(): string
    {
        return rtrim($this->url, '/');
    }

    protected function defaultAuth(): HeaderAuthenticator
    {
        return new HeaderAuthenticator($this->apiKey, 'X-Api-Key');
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultConfig(): array
    {
        $config = [
            'verify' => CertificateValidation::current()->shouldVerify($this->url),
        ];

        $proxy = ProxySettings::current()->proxyUrlFor($this->url);

        if ($proxy !== null) {
            $config['proxy'] = $proxy;
        }

        return $config;
    }
}
