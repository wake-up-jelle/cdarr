<?php

use App\Data\ConversionProgress;

test('estimates the time left from the speed', function () {
    expect(new ConversionProgress(seconds: 600.0, speed: 4.0)->secondsLeft(3000.0))->toBe(600.0);
});

test('has no estimate without a speed or a duration', function (?float $speed, ?float $duration) {
    expect(new ConversionProgress(seconds: 600.0, speed: $speed)->secondsLeft($duration))->toBeNull();
})->with([
    'no speed yet' => [null, 3000.0],
    'unknown duration' => [4.0, null],
]);
