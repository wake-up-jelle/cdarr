<?php

namespace App\Http\Controllers\Settings;

use App\Actions\TestArrConnection;
use App\Enums\ArrType;
use App\Exceptions\ArrConnectionFailed;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ArrConnectionRequest;
use App\Models\ArrConnection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ArrConnectionController extends Controller
{
    public function index(ArrType $type): Response
    {
        return Inertia::render('settings/ArrConnections', [
            'type' => $type->value,
            'label' => $type->label(),
            'defaultUrl' => $type->defaultUrl(),
            'connections' => ArrConnection::query()
                ->where('type', $type)
                ->orderBy('name')
                ->get()
                ->map(fn (ArrConnection $connection): array => [
                    'id' => $connection->id,
                    'name' => $connection->name,
                    'url' => $connection->url,
                    'enabled' => $connection->enabled,
                    'apiVersion' => $connection->api_version,
                ]),
        ]);
    }

    public function store(ArrConnectionRequest $request, ArrType $type, TestArrConnection $testArrConnection): RedirectResponse
    {
        $apiKey = $request->string('api_key')->toString();

        ArrConnection::query()->create([
            ...$request->safe()->only(['name', 'url', 'enabled']),
            'type' => $type,
            'api_key' => $apiKey,
            'api_version' => $this->apiVersion($request, $type, $apiKey, $testArrConnection),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':type connection added.', ['type' => $type->label()])]);

        return back();
    }

    public function update(ArrConnectionRequest $request, ArrType $type, ArrConnection $arrConnection, TestArrConnection $testArrConnection): RedirectResponse
    {
        abort_unless($arrConnection->type === $type, 404);

        $apiKey = $request->filled('api_key') ? $request->string('api_key')->toString() : $arrConnection->api_key;

        $arrConnection->update([
            ...$request->safe()->only(['name', 'url', 'enabled']),
            'api_key' => $apiKey,
            'api_version' => $this->apiVersion($request, $type, $apiKey, $testArrConnection) ?? $arrConnection->api_version,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':type connection saved.', ['type' => $type->label()])]);

        return back();
    }

    public function destroy(ArrType $type, ArrConnection $arrConnection): RedirectResponse
    {
        abort_unless($arrConnection->type === $type, 404);

        $arrConnection->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':type connection deleted.', ['type' => $type->label()])]);

        return back();
    }

    private function apiVersion(ArrConnectionRequest $request, ArrType $type, #[\SensitiveParameter] string $apiKey, TestArrConnection $testArrConnection): ?string
    {
        if (! $request->boolean('enabled')) {
            return null;
        }

        try {
            return $testArrConnection->handle($type, $request->string('url')->toString(), $apiKey)->apiVersion;
        } catch (ArrConnectionFailed $exception) {
            throw ValidationException::withMessages(['connection' => $exception->getMessage()]);
        }
    }
}
