<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\HandleArrWebhook;
use App\Actions\ParseArrWebhook;
use App\Http\Controllers\Controller;
use App\Models\ArrConnection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ArrWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        ArrConnection $arrConnection,
        ParseArrWebhook $parseArrWebhook,
        HandleArrWebhook $handleArrWebhook,
    ): JsonResponse {
        $request->validate([
            'eventType' => ['required', 'string'],
        ]);

        $event = $parseArrWebhook->handle($arrConnection->type, $request->all());

        return response()->json($handleArrWebhook->handle($arrConnection, $event));
    }
}
