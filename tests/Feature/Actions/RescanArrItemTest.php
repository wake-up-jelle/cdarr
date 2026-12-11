<?php

use App\Actions\RescanArrItem;
use App\Http\Integrations\Arr\Requests\TriggerCommand;
use App\Models\ArrConnection;
use App\Models\Conversion;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\PendingRequest;
use Saloon\Laravel\Facades\Saloon;

test('triggers RescanMovie with movieId in Radarr', function () {
    $radarr = ArrConnection::factory()->create([
        'name' => 'Radarr 4K',
        'url' => 'http://radarr:7878',
        'api_version' => 'v3',
    ]);
    $conversion = Conversion::factory()->create([
        'arr_connection_id' => $radarr->id,
        'arr_entity_id' => 42,
    ]);

    Saloon::fake([
        'http://radarr:7878/api/v3/command' => fn (PendingRequest $request): MockResponse => $request->body()?->all() === ['name' => 'RescanMovie', 'movieId' => 42]
            ? MockResponse::make(['id' => 101, 'name' => 'RescanMovie', 'status' => 'queued'], 201)
            : MockResponse::make(status: 400),
    ]);

    $command = app(RescanArrItem::class)->handle($conversion);

    expect($command?->id)->toBe(101)
        ->and($command?->name)->toBe('RescanMovie')
        ->and($command?->status)->toBe('queued');
});

test('triggers RescanSeries with seriesId in Sonarr using its API version', function () {
    $sonarr = ArrConnection::factory()->sonarr()->create([
        'name' => 'Sonarr',
        'url' => 'http://sonarr:8989',
        'api_version' => 'v5',
    ]);
    $conversion = Conversion::factory()->create([
        'arr_connection_id' => $sonarr->id,
        'arr_entity_id' => 77,
    ]);

    Saloon::fake([
        'http://sonarr:8989/api/v5/command' => fn (PendingRequest $request): MockResponse => $request->body()?->all() === ['name' => 'RescanSeries', 'seriesId' => 77]
            ? MockResponse::make(['id' => 202, 'name' => 'RescanSeries', 'status' => 'queued'], 201)
            : MockResponse::make(status: 400),
    ]);

    $command = app(RescanArrItem::class)->handle($conversion);

    expect($command?->id)->toBe(202)
        ->and($command?->name)->toBe('RescanSeries');
});

test('skips rescanning for manual conversions, missing entity IDs or disabled connections', function (Closure $makeConversion) {
    Saloon::fake([]);

    expect(app(RescanArrItem::class)->handle($makeConversion()))->toBeNull();
})->with([
    'manual conversion' => [fn () => Conversion::factory()->create(['arr_connection_id' => null, 'arr_entity_id' => null])],
    'missing entity id' => [fn () => Conversion::factory()->create([
        'arr_connection_id' => ArrConnection::factory()->create()->id,
        'arr_entity_id' => null,
    ])],
    'disabled connection' => [fn () => Conversion::factory()->create([
        'arr_connection_id' => ArrConnection::factory()->create(['enabled' => false])->id,
        'arr_entity_id' => 12,
    ])],
]);

test('returns null when the arr cannot be reached', function () {
    $radarr = ArrConnection::factory()->create(['name' => 'Radarr 4K']);
    $conversion = Conversion::factory()->create([
        'arr_connection_id' => $radarr->id,
        'arr_entity_id' => 42,
    ]);

    Saloon::fake([
        TriggerCommand::class => MockResponse::make(status: 500),
    ]);

    expect(app(RescanArrItem::class)->handle($conversion))->toBeNull();
});
