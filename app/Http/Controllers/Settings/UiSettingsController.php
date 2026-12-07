<?php

namespace App\Http\Controllers\Settings;

use App\Data\UiSettings;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UiSettingsUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class UiSettingsController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('settings/Ui', [
            ...UiSettings::current()->toArray(),
            'shortDateFormatOptions' => UiSettings::shortDateFormatOptions(),
            'longDateFormatOptions' => UiSettings::longDateFormatOptions(),
            'timeFormatOptions' => UiSettings::timeFormatOptions(),
        ]);
    }

    public function update(UiSettingsUpdateRequest $request): RedirectResponse
    {
        new UiSettings(
            shortDateFormat: $request->string('short_date_format')->toString(),
            longDateFormat: $request->string('long_date_format')->toString(),
            timeFormat: $request->string('time_format')->toString(),
            showRelativeDates: $request->boolean('show_relative_dates'),
        )->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Settings saved.')]);

        return back();
    }
}
