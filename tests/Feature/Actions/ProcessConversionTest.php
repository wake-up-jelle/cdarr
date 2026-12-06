<?php

use App\Actions\ProcessConversion;
use App\Enums\ConversionStatus;
use App\Http\Integrations\Arr\Requests\TriggerCommand;
use App\Models\ArrConnection;
use App\Models\Conversion;
use App\Models\Setting;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

beforeEach(function () {
    Storage::fake();
    fakeMountPoints(Storage::path(''));
});

function runConversion(Conversion $conversion): Conversion
{
    app(ProcessConversion::class)->handle($conversion);

    return $conversion->fresh() ?? throw new RuntimeException('The conversion disappeared.');
}

function requireFfmpeg(): void
{
    if (! is_executable(config()->string('cdarr.ffmpeg')) || ! is_executable(config()->string('cdarr.ffprobe'))) {
        test()->markTestSkipped('ffmpeg is not installed');
    }
}

test('converts a real file, replaces the original and records what it did', function () {
    requireFfmpeg();
    $radarr = ArrConnection::factory()->create(['url' => 'http://radarr:7878', 'api_version' => 'v3']);
    Saloon::fake([
        TriggerCommand::class => MockResponse::make(['id' => 1, 'name' => 'RescanMovie', 'status' => 'queued'], 201),
    ]);
    $path = generateClip('my movie.mkv', '-r', '60');

    $conversion = runConversion(Conversion::factory()->create([
        'path' => $path,
        'arr_connection_id' => $radarr->id,
        'arr_entity_id' => 15,
    ]));

    expect($conversion->status)->toBe(ConversionStatus::Done)
        ->and($conversion->output_path)->toBe(Storage::path('my movie.mp4'))
        ->and($conversion->recycled_path)->toBeNull()
        ->and($conversion->steps)->not->toBeEmpty()
        ->and($conversion->checks)->not->toBeEmpty()
        ->and(collect($conversion->checks)->where('passed', false)->pluck('label')->all())->toContain('Container', 'Frame rate')
        ->and($conversion->command)->toStartWith(config()->string('cdarr.ffmpeg').' ')
        ->and($conversion->command)->toContain('libx264')
        ->and($conversion->command)->toContain(escapeshellarg($path))
        ->and($conversion->started_at)->not->toBeNull()
        ->and($conversion->finished_at)->not->toBeNull();
    Saloon::assertSent(fn ($request, $response): bool => $request instanceof TriggerCommand
        && $response->getPendingRequest()->body()?->all() === ['name' => 'RescanMovie', 'movieId' => 15]);
    Storage::assertExists('my movie.mp4');
    Storage::assertMissing('my movie.mkv');
    Storage::assertMissing('.my movie.mp4.partial');
});

test('still marks the conversion done when the post-replace arr rescan fails', function () {
    requireFfmpeg();
    $radarr = ArrConnection::factory()->create(['url' => 'http://radarr:7878', 'api_version' => 'v3']);
    Saloon::fake([
        TriggerCommand::class => MockResponse::make(status: 500),
    ]);
    $path = generateClip('rescan fail.mkv', '-r', '60');

    $conversion = runConversion(Conversion::factory()->create([
        'path' => $path,
        'arr_connection_id' => $radarr->id,
        'arr_entity_id' => 16,
    ]));

    expect($conversion->status)->toBe(ConversionStatus::Done)
        ->and($conversion->error)->toBeNull();
    Storage::assertExists('rescan fail.mp4');
});

test('keeps the original in the recycle bin when that setting is on', function () {
    requireFfmpeg();
    Setting::write(ProcessConversion::RECYCLE_BIN_SETTING, 'enabled');
    $path = generateClip('movie.mkv', '-r', '60');

    $conversion = runConversion(Conversion::factory()->create(['path' => $path]));

    expect($conversion->recycled_path)->toEndWith('/movie.mkv')
        ->and($conversion->recycled_path)->toContain('/.cdarr-recycle/');
    Storage::assertExists('movie.mp4');
});

test('stops ffmpeg and keeps the original when cancelled while converting', function () {
    requireFfmpeg();
    $path = generateClip('movie.mkv', '-r', '60');

    $conversion = runConversion(Conversion::factory()->create(['path' => $path, 'cancel_requested' => true]));

    expect($conversion->status)->toBe(ConversionStatus::Cancelled);
    Storage::assertExists('movie.mkv');
    Storage::assertMissing('movie.mp4');
    Storage::assertMissing('.movie.mp4.partial');
});

