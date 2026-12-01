<?php

use App\Enums\ArrType;
use App\Http\Integrations\Arr\Requests\AddRootFolder;
use App\Http\Integrations\Arr\Requests\GetRootFolders;
use App\Models\ArrConnection;
use Database\Seeders\SandboxSeeder;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\PendingRequest;
use Saloon\Laravel\Facades\Saloon;

test('connects cdarr to the sandbox arrs once, without overwriting later edits', function () {
    Saloon::fake([GetRootFolders::class => MockResponse::make([['path' => '/sandbox/media/tv'], ['path' => '/sandbox/media/movies']])]);

    $this->seed(SandboxSeeder::class);
    ArrConnection::query()->where('type', ArrType::Radarr)->sole()->update(['url' => 'http://edited:7878']);
    $this->seed(SandboxSeeder::class);

    expect(ArrConnection::query()->count())->toBe(2)
        ->and(ArrConnection::query()->where('type', ArrType::Sonarr)->sole()->url)->toBe('http://sonarr-dev:8989')
        ->and(ArrConnection::query()->where('type', ArrType::Radarr)->sole()->url)->toBe('http://edited:7878');
});

test('adds the sandbox root folder only to an arr that does not have it yet', function () {
    Saloon::fake([
        GetRootFolders::class => fn (PendingRequest $pendingRequest): MockResponse => MockResponse::make(
            str_contains($pendingRequest->getUrl(), 'sonarr-dev') ? [] : [['path' => '/sandbox/media/movies']],
        ),
        AddRootFolder::class => MockResponse::make(['path' => '/sandbox/media/tv', 'accessible' => true]),
    ]);

    $this->seed(SandboxSeeder::class);

    Saloon::assertSentCount(3);
    Saloon::assertSent(fn ($request, $response): bool => $request instanceof AddRootFolder
        && $response->getPendingRequest()->getUrl() === 'http://sonarr-dev:8989/api/v3/rootfolder'
        && $response->getPendingRequest()->body()?->all() === ['path' => '/sandbox/media/tv']);
});

test('warns instead of failing when an arr is not up', function () {
    Saloon::fake([GetRootFolders::class => MockResponse::make(status: 500)]);

    $this->seed(SandboxSeeder::class);

    expect(ArrConnection::query()->count())->toBe(2);
    Saloon::assertNotSent(AddRootFolder::class);
});
