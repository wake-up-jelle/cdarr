<?php

use App\Enums\ArrType;
use App\Http\Integrations\Arr\Requests\GetApiInfo;
use App\Http\Integrations\Arr\Requests\GetRootFolders;
use App\Http\Integrations\Arr\Requests\GetSystemStatus;
use App\Models\ArrConnection;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

function fakeWorkingRadarr(string $apiVersion = 'v3'): void
{
    Saloon::fake([
        GetApiInfo::class => MockResponse::make(['current' => $apiVersion]),
        GetSystemStatus::class => MockResponse::make(['appName' => 'Radarr', 'instanceName' => 'Radarr 4K', 'version' => '7.0.3.10918']),
        GetRootFolders::class => MockResponse::make([['path' => '/movies', 'accessible' => true, 'freeSpace' => 1000]]),
    ]);
}

test('lists the connections of one arr type without their API keys', function () {
    ArrConnection::factory()->create(['name' => 'Radarr 4K', 'api_key' => 'radarr-secret']);
    ArrConnection::factory()->sonarr()->create(['name' => 'Sonarr']);

    $this->get(route('settings.arr.index', 'radarr'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/ArrConnections')
            ->where('type', 'radarr')
            ->has('connections', 1)
            ->where('connections.0.name', 'Radarr 4K')
            ->missing('connections.0.api_key'),
        )
        ->assertDontSee('radarr-secret');
});

test('adds a connection after testing it, and stores the API key encrypted', function () {
    fakeWorkingRadarr();

    $this->from(route('settings.arr.index', 'radarr'))
        ->post(route('settings.arr.store', 'radarr'), ['name' => 'Radarr 4K', 'url' => 'http://radarr:7878', 'api_key' => 'radarr-secret', 'enabled' => true])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('settings.arr.index', 'radarr'));

    $connection = ArrConnection::query()->sole();
    expect($connection->type)->toBe(ArrType::Radarr)
        ->and($connection->api_key)->toBe('radarr-secret')
        ->and($connection->api_version)->toBe('v3')
        ->and(DB::table('arr_connections')->value('api_key'))->not->toContain('radarr-secret');
});

test('does not add a connection that fails its test', function () {
    Saloon::fake([GetApiInfo::class => MockResponse::make(status: 401)]);

    $this->post(route('settings.arr.store', 'radarr'), ['name' => 'Radarr', 'url' => 'http://radarr:7878', 'api_key' => 'wrong', 'enabled' => true])
        ->assertSessionHasErrors(['connection' => 'Radarr rejected the API key. Copy it from Radarr\'s Settings → General → Security.']);

    expect(ArrConnection::query()->count())->toBe(0);
});

test('saves a disabled connection without testing it', function () {
    Saloon::fake([]);

    $this->post(route('settings.arr.store', 'radarr'), ['name' => 'Radarr', 'url' => 'http://radarr:7878', 'api_key' => 'key', 'enabled' => false])
        ->assertSessionHasNoErrors();

    Saloon::assertNothingSent();
    expect(ArrConnection::query()->sole()->enabled)->toBeFalse();
});

test('keeps the stored API key when the field is left empty', function () {
    fakeWorkingRadarr(apiVersion: 'v5');
    $connection = ArrConnection::factory()->create(['api_key' => 'stored-secret', 'api_version' => 'v3']);

    $this->put(route('settings.arr.update', ['radarr', $connection]), ['name' => 'Renamed', 'url' => 'http://radarr:7878', 'api_key' => '', 'enabled' => true])
        ->assertSessionHasNoErrors();

    $connection->refresh();
    expect($connection->name)->toBe('Renamed')
        ->and($connection->api_key)->toBe('stored-secret')
        ->and($connection->api_version)->toBe('v5');
    Saloon::assertSent(fn ($request, $response): bool => $response->getPendingRequest()->headers()->get('X-Api-Key') === 'stored-secret');
});

test('rejects a second connection with the same name for the same arr', function () {
    ArrConnection::factory()->create(['name' => 'Radarr']);

    $this->post(route('settings.arr.store', 'radarr'), ['name' => 'Radarr', 'url' => 'http://radarr:7878', 'api_key' => 'key', 'enabled' => false])
        ->assertSessionHasErrors('name');
});

test('deletes a connection', function () {
    $connection = ArrConnection::factory()->create();

    $this->delete(route('settings.arr.destroy', ['radarr', $connection]))->assertRedirect();

    expect(ArrConnection::query()->count())->toBe(0);
});

test('does not touch a connection through the page of the other arr', function (string $method, string $route) {
    $connection = ArrConnection::factory()->create(['name' => 'Radarr']);

    $this->{$method}(route($route, ['sonarr', $connection]), ['name' => 'Renamed', 'url' => 'http://radarr:7878', 'enabled' => false])
        ->assertNotFound();

    expect($connection->fresh()?->name)->toBe('Radarr');
})->with([
    'edit' => ['put', 'settings.arr.update'],
    'delete' => ['delete', 'settings.arr.destroy'],
]);

test('only knows Sonarr and Radarr', function () {
    $this->get('/settings/lidarr')->assertNotFound();
});

test('the test button reports what it found', function () {
    fakeWorkingRadarr();

    $this->postJson(route('settings.arr.test', 'radarr'), ['url' => 'http://radarr:7878', 'api_key' => 'key'])
        ->assertOk()
        ->assertJson([
            'successful' => true,
            'message' => 'Connected to Radarr 7.0.3.10918 (API v3).',
            'instanceName' => 'Radarr 4K',
            'rootFolders' => [['path' => '/movies', 'accessible' => true]],
        ]);
});

test('the test button explains a failure', function () {
    Saloon::fake([GetApiInfo::class => MockResponse::make(status: 404)]);

    $this->postJson(route('settings.arr.test', 'radarr'), ['url' => 'http://radarr:7878', 'api_key' => 'key'])
        ->assertOk()
        ->assertJson(['successful' => false, 'message' => 'No Radarr answered at http://radarr:7878. Check the address, and include the URL base (such as /radarr) if Radarr uses one.']);
});

test('the test button uses the stored key when editing without a new one', function () {
    fakeWorkingRadarr();
    $connection = ArrConnection::factory()->create(['api_key' => 'stored-secret']);

    $this->postJson(route('settings.arr.test', 'radarr'), ['url' => 'http://radarr:7878', 'connection_id' => $connection->id])
        ->assertJson(['successful' => true]);

    Saloon::assertSent(fn ($request, $response): bool => $response->getPendingRequest()->headers()->get('X-Api-Key') === 'stored-secret');
});

test('guests can not reach the arr settings', function () {
    auth()->logout();

    $this->get(route('settings.arr.index', 'radarr'))->assertRedirect(route('login'));
});

test('the test button asks for an API key in plain words', function () {
    $this->postJson(route('settings.arr.test', 'radarr'), ['url' => 'radarr:7878', 'api_key' => ''])
        ->assertJsonValidationErrors([
            'api_key' => 'Enter the API key to test the connection.',
            'url' => 'The URL field must be a valid URL.',
        ]);
});
