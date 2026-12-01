<?php

use App\Http\Integrations\Arr\Requests\GetApiInfo;
use App\Http\Integrations\Arr\Requests\GetRootFolders;
use App\Http\Integrations\Arr\Requests\GetSystemStatus;
use App\Models\ArrConnection;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

test('tests every enabled connection and shows what it found', function () {
    ArrConnection::factory()->create(['name' => 'Radarr 4K']);
    ArrConnection::factory()->create(['name' => 'Old Radarr', 'enabled' => false]);
    Saloon::fake([
        GetApiInfo::class => MockResponse::make(['current' => 'v3']),
        GetSystemStatus::class => MockResponse::make(['appName' => 'Radarr', 'version' => '7.0.3']),
        GetRootFolders::class => MockResponse::make([['path' => '/movies', 'accessible' => true]]),
    ]);

    $this->artisan('cdarr:arr-test')
        ->expectsOutputToContain('Radarr 7.0.3 · API v3')
        ->expectsOutputToContain('Root folder /movies')
        ->doesntExpectOutputToContain('Old Radarr')
        ->assertSuccessful();
});

test('fails when a connection does not work', function () {
    ArrConnection::factory()->create(['name' => 'Radarr']);
    Saloon::fake([GetApiInfo::class => MockResponse::make(status: 401)]);

    $this->artisan('cdarr:arr-test')
        ->expectsOutputToContain('Radarr rejected the API key.')
        ->assertFailed();
});
