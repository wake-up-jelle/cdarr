<?php

namespace App\Actions;

use App\Models\Setting;

final class RegenerateApiKey
{
    public function handle(): string
    {
        $key = EnsureApiKey::generate();
        Setting::write(EnsureApiKey::SETTING, $key);

        return $key;
    }
}
