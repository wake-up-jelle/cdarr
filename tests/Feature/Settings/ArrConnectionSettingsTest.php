<?php

use App\Actions\EnsureApiKey;
use App\Enums\ArrType;
use App\Http\Integrations\Arr\Requests\AddNotification;
use App\Http\Integrations\Arr\Requests\GetApiInfo;
use App\Http\Integrations\Arr\Requests\GetNotifications;
use App\Http\Integrations\Arr\Requests\GetRootFolders;
use App\Http\Integrations\Arr\Requests\GetSystemStatus;
use App\Http\Integrations\Arr\Requests\UpdateNotification;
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

test('lists the connections of one arr type without their API keys, with their webhook info', function () {
    Saloon::fake([]);
    $radarr = ArrConnection::factory()->create(['name' => 'Radarr 4K', 'url' => 'http://radarr:7878', 'api_key' => 'radarr-secret']);
    ArrConnection::factory()->sonarr()->create(['name' => 'Sonarr']);
    $cdarrApiKey = app(EnsureApiKey::class)->handle();

    $this->get(route('settings.arr.index', 'radarr'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/ArrConnections')
            ->where('type', 'radarr')
            ->where('defaultCdarrUrl', 'http://cdarr:5656')
            ->has('connections', 1)
            ->where('connections.0.name', 'Radarr 4K')
            ->where('connections.0.cdarrUrl', 'http://cdarr:5656')
            ->where('connections.0.webhookPath', route('api.v1.webhook', ['arrConnection' => $radarr->id, 'apikey' => $cdarrApiKey], absolute: false))
            ->missing('connections.0.api_key')
            ->missing('webhookStatuses'),
        )
        ->assertDontSee('radarr-secret');

    Saloon::assertNothingSent();
});

test('checks live webhook status for enabled connections via deferred props', function () {
    $apiKey = app(EnsureApiKey::class)->handle();
    $configured = ArrConnection::factory()->create(['name' => 'Configured', 'url' => 'http://radarr-ok:7878', 'cdarr_url' => 'http://cdarr:5656']);
    $missing = ArrConnection::factory()->create(['name' => 'Missing', 'url' => 'http://radarr-missing:7878']);
    $staleKey = ArrConnection::factory()->create(['name' => 'Stale Key', 'url' => 'http://radarr-stale:7878']);
    $missingTrigger = ArrConnection::factory()->create(['name' => 'Missing Trigger', 'url' => 'http://radarr-trigger:7878']);
    $unauthorized = ArrConnection::factory()->create(['name' => 'Bad Key', 'url' => 'http://radarr-badkey:7878']);
    $unreachable = ArrConnection::factory()->create(['name' => 'Down', 'url' => 'http://radarr-down:7878']);
    $disabled = ArrConnection::factory()->create(['name' => 'Disabled', 'url' => 'http://radarr-disabled:7878', 'enabled' => false]);

    $validWebhook = fn (int $connectionId, string $key, bool $onRename = true): array => [[
        'id' => 1,
        'name' => 'Manual cdarr',
        'implementation' => 'Webhook',
        'onDownload' => true,
        'onUpgrade' => true,
        'onRename' => $onRename,
        'onMovieFileDelete' => true,
        'onMovieFileDeleteForUpgrade' => true,
        'fields' => [
            ['name' => 'url', 'value' => "http://cdarr:5656/api/v1/webhook/{$connectionId}?apikey={$key}"],
            ['name' => 'method', 'value' => 1],
        ],
    ]];

    Saloon::fake([
        GetApiInfo::class => MockResponse::make(status: 503),
        GetNotifications::class => fn ($pendingRequest): MockResponse => match (true) {
            str_contains($pendingRequest->getUrl(), 'radarr-ok') => MockResponse::make($validWebhook($configured->id, $apiKey)),
            str_contains($pendingRequest->getUrl(), 'radarr-missing') => MockResponse::make([]),
            str_contains($pendingRequest->getUrl(), 'radarr-stale') => MockResponse::make($validWebhook($staleKey->id, 'old-key')),
            str_contains($pendingRequest->getUrl(), 'radarr-trigger') => MockResponse::make($validWebhook($missingTrigger->id, $apiKey, onRename: false)),
            str_contains($pendingRequest->getUrl(), 'radarr-badkey') => MockResponse::make(status: 401),
            default => MockResponse::make(status: 500),
        },
    ]);

    $this->get(route('settings.arr.index', 'radarr'))
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where("webhookStatuses.{$configured->id}.state", 'configured')
                ->where("webhookStatuses.{$missing->id}.state", 'missing')
                ->where("webhookStatuses.{$staleKey->id}.state", 'outdated')
                ->where("webhookStatuses.{$staleKey->id}.reason", 'The webhook API key is out of date.')
                ->where("webhookStatuses.{$missingTrigger->id}.state", 'outdated')
                ->where("webhookStatuses.{$missingTrigger->id}.reason", 'Missing required triggers: On Rename.')
                ->where("webhookStatuses.{$unauthorized->id}.state", 'unauthorized')
                ->where("webhookStatuses.{$unreachable->id}.state", 'unreachable')
                ->missing("webhookStatuses.{$disabled->id}"),
            ),
        );
});

