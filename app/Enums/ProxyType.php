<?php

namespace App\Enums;

enum ProxyType: string
{
    case Http = 'http';
    case Socks4 = 'socks4';
    case Socks5 = 'socks5';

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
            self::Http => 'HTTP(S)',
            self::Socks4 => 'Socks4',
            self::Socks5 => 'Socks5 (Support TOR)',
        };
    }

    public function scheme(): string
    {
        return match ($this) {
            self::Http => 'http',
            self::Socks4 => 'socks4',
            self::Socks5 => 'socks5h', // resolves hostnames through the SOCKS5 proxy so TOR/.onion and remote DNS work
        };
    }
}
