<?php

use App\Actions\DetectFaststart;
use Illuminate\Support\Facades\Storage;

function box(string $type, string $payload = ''): string
{
    return pack('N', 8 + strlen($payload)).$type.$payload;
}

function largeBox(string $type, string $payload = ''): string
{
    return pack('N', 1).$type.pack('J', 16 + strlen($payload)).$payload;
}

test('reports whether the movie header comes before the media data', function (string $contents, ?bool $moovFirst) {
    Storage::fake();
    Storage::put('movie.mp4', $contents);

    $result = app(DetectFaststart::class)->handle(Storage::path('movie.mp4'));

    expect($result)->toBe($moovFirst);
})->with([
    'moov first' => [box('ftyp', 'isom').box('moov', 'header').box('mdat', 'media'), true],
    'mdat first' => [box('ftyp', 'isom').box('mdat', 'media').box('moov', 'header'), false],
    'moov after a 64-bit box' => [box('ftyp', 'isom').largeBox('free', 'padding').box('moov', 'header'), true],
    'mdat running to the end of the file' => [box('ftyp', 'isom').pack('N', 0).'mdat'.'media', false],
    'neither box' => [box('ftyp', 'isom').box('free', 'padding'), null],
    'a broken box size' => [pack('N', 3).'ftyp', null],
    'not an mp4 at all' => ['plain text', null],
]);

test('returns null for a file that does not exist', function () {
    $result = app(DetectFaststart::class)->handle('/does/not/exist.mp4');

    expect($result)->toBeNull();
});
