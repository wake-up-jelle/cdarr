<?php

namespace App\Enums;

use App\Models\Setting;
use Illuminate\Support\Facades\Log;

enum LogLevel: string
{
    case Info = 'info';
    case Debug = 'debug';
    case Warning = 'warning';

    private const string SETTING = 'log_level';

    public static function current(): self
    {
        return self::tryFrom((string) Setting::read(self::SETTING)) ?? self::Debug;
    }

    public function save(): void
    {
        Setting::write(self::SETTING, $this->value);
        $this->apply();
    }

    public static function forget(): void
    {
        Setting::forget(self::SETTING);
        self::Debug->apply();
    }

    public function apply(): void
    {
        config([
            'logging.channels.daily.level' => $this->value,
            'logging.channels.stderr.level' => $this->value,
        ]);

        Log::forgetChannel('stack');
        Log::forgetChannel('daily');
        Log::forgetChannel('stderr');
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
            self::Info => 'Info',
            self::Debug => 'Debug',
            self::Warning => 'Warning',
        };
    }
}