test('uses the stored cdarr URL when set, otherwise falls back to the current host', function () {
    ArrConnection::factory()->create(['name' => 'Radarr 1', 'url' => 'http://radarr:7878', 'cdarr_url' => 'https://cdarr.lan']);
    ArrConnection::factory()->create(['name' => 'Radarr 2', 'url' => 'http://radarr2:7878']);

    $this->get('http://192.168.1.10:5656/settings/radarr')
        ->assertInertia(fn (Assert $page) => $page
            ->where('defaultCdarrUrl', 'http://192.168.1.10:5656')
            ->where('connections.0.cdarrUrl', 'https://cdarr.lan')
            ->where('connections.1.cdarrUrl', 'http://192.168.1.10:5656'),
        );
});

test('adds a connection after testing it, and stores the API key encrypted', function () {
    fakeWorkingRadarr();

    $this->from(route('settings.arr.index', 'radarr'))
        ->post(route('settings.arr.store', 'radarr'), ['name' => 'Radarr 4K', 'url' => 'http://radarr:7878', 'api_key' => 'radarr-secret', 'enabled' => true, 'setup_webhook' => false])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('settings.arr.index', 'radarr'));

    $connection = ArrConnection::query()->sole();
    expect($connection->type)->toBe(ArrType::Radarr)
        ->and($connection->api_key)->toBe('radarr-secret')
        ->and($connection->api_version)->toBe('v3')
        ->and(DB::table('arr_connections')->value('api_key'))->not->toContain('radarr-secret');
    Saloon::assertNotSent(GetNotifications::class);
    Saloon::assertNotSent(AddNotification::class);
});

