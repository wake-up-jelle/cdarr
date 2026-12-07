<?php

use App\Actions\CheckSystemHealth;
use App\Actions\MapArrPath;
use App\Http\Integrations\Arr\Requests\GetApiInfo;
use App\Http\Integrations\Arr\Requests\GetNotifications;
use App\Http\Integrations\Arr\Requests\GetRootFolders;
use App\Http\Integrations\Arr\Requests\GetSystemStatus;
use App\Models\ArrConnection;
use App\Models\ArrPathMapping;
use App\Models\User;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('maps remote and local paths on directory boundaries using the longest matching prefix', function () {
    $radarr = ArrConnection::factory()->create();
    ArrPathMapping::factory()->create([
        'arr_connection_id' => $radarr->id,
        'remote_path' => '/movies',
        'local_path' => '/data/movies',
    ]);
    ArrPathMapping::factory()->create([
        'arr_connection_id' => $radarr->id,
        'remote_path' => '/movies/kids',
        'local_path' => '/data/family',
    ]);

    $mapper = app(MapArrPath::class);

    expect($mapper->toLocal($radarr, '/movies/Arrival (2016)/Arrival.mkv'))->toBe('/data/movies/Arrival (2016)/Arrival.mkv')
        ->and($mapper->toLocal($radarr, '/movies/kids/Hoppers.mkv'))->toBe('/data/family/Hoppers.mkv')
        ->and($mapper->toLocal($radarr, '/movies-4k/Arrival.mkv'))->toBe('/movies-4k/Arrival.mkv')
        ->and($mapper->toRemote($radarr, '/data/movies/Arrival (2016)/Arrival.mkv'))->toBe('/movies/Arrival (2016)/Arrival.mkv');
});

