<?php

use App\Data\AudioStream;
use App\Data\Disposition;

function audioStreamTitled(?string $title, Disposition $disposition = new Disposition): AudioStream
{
    return new AudioStream(
        index: 1, codec: 'ac3', codecTag: null, profile: null, channels: 2, channelLayout: 'stereo',
        sampleRate: 48000, bitRate: null, language: 'eng', title: $title, disposition: $disposition,
    );
}

test('recognises commentary and audio description by their title in many languages', function (string $title) {
    expect(audioStreamTitled($title)->isSecondary())->toBeTrue();
})->with([
    'English commentary' => ['Director commentary'],
    'English description' => ['Descriptive Video Service'],
    'French' => ['Commentaire du réalisateur'],
    'French description' => ['Audiodescription'],
    'German' => ['Kommentar des Regisseurs'],
    'German description' => ['Audiodeskription'],
    'German Hörfilm' => ['Hörfilmfassung'],
    'Dutch' => ['Commentaar van de regisseur'],
    'Spanish' => ['Comentario del director'],
    'Spanish description' => ['Audiodescripción'],
    'Portuguese' => ['Comentário'],
    'Italian' => ['Commento del regista'],
    'Polish' => ['Komentarz reżysera'],
    'Polish description' => ['Audiodeskrypcja'],
    'Swedish description' => ['Syntolkning'],
    'Danish description' => ['Synstolkning'],
    'Russian' => ['Комментарий режиссёра'],
    'Russian description' => ['Тифлокомментарий'],
    'Japanese' => ['オーディオコメンタリー'],
    'Korean' => ['감독 코멘터리'],
    'upper case' => ['COMMENTARY'],
]);

test('treats ordinary track names as main tracks', function (?string $title) {
    expect(audioStreamTitled($title)->isSecondary())->toBeFalse();
})->with([
    'no title' => [null],
    'language' => ['English'],
    'format' => ['Main 5.1'],
    'stereo' => ['Stereo'],
    'German language' => ['Deutsch'],
    'French language' => ['Français'],
    'release name' => ['Surround 5.1 - DTS-HD MA'],
]);

test('recognises commentary and description by their flags without a title', function (Disposition $disposition) {
    expect(audioStreamTitled(null, $disposition)->isSecondary())->toBeTrue();
})->with([
    'commentary flag' => [new Disposition(comment: true)],
    'audio description flag' => [new Disposition(visualImpaired: true)],
    'hearing impaired flag' => [new Disposition(hearingImpaired: true)],
]);