test('adds a connection and sets up its webhook automatically when requested', function () {
    Saloon::fake([
        GetApiInfo::class => MockResponse::make(['current' => 'v3']),
        GetSystemStatus::class => MockResponse::make(['appName' => 'Radarr', 'instanceName' => 'Radarr 4K', 'version' => '7.0.3.10918']),
        GetRootFolders::class => MockResponse::make([['path' => '/movies', 'accessible' => true, 'freeSpace' => 1000]]),
        GetNotifications::class => MockResponse::make([]),
        AddNotification::class => MockResponse::make(['id' => 14, 'name' => 'cdarr', 'implementation' => 'Webhook'], 201),
    ]);

    $this->from(route('settings.arr.index', 'radarr'))
        ->post(route('settings.arr.store', 'radarr'), [
            'name' => 'Radarr 4K',
            'url' => 'http://radarr:7878',
            'cdarr_url' => 'http://cdarr:5656/',
            'api_key' => 'radarr-secret',
            'enabled' => true,
            'setup_webhook' => true,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('settings.arr.index', 'radarr'));

    $connection = ArrConnection::query()->sole();
    expect($connection->cdarr_url)->toBe('http://cdarr:5656');
    Saloon::assertSent(AddNotification::class);
});

test('keeps the added connection and flashes a warning when automatic webhook setup fails', function () {
    Saloon::fake([
        GetApiInfo::class => MockResponse::make(['current' => 'v3']),
        GetSystemStatus::class => MockResponse::make(['appName' => 'Radarr', 'instanceName' => 'Radarr 4K', 'version' => '7.0.3.10918']),
        GetRootFolders::class => MockResponse::make([['path' => '/movies', 'accessible' => true, 'freeSpace' => 1000]]),
        GetNotifications::class => MockResponse::make([]),
        AddNotification::class => MockResponse::make([
            ['propertyName' => 'Url', 'errorMessage' => 'Unable to send test message: Connection refused'],
        ], 400),
    ]);

    $this->from(route('settings.arr.index', 'radarr'))
        ->post(route('settings.arr.store', 'radarr'), [
            'name' => 'Radarr 4K',
            'url' => 'http://radarr:7878',
            'cdarr_url' => 'http://localhost:5656',
            'api_key' => 'radarr-secret',
            'enabled' => true,
            'setup_webhook' => true,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('settings.arr.index', 'radarr'));

    expect(ArrConnection::query()->sole()->name)->toBe('Radarr 4K');
    expect(session('inertia.flash_data.toast.type'))->toBe('warning');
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
    $connection = ArrConnection::factory()->create(['url' => 'http://radarr:7878', 'api_key' => 'stored-secret', 'api_version' => 'v3']);

    $this->put(route('settings.arr.update', ['radarr', $connection]), ['name' => 'Renamed', 'url' => 'http://radarr:7878', 'cdarr_url' => 'https://cdarr.lan/', 'api_key' => '', 'enabled' => true])
        ->assertSessionHasNoErrors();

    $connection->refresh();
    expect($connection->name)->toBe('Renamed')
        ->and($connection->cdarr_url)->toBe('https://cdarr.lan')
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

test('creates the cdarr webhook in Radarr via its notification API', function () {
    $connection = ArrConnection::factory()->create(['name' => 'Radarr 4K', 'url' => 'http://radarr:7878', 'api_version' => 'v3']);
    $apiKey = app(EnsureApiKey::class)->handle();
    $expectedUrl = "http://cdarr:5656/api/v1/webhook/{$connection->id}?apikey={$apiKey}";

    Saloon::fake([
        GetNotifications::class => MockResponse::make([]),
        AddNotification::class => MockResponse::make([
            'id' => 9,
            'name' => 'cdarr',
            'implementation' => 'Webhook',
            'fields' => [['name' => 'url', 'value' => $expectedUrl]],
        ], 201),
    ]);

    $this->postJson(route('settings.arr.webhook', ['radarr', $connection]), ['cdarr_url' => 'http://cdarr:5656/'])
        ->assertOk()
        ->assertJson([
            'successful' => true,
            'action' => 'created',
            'message' => 'Created webhook "cdarr" in Radarr 4K.',
        ]);

    expect($connection->fresh()?->cdarr_url)->toBe('http://cdarr:5656');

    Saloon::assertSent(fn ($request, $response): bool => $request instanceof AddNotification
        && $response->getPendingRequest()->getUrl() === 'http://radarr:7878/api/v3/notification'
        && $response->getPendingRequest()->body()?->all()['onDownload'] === true
        && $response->getPendingRequest()->body()?->all()['onUpgrade'] === true
        && $response->getPendingRequest()->body()?->all()['onRename'] === true
        && $response->getPendingRequest()->body()?->all()['onMovieFileDelete'] === true
        && $response->getPendingRequest()->body()?->all()['onMovieFileDeleteForUpgrade'] === true
        && $response->getPendingRequest()->body()?->all()['fields'] === [
            ['name' => 'url', 'value' => $expectedUrl],
            ['name' => 'method', 'value' => 1],
        ]);
});

test('updates an existing cdarr webhook in Sonarr and preserves its tags', function () {
    $connection = ArrConnection::factory()->sonarr()->create(['name' => 'Sonarr', 'url' => 'http://sonarr:8989', 'api_version' => 'v3']);
    $apiKey = app(EnsureApiKey::class)->handle();
    $expectedUrl = "http://cdarr:5656/api/v1/webhook/{$connection->id}?apikey={$apiKey}";

    Saloon::fake([
        GetNotifications::class => MockResponse::make([
            [
                'id' => 12,
                'name' => 'cdarr',
                'implementation' => 'Webhook',
                'tags' => [5],
                'fields' => [['name' => 'url', 'value' => "http://cdarr:5656/api/v1/webhook/{$connection->id}?apikey=oldkey"]],
            ],
        ]),
        UpdateNotification::class => MockResponse::make([
            'id' => 12,
            'name' => 'cdarr',
            'implementation' => 'Webhook',
            'tags' => [5],
            'fields' => [['name' => 'url', 'value' => $expectedUrl]],
        ], 202),
    ]);

    $this->postJson(route('settings.arr.webhook', ['sonarr', $connection]), ['cdarr_url' => 'http://cdarr:5656'])
        ->assertOk()
        ->assertJson([
            'successful' => true,
            'action' => 'updated',
            'message' => 'Updated webhook "cdarr" in Sonarr.',
        ]);

    Saloon::assertSent(fn ($request, $response): bool => $request instanceof UpdateNotification
        && $response->getPendingRequest()->getUrl() === 'http://sonarr:8989/api/v3/notification/12'
        && $response->getPendingRequest()->body()?->all()['id'] === 12
        && $response->getPendingRequest()->body()?->all()['tags'] === [5]
        && $response->getPendingRequest()->body()?->all()['onEpisodeFileDelete'] === true
        && $response->getPendingRequest()->body()?->all()['onEpisodeFileDeleteForUpgrade'] === true);
});

test('explains a failed webhook setup and hints about localhost in Docker', function () {
    $connection = ArrConnection::factory()->create(['url' => 'http://radarr:7878', 'api_version' => 'v3']);

    Saloon::fake([
        GetNotifications::class => MockResponse::make([]),
        AddNotification::class => MockResponse::make([
            ['propertyName' => 'Url', 'errorMessage' => 'Unable to send test message: Connection refused'],
        ], 400),
    ]);

    $this->postJson(route('settings.arr.webhook', ['radarr', $connection]), [
        'cdarr_url' => 'http://localhost:5656',
    ])
        ->assertOk()
        ->assertJson(['successful' => false])
        ->assertJsonPath('message', fn (string $message): bool => str_contains($message, 'Unable to send test message')
            && str_contains($message, 'http://cdarr:5656'));
});

test('does not set up a webhook through the page of the other arr', function () {
    $connection = ArrConnection::factory()->create();

    $this->postJson(route('settings.arr.webhook', ['sonarr', $connection]), [
        'cdarr_url' => 'http://cdarr:5656',
    ])->assertNotFound();
});

test('checks notifications only once per reachable connection when loading deferred props', function () {
    $apiKey = app(EnsureApiKey::class)->handle();
    $radarr = ArrConnection::factory()->create(['url' => 'http://radarr:7878', 'cdarr_url' => 'http://cdarr:5656']);
    $notificationCalls = 0;

    Saloon::fake([
        GetApiInfo::class => MockResponse::make(['current' => 'v3']),
        GetSystemStatus::class => MockResponse::make(['appName' => 'Radarr', 'instanceName' => 'Radarr', 'version' => '7.0.3']),
        GetRootFolders::class => MockResponse::make([['path' => '/movies', 'accessible' => true, 'freeSpace' => 1000]]),
        GetNotifications::class => function () use ($radarr, $apiKey, &$notificationCalls): MockResponse {
            $notificationCalls++;

            return MockResponse::make([[
                'id' => 1,
                'name' => 'Cdarr',
                'implementation' => 'Webhook',
                'onDownload' => true,
                'onUpgrade' => true,
                'onRename' => true,
                'onMovieFileDelete' => true,
                'onMovieFileDeleteForUpgrade' => true,
                'fields' => [
                    ['name' => 'url', 'value' => "http://cdarr:5656/api/v1/webhook/{$radarr->id}?apikey={$apiKey}"],
                    ['name' => 'method', 'value' => 1],
                ],
            ]]);
        },
    ]);

    $this->get(route('settings.arr.index', 'radarr'))
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where("webhookStatuses.{$radarr->id}.state", 'configured'),
            ),
        );

    expect($notificationCalls)->toBe(1);
    Saloon::assertSentCount(4);
});
