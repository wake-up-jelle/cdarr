<?php

namespace App\Actions;

use App\Data\ArrCommand;
use App\Enums\ArrType;
use App\Http\Integrations\Arr\Requests\TriggerCommand;
use App\Models\Conversion;
use Illuminate\Support\Facades\Log;
use JsonException;
use Saloon\Exceptions\SaloonException;

final readonly class RescanArrItem
{
    public function handle(Conversion $conversion): ?ArrCommand
    {
        $connection = $conversion->arrConnection;

        if ($connection === null || ! $connection->enabled || $conversion->arr_entity_id === null) {
            return null;
        }

        [$commandName, $parameters] = match ($connection->type) {
            ArrType::Radarr => ['RescanMovie', ['movieId' => $conversion->arr_entity_id]],
            ArrType::Sonarr => ['RescanSeries', ['seriesId' => $conversion->arr_entity_id]],
        };

        $apiVersion = $connection->api_version ?? 'v3';
        $request = new TriggerCommand($apiVersion, $commandName, $parameters);

        try {
            return $request->createDtoFromResponse($connection->connector()->send($request));
        } catch (SaloonException|JsonException $exception) {
            Log::warning("Could not trigger {$commandName} in {$connection->name}.", [
                'connection' => $connection->name,
                'type' => $connection->type->value,
                'entity_id' => $conversion->arr_entity_id,
                'error' => $exception->getMessage(),
            ]);

            return null;
        }
    }
}
