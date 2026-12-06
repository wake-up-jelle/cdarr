<?php

namespace App\Http\Controllers\Settings;

use App\Actions\RegenerateApiKey;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class RegenerateApiKeyController extends Controller
{
    public function __invoke(RegenerateApiKey $regenerateApiKey): RedirectResponse
    {
        $regenerateApiKey->handle();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('API key regenerated.')]);

        return back();
    }
}