test('fails before running ffmpeg when the replacement path already exists', function () {
    requireFfmpeg();
    $path = generateClip('movie.mkv', '-r', '60');
    Storage::put('movie.mp4', 'existing');

    $conversion = runConversion(Conversion::factory()->create(['path' => $path]));

    expect($conversion->status)->toBe(ConversionStatus::Failed)
        ->and($conversion->error)->toContain('already exists')
        ->and($conversion->started_at)->toBeNull();
    Storage::assertExists('movie.mkv');
    expect(Storage::get('movie.mp4'))->toBe('existing');
    Storage::assertMissing('.movie.mp4.partial');
});

test('does not start converting if the queued conversion was cancelled during probing', function () {
    Storage::put('movie.mkv', '');
    $conversion = Conversion::factory()->create(['path' => Storage::path('movie.mkv')]);
    $probe = collect(probeFixture('library/h264-aac-mkv'))->toJson();

    Process::fake([
        "'".config()->string('cdarr.ffprobe')."'*" => function () use ($conversion, $probe) {
            $conversion->finish(ConversionStatus::Cancelled);

            return Process::result(output: $probe);
        },
        "'findmnt'*" => Process::result(output: Storage::path('')."\n"),
    ]);

    $fresh = runConversion($conversion);

    expect($fresh->status)->toBe(ConversionStatus::Cancelled)
        ->and($fresh->started_at)->toBeNull();
    Process::assertNotRan(fn (PendingProcess $process): bool => in_array(config()->string('cdarr.ffmpeg'), $process->command, true));
});

test('skips a file that already plays everywhere', function () {
    requireFfmpeg();
    $path = generateClip('movie.mp4', '-ac', '2', '-movflags', '+faststart');

    $conversion = runConversion(Conversion::factory()->create(['path' => $path]));

    expect($conversion->status)->toBe(ConversionStatus::Skipped);
    Storage::assertExists('movie.mp4');
});

test('fails with the reason when the file can not be read', function () {
    $conversion = runConversion(Conversion::factory()->create(['path' => Storage::path('gone.mkv')]));

    expect($conversion->status)->toBe(ConversionStatus::Failed)
        ->and($conversion->error)->toContain('gone.mkv');
});

test('leaves a conversion alone that was cancelled before it started', function () {
    $conversion = runConversion(Conversion::factory()->create(['status' => ConversionStatus::Cancelled, 'path' => Storage::path('movie.mkv')]));

    expect($conversion->status)->toBe(ConversionStatus::Cancelled)
        ->and($conversion->started_at)->toBeNull();
});

test('stops ffmpeg, deletes the partial file and requeues when interrupted', function () {
    requireFfmpeg();
    $path = generateClip('movie.mkv', '-r', '60');
    $conversion = Conversion::factory()->create(['path' => $path]);
    $interrupted = false;

    /** @var (Closure(): void)|null $stopFfmpeg */
    $stopFfmpeg = null;

    Conversion::updated(function (Conversion $updated) use ($conversion, &$interrupted, &$stopFfmpeg): void {
        if (! $interrupted && $updated->is($conversion) && $updated->seconds_done !== null) {
            $interrupted = true;

            if ($stopFfmpeg !== null) {
                $stopFfmpeg();
            }
        }
    });

    app(ProcessConversion::class)->handle(
        $conversion,
        isInterrupted: static function () use (&$interrupted): bool {
            return $interrupted;
        },
        onStart: static function (?Closure $stop) use (&$stopFfmpeg): void {
            $stopFfmpeg = $stop;
        },
    );

    $fresh = $conversion->fresh();

    expect($interrupted)->toBeTrue()
        ->and($fresh?->status)->toBe(ConversionStatus::Queued)
        ->and($fresh?->steps)->toBeNull()
        ->and($fresh?->command)->toBeNull()
        ->and($fresh?->started_at)->toBeNull();
    Storage::assertExists('movie.mkv');
    Storage::assertMissing('movie.mp4');
    Storage::assertMissing('.movie.mp4.partial');
});

test('does not start converting when interrupted during probing', function () {
    Storage::put('movie.mkv', '');
    $conversion = Conversion::factory()->create(['path' => Storage::path('movie.mkv')]);
    $probe = collect(probeFixture('library/h264-aac-mkv'))->toJson();
    $interrupted = false;

    Process::fake([
        "'".config()->string('cdarr.ffprobe')."'*" => function () use (&$interrupted, $probe) {
            $interrupted = true;

            return Process::result(output: $probe);
        },
        "'findmnt'*" => Process::result(output: Storage::path('')."\n"),
    ]);

    app(ProcessConversion::class)->handle(
        $conversion,
        isInterrupted: static function () use (&$interrupted): bool {
            return $interrupted;
        },
    );

    expect($conversion->fresh()?->status)->toBe(ConversionStatus::Queued)
        ->and($conversion->fresh()?->started_at)->toBeNull();
    Process::assertNotRan(fn (PendingProcess $process): bool => in_array(config()->string('cdarr.ffmpeg'), $process->command, true));
});
