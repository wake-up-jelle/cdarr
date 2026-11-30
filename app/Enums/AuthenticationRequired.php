<?php

namespace App\Enums;

use App\Models\Setting;

enum AuthenticationRequired: string
{
    case Enabled = 'enabled';
    case DisabledForLocalAddresses = 'disabled_for_local_addresses';
    case External = 'external';

    private const string SETTING = 'authentication_required';

    public static function current(): self
    {
        return self::tryFrom((string) Setting::read(self::SETTING)) ?? self::Enabled;
    }

    public function save(): void
    {
        Setting::write(self::SETTING, $this->value);
    }

    public static function forget(): void
    {
        Setting::forget(self::SETTING);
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
            self::External => 'External (handled by a reverse proxy)',
        };
    }
}
