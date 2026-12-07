<?php

use App\Data\UiSettings;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests can not view or update UI settings', function () {
    User::factory()->create();

    $this->get(route('settings.ui.edit'))->assertRedirect(route('login'));
    $this->put(route('settings.ui.update'), [
        'short_date_format' => 'YYYY-MM-DD',
        'long_date_format' => 'dddd, D MMMM YYYY',
        'time_format' => 'HH:mm',
        'show_relative_dates' => false,
    ])->assertRedirect(route('login'));

    expect(UiSettings::current()->shortDateFormat)->toBe(UiSettings::DEFAULT_SHORT_DATE_FORMAT);
});

test('shows default UI settings and shares them across Inertia pages', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('settings.ui.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/Ui')
            ->where('shortDateFormat', 'MMM D YYYY')
            ->where('longDateFormat', 'dddd, MMMM D YYYY')
            ->where('timeFormat', 'h(:mm)a')
            ->where('showRelativeDates', true)
            ->has('shortDateFormatOptions', 6)
            ->has('longDateFormatOptions', 2)
            ->has('timeFormatOptions', 2)
            ->where('uiSettings', [
                'shortDateFormat' => 'MMM D YYYY',
                'longDateFormat' => 'dddd, MMMM D YYYY',
                'timeFormat' => 'h(:mm)a',
                'showRelativeDates' => true,
            ]),
        );
});

test('saves UI settings', function () {
    $this->actingAs(User::factory()->create())
        ->from(route('settings.ui.edit'))
        ->put(route('settings.ui.update'), [
            'short_date_format' => 'YYYY-MM-DD',
            'long_date_format' => 'dddd, D MMMM YYYY',
            'time_format' => 'HH:mm',
            'show_relative_dates' => false,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('settings.ui.edit'))
        ->assertInertiaFlash('toast.type', 'success');

    $settings = UiSettings::current();

    expect($settings->shortDateFormat)->toBe('YYYY-MM-DD')
        ->and($settings->longDateFormat)->toBe('dddd, D MMMM YYYY')
        ->and($settings->timeFormat)->toBe('HH:mm')
        ->and($settings->showRelativeDates)->toBeFalse();
});

test('rejects unknown date and time formats', function () {
    $this->actingAs(User::factory()->create())
        ->put(route('settings.ui.update'), [
            'short_date_format' => 'invalid',
            'long_date_format' => 'invalid',
            'time_format' => 'invalid',
            'show_relative_dates' => 'nope',
        ])
        ->assertSessionHasErrors([
            'short_date_format',
            'long_date_format',
            'time_format',
            'show_relative_dates',
        ]);
});
