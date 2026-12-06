<?php

use App\Actions\EnsureApiKey;
use App\Enums\ArrType;
use App\Http\Integrations\Arr\Requests\AddNotification;
use App\Http\Integrations\Arr\Requests\AddRootFolder;
use App\Http\Integrations\Arr\Requests\GetNotifications;
use App\Http\Integrations\Arr\Requests\GetRootFolders;
use App\Http\Integrations\Arr\Requests\UpdateNotification;
use App\Models\ArrConnection;
use Database\Seeders\SandboxSeeder;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\PendingRequest;
use Saloon\Laravel\Facades\Saloon;

test('connects cdarr to the sandbox arrs once, without overwriting later edits', function () {
    Saloon::fake([
        GetRootFolders::class => MockResponse::make([['path' => '/sandbox/media/tv'], ['path' => '/sandbox/media/movies']]),
        GetNotifications::class => MockResponse::make([]),
        AddNotification::class => MockResponse::make(['id' => 1, 'name' => 'cdarr', 'implementation' => 'Webhook'], 201),
    ]);

    $this->seed(SandboxSeeder::class);
    ArrConnection::query()->where('type', ArrType::Radarr)->sole()->update(['url' => 'http://edited:7878']);
    $this->seed(SandboxSeeder::class);

    expect(ArrConnection::query()->count())->toBe(2)
        ->and(ArrConnection::query()->where('type', ArrType::Sonarr)->sole()->url)->toBe('http://sonarr-dev:8989')
        ->and(ArrConnection::query()->where('type', ArrType::Radarr)->sole()->url)->toBe('http://edited:7878');
});

test('adds the sandbox root folder only to an arr that does not have it yet and registers webhooks with forceSave', function () {
    Saloon::fake([
        GetRootFolders::class => fn (PendingRequest $pendingRequest): MockResponse => MockResponse::make(
            str_contains($pendingRequest->getUrl(), 'sonarr-dev') ? [] : [['path' => '/sandbox/media/movies']],
        ),
        AddRootFolder::class => MockResponse::make(['path' => '/sandbox/media/tv', 'accessible' => true]),
        GetNotifications::class => MockResponse::make([]),
        AddNotification::class => MockResponse::make(['id' => 1, 'name' => 'cdarr', 'implementation' => 'Webhook'], 201),
    ]);

    $this->seed(SandboxSeeder::class);

    $apiKey = app(EnsureApiKey::class)->handle();
    $sonarr = ArrConnection::query()->where('type', ArrType::Sonarr)->sole();

    Saloon::assertSentCount(7);
    Saloon::assertSent(fn ($request, $response): bool => $request instanceof AddRootFolder
        && $response->getPendingRequest()->getUrl() === 'http://sonarr-dev:8989/api/v3/rootfolder'
        && $response->getPendingRequest()->body()?->all() === ['path' => '/sandbox/media/tv']);
    Saloon::assertSent(fn ($request, $response): bool => $request instanceof AddNotification
        && $response->getPendingRequest()->getUrl() === 'http://sonarr-dev:8989/api/v3/notification'
        && $response->getPendingRequest()->query()->all() === ['forceSave' => 'true']
        && $response->getPendingRequest()->body()?->all()['fields'][0]['value'] === "http://cdarr:5656/api/v1/webhook/{$sonarr->id}?apikey={$apiKey}");
});

test('updates an existing sandbox webhook instead of creating a duplicate', function () {
    Saloon::fake([
        GetRootFolders::class => MockResponse::make([['path' => '/sandbox/media/tv'], ['path' => '/sandbox/media/movies']]),
        GetNotifications::class => MockResponse::make([['id' => 7, 'name' => 'cdarr', 'implementation' => 'Webhook']]),
        UpdateNotification::class => MockResponse::make(['id' => 7, 'name' => 'cdarr', 'implementation' => 'Webhook'], 202),
    ]);

    $this->seed(SandboxSeeder::class);

    Saloon::assertSent(UpdateNotification::class);
    Saloon::assertNotSent(AddNotification::class);
});

test('warns instead of failing when an arr is not up', function () {
    Saloon::fake([
        GetRootFolders::class => MockResponse::make(status: 500),
        GetNotifications::class => MockResponse::make(status: 500),
    ]);

    $this->seed(SandboxSeeder::class);

    expect(ArrConnection::query()->count())->toBe(2);
    Saloon::assertNotSent(AddRootFolder::class);
    Saloon::assertNotSent(AddNotification::class);
});
