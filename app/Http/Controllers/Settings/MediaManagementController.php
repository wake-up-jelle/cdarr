<?php

namespace App\Http\Controllers\Settings;

use App\Data\MediaManagementSettings;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\MediaManagementSettingsUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class MediaManagementController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('settings/MediaManagement', MediaManagementSettings::current()->toArray());
    }

    public function update(MediaManagementSettingsUpdateRequest $request): RedirectResponse
    {
        new MediaManagementSettings(
            recycleBin: $request->boolean('recycle_bin'),
            recycleBinCleanupDays: $request->integer('recycle_bin_cleanup_days'),
            skipFreeSpaceCheck: $request->boolean('skip_free_space_check'),
            minimumFreeSpaceMb: $request->integer('minimum_free_space_mb'),
        )->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Settings saved.')]);

        return back();
    }
}
