<?php

namespace App\Http\Controllers\Settings;

use App\Actions\EnsureApiKey;
use App\Actions\SetupArrWebhook;
use App\Enums\ArrType;
use App\Exceptions\ArrConnectionFailed;
use App\Http\Controllers\Controller;
use App\Models\ArrConnection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SetupArrWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        ArrType $type,
        ArrConnection $arrConnection,
        EnsureApiKey $ensureApiKey,
        SetupArrWebhook $setupArrWebhook,
    ): JsonResponse {
        abort_unless($arrConnection->type === $type, 404);

        $request->validate(
            ['cdarr_url' => ['required', 'url:http,https']],
            [],
            ['cdarr_url' => 'Cdarr URL'],
        );

        $cdarrUrl = Str::rtrim($request->string('cdarr_url')->toString(), '/');
        $webhookUrl = $cdarrUrl.route('api.v1.webhook', ['arrConnection' => $arrConnection->id, 'apikey' => $ensureApiKey->handle()], absolute: false);

        try {
            $result = $setupArrWebhook->handle($arrConnection, $webhookUrl);
        } catch (ArrConnectionFailed $exception) {
            return response()->json(['successful' => false, 'message' => $exception->getMessage()]);
        }

        $arrConnection->update(['cdarr_url' => $cdarrUrl]);

        $verb = $result->action === 'created' ? 'Created' : 'Updated';

        return response()->json([
            'successful' => true,
            'action' => $result->action,
            'message' => "{$verb} webhook \"{$result->notification->name}\" in {$arrConnection->name}.",
        ]);
    }
}
