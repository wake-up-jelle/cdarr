<?php

namespace App\Http\Controllers\Settings;

use App\Enums\ArrType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ArrPathMappingRequest;
use App\Models\ArrPathMapping;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ArrPathMappingController extends Controller
{
    public function store(ArrPathMappingRequest $request, ArrType $type): RedirectResponse
    {
        ArrPathMapping::query()->create($request->safe()->only(['arr_connection_id', 'remote_path', 'local_path']));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Remote path mapping added.')]);

        return back();
    }

    public function update(ArrPathMappingRequest $request, ArrType $type, ArrPathMapping $arrPathMapping): RedirectResponse
    {
        abort_unless($arrPathMapping->arrConnection?->type === $type, 404);

        $arrPathMapping->update($request->safe()->only(['arr_connection_id', 'remote_path', 'local_path']));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Remote path mapping saved.')]);

        return back();
    }

    public function destroy(ArrType $type, ArrPathMapping $arrPathMapping): RedirectResponse
    {
        abort_unless($arrPathMapping->arrConnection?->type === $type, 404);

        $arrPathMapping->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Remote path mapping deleted.')]);

        return back();
    }
}