test('adds, lists, updates and deletes a remote path mapping when local path exists', function () {
    Storage::fake();
    Storage::makeDirectory('movies');
    Storage::makeDirectory('movies-4k');
    $localMovies = Storage::path('movies');
    $local4k = Storage::path('movies-4k');

    $radarr = ArrConnection::factory()->create(['name' => 'Radarr 4K']);

    $this->post(route('settings.arr.path-mappings.store', 'radarr'), [
        'arr_connection_id' => $radarr->id,
        'remote_path' => '/movies/',
        'local_path' => "{$localMovies}/",
    ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $mapping = ArrPathMapping::query()->sole();
    expect($mapping->remote_path)->toBe('/movies')
        ->and($mapping->local_path)->toBe($localMovies);

    $this->get(route('settings.arr.index', 'radarr'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('pathMappings', 1)
            ->where('pathMappings.0.connectionName', 'Radarr 4K')
            ->where('pathMappings.0.remotePath', '/movies')
            ->where('pathMappings.0.localPath', $localMovies),
        );

    $this->put(route('settings.arr.path-mappings.update', ['radarr', $mapping]), [
        'arr_connection_id' => $radarr->id,
        'remote_path' => '/movies-4k',
        'local_path' => $local4k,
    ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect($mapping->fresh()?->remote_path)->toBe('/movies-4k')
        ->and($mapping->fresh()?->local_path)->toBe($local4k);

    $this->delete(route('settings.arr.path-mappings.destroy', ['radarr', $mapping]))
        ->assertRedirect();

    expect(ArrPathMapping::query()->count())->toBe(0);
});

test('validates that local path exists, is not root, and remote path is unique per connection', function () {
    Storage::fake();
    Storage::makeDirectory('movies');
    $localMovies = Storage::path('movies');

    $radarr1 = ArrConnection::factory()->create(['name' => 'Radarr 1080p']);
    $radarr2 = ArrConnection::factory()->create(['name' => 'Radarr 4K']);

    $this->post(route('settings.arr.path-mappings.store', 'radarr'), [
        'arr_connection_id' => $radarr1->id,
        'remote_path' => '/movies',
        'local_path' => '/does/not/exist/in/cdarr',
    ])->assertSessionHasErrors('local_path');

    $this->post(route('settings.arr.path-mappings.store', 'radarr'), [
        'arr_connection_id' => $radarr1->id,
        'remote_path' => '/movies',
        'local_path' => '/',
    ])->assertSessionHasErrors('local_path');

    ArrPathMapping::factory()->create([
        'arr_connection_id' => $radarr1->id,
        'remote_path' => '/movies',
        'local_path' => $localMovies,
    ]);

    $this->post(route('settings.arr.path-mappings.store', 'radarr'), [
        'arr_connection_id' => $radarr1->id,
        'remote_path' => '/movies',
        'local_path' => $localMovies,
    ])->assertSessionHasErrors('remote_path');

    $this->post(route('settings.arr.path-mappings.store', 'radarr'), [
        'arr_connection_id' => $radarr2->id,
        'remote_path' => '/movies',
        'local_path' => $localMovies,
    ])->assertSessionHasNoErrors();

    expect(ArrPathMapping::query()->count())->toBe(2);
});

test('does not touch path mappings through the page of the other arr', function () {
    Storage::fake();
    Storage::makeDirectory('movies');
    $localMovies = Storage::path('movies');

    $radarr = ArrConnection::factory()->create();
    $mapping = ArrPathMapping::factory()->create([
        'arr_connection_id' => $radarr->id,
        'remote_path' => '/movies',
        'local_path' => $localMovies,
    ]);

    $this->post(route('settings.arr.path-mappings.store', 'sonarr'), [
        'arr_connection_id' => $radarr->id,
        'remote_path' => '/tv',
        'local_path' => $localMovies,
    ])->assertSessionHasErrors('arr_connection_id');

    $this->delete(route('settings.arr.path-mappings.destroy', ['sonarr', $mapping]))
        ->assertNotFound();

    expect(ArrPathMapping::query()->count())->toBe(1);
});

test('connection test checks whether mapped root folders exist inside cdarr', function () {
    Storage::fake();
    Storage::makeDirectory('movies');
    $localMovies = Storage::path('movies');

    $radarr = ArrConnection::factory()->create();
    ArrPathMapping::factory()->create([
        'arr_connection_id' => $radarr->id,
        'remote_path' => '/movies',
        'local_path' => $localMovies,
    ]);

    Saloon::fake([
        GetApiInfo::class => MockResponse::make(['current' => 'v3']),
        GetSystemStatus::class => MockResponse::make(['appName' => 'Radarr', 'instanceName' => 'Radarr', 'version' => '7.0.3']),
        GetRootFolders::class => MockResponse::make([
            ['path' => '/movies', 'accessible' => true, 'freeSpace' => 1000],
            ['path' => '/unmapped', 'accessible' => true, 'freeSpace' => 1000],
        ]),
    ]);

    $this->postJson(route('settings.arr.test', 'radarr'), [
        'url' => 'http://radarr:7878',
        'connection_id' => $radarr->id,
    ])
        ->assertOk()
        ->assertJson([
            'successful' => true,
            'rootFolders' => [
                ['path' => '/movies', 'localPath' => $localMovies, 'accessible' => true, 'existsInCdarr' => true],
                ['path' => '/unmapped', 'localPath' => '/unmapped', 'accessible' => true, 'existsInCdarr' => false],
            ],
        ]);
});

test('reports whether each mapping actually works for the arr root folders', function () {
    Storage::fake();
    Storage::makeDirectory('data/tv');
    Storage::makeDirectory('data/anime');
    Storage::makeDirectory('data/spare');

    $sonarr = ArrConnection::factory()->sonarr()->create();
    $disabled = ArrConnection::factory()->sonarr()->create(['enabled' => false]);
    $working = ArrPathMapping::factory()->create(['arr_connection_id' => $sonarr->id, 'remote_path' => '/tv', 'local_path' => Storage::path('data/tv')]);
    $broken = ArrPathMapping::factory()->create(['arr_connection_id' => $sonarr->id, 'remote_path' => '/anime', 'local_path' => Storage::path('data/spare')]);
    $unused = ArrPathMapping::factory()->create(['arr_connection_id' => $sonarr->id, 'remote_path' => '/music', 'local_path' => Storage::path('data/anime')]);
    $offline = ArrPathMapping::factory()->create(['arr_connection_id' => $disabled->id, 'remote_path' => '/tv', 'local_path' => Storage::path('data/tv')]);

    Saloon::fake([
        GetApiInfo::class => MockResponse::make(['current' => 'v3']),
        GetSystemStatus::class => MockResponse::make(['appName' => 'Sonarr', 'instanceName' => 'Sonarr', 'version' => '4.0.0']),
        GetRootFolders::class => MockResponse::make([
            ['path' => '/tv', 'accessible' => true],
            ['path' => '/anime/shows', 'accessible' => true],
        ]),
        GetNotifications::class => MockResponse::make([]),
    ]);

    $this->get(route('settings.arr.index', 'sonarr'))
        ->assertInertia(fn (Assert $page) => $page
            ->missing('pathMappingStatuses')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where("pathMappingStatuses.{$working->id}", ['state' => 'ok', 'reason' => null])
                ->where("pathMappingStatuses.{$broken->id}", [
                    'state' => 'broken',
                    'reason' => 'Sonarr root folder /anime/shows maps to '.Storage::path('data/spare/shows').', which does not exist inside Cdarr.',
                ])
                ->where("pathMappingStatuses.{$unused->id}", ['state' => 'unused', 'reason' => 'No Sonarr root folder is inside /music.'])
                ->where("pathMappingStatuses.{$offline->id}", ['state' => 'ok', 'reason' => null]),
            ),
        );
});

test('reports a mapping whose local folder is gone, or whose arr can not be reached', function () {
    Storage::fake();
    Storage::makeDirectory('data/tv');

    $sonarr = ArrConnection::factory()->sonarr()->create();
    $gone = ArrPathMapping::factory()->create(['arr_connection_id' => $sonarr->id, 'remote_path' => '/films', 'local_path' => '/nowhere/films']);
    $unknown = ArrPathMapping::factory()->create(['arr_connection_id' => $sonarr->id, 'remote_path' => '/tv', 'local_path' => Storage::path('data/tv')]);

    Saloon::fake([
        GetApiInfo::class => MockResponse::make(status: 503),
        GetNotifications::class => MockResponse::make(status: 503),
    ]);

    $this->get(route('settings.arr.index', 'sonarr'))
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where("pathMappingStatuses.{$gone->id}", ['state' => 'missing', 'reason' => '/nowhere/films does not exist inside Cdarr.'])
                ->where("pathMappingStatuses.{$unknown->id}", ['state' => 'unknown', 'reason' => "Cdarr can't reach Sonarr to check its root folders."]),
            ),
        );
});

test('loading the settings page re-checks its connections so the sidebar badge follows mapping changes', function () {
    Storage::fake();
    Storage::makeDirectory('data/tv');

    $sonarr = ArrConnection::factory()->sonarr()->create(['name' => 'Sonarr']);

    Saloon::fake([
        GetApiInfo::class => MockResponse::make(['current' => 'v3']),
        GetSystemStatus::class => MockResponse::make(['appName' => 'Sonarr', 'instanceName' => 'Sonarr', 'version' => '4.0.0']),
        GetRootFolders::class => MockResponse::make([['path' => '/tv', 'accessible' => true]]),
        GetNotifications::class => MockResponse::make([]),
    ]);

    $checkSystemHealth = app(CheckSystemHealth::class);
    Process::fake(systemToolFakes());
    $checkSystemHealth->handle();
    $rootFolderErrors = fn (): array => $checkSystemHealth->latest()->pluck('message')->filter(fn (string $message): bool => str_contains($message, 'root folder'))->values()->all();

    expect($rootFolderErrors())->toBe(['Sonarr root folder /tv does not exist inside Cdarr. Likely missing remote path mapping; review your remote path mappings and container volume settings.']);

    $unmapped = $rootFolderErrors();
    $mapping = ArrPathMapping::factory()->create(['arr_connection_id' => $sonarr->id, 'remote_path' => '/series', 'local_path' => Storage::path('data/tv')]);
    $loadSettingsPage = fn () => $this->get(route('settings.arr.index', 'sonarr'))
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload->has('pathMappingStatuses')));

    expect($rootFolderErrors())->toBe($unmapped);

    $loadSettingsPage();

    expect($rootFolderErrors())->toBe($unmapped);

    $mapping->update(['remote_path' => '/tv']);

    expect($rootFolderErrors())->toBe($unmapped);

    $loadSettingsPage();

    expect($rootFolderErrors())->toBe([]);
});
