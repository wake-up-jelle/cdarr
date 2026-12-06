<?php

namespace App\Actions;

use App\Models\Setting;
use Illuminate\Support\Facades\DB;

final class EnsureApiKey
{
    public const string SETTING = 'api_key';

    public function handle(): string
    {
        $existing = Setting::read(self::SETTING);

        if (filled($existing)) {
            return (string) $existing;
        }

        return DB::transaction(function (): string {
            $setting = Setting::query()->firstOrCreate(
                ['key' => self::SETTING],
                ['value' => self::generate()],
            );

            if (blank($setting->value)) {
                $setting->update(['value' => self::generate()]);
            }

            return (string) $setting->value;
        });
    }

    public static function generate(): string
    {
        return bin2hex(random_bytes(16));
    }
}
