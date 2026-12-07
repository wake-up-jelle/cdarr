<?php

use App\Data\MediaManagementSettings;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests can not view or update media management settings', function () {
    User::factory()->create();

    $this->get(route('settings.media-management.edit'))->assertRedirect(route('login'));
    $this->put(route('settings.media-management.update'), [
        'recycle_bin' => true,
        'recycle_bin_cleanup_days' => 14,
        'skip_free_space_check' => true,
        'minimum_free_space_mb' => 250,
    ])->assertRedirect(route('login'));

    expect(MediaManagementSettings::current()->recycleBin)->toBeFalse();
});

test('shows default media management settings', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('settings.media-management.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/MediaManagement')
            ->where('recycleBin', false)
            ->where('recycleBinCleanupDays', 7)
            ->where('skipFreeSpaceCheck', false)
            ->where('minimumFreeSpaceMb', 100)
            ->where('preserveFileDate', false)
            ->where('setPermissions', false)
            ->where('chmodFile', '0664')
            ->where('chownGroup', ''),
        );
});

test('saves media management settings', function () {
    $this->actingAs(User::factory()->create())
        ->from(route('settings.media-management.edit'))
        ->put(route('settings.media-management.update'), [
            'recycle_bin' => true,
            'recycle_bin_cleanup_days' => 14,
            'skip_free_space_check' => true,
            'minimum_free_space_mb' => 500,
            'preserve_file_date' => true,
            'set_permissions' => true,
            'chmod_file' => '0660',
            'chown_group' => 'media',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('settings.media-management.edit'))
        ->assertInertiaFlash('toast.type', 'success');

    $settings = MediaManagementSettings::current();

    expect($settings->recycleBin)->toBeTrue()
        ->and($settings->recycleBinCleanupDays)->toBe(14)
        ->and($settings->skipFreeSpaceCheck)->toBeTrue()
        ->and($settings->minimumFreeSpaceMb)->toBe(500)
        ->and($settings->preserveFileDate)->toBeTrue()
        ->and($settings->setPermissions)->toBeTrue()
        ->and($settings->chmodFile)->toBe('0660')
        ->and($settings->chownGroup)->toBe('media');
});

test('rejects invalid media management settings', function () {
    $this->actingAs(User::factory()->create())
        ->put(route('settings.media-management.update'), [
            'recycle_bin' => 'maybe',
            'recycle_bin_cleanup_days' => -1,
            'skip_free_space_check' => false,
            'minimum_free_space_mb' => -50,
            'chmod_file' => '999',
            'chown_group' => 'bad group!',
        ])
        ->assertSessionHasErrors([
            'recycle_bin',
            'recycle_bin_cleanup_days',
            'minimum_free_space_mb',
            'chmod_file',
            'chown_group',
        ]);
});
