<?php

namespace App\Http\Requests\Settings;

use App\Data\UiSettings;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UiSettingsUpdateRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'short_date_format' => ['required', 'string', Rule::in(array_keys(UiSettings::SHORT_DATE_FORMATS))],
            'long_date_format' => ['required', 'string', Rule::in(array_keys(UiSettings::LONG_DATE_FORMATS))],
            'time_format' => ['required', 'string', Rule::in(array_keys(UiSettings::TIME_FORMATS))],
            'show_relative_dates' => ['required', 'boolean'],
        ];
    }
}
