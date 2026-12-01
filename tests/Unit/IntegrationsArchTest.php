<?php

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

/**
 * @return array<int, class-string>
 */
function integrationClasses(string $pattern): array
{
    $root = dirname(__DIR__, 2).'/app/Http/Integrations';

    return collect(new Filesystem()->glob("{$root}/{$pattern}"))
        ->map(fn (string $path): string => 'App\\Http\\Integrations\\'.Str::of($path)->after("{$root}/")->beforeLast('.php')->replace('/', '\\'))
        ->all();
}

test('every connector throws on errors, sets timeouts and speaks JSON', function (string $connector) {
    expect($connector)
        ->toBeSaloonConnector()
        ->toUseAlwaysThrowOnErrorsTrait()
        ->toUseTimeoutTrait()
        ->toUseAcceptsJsonTrait();
})->with(fn (): array => integrationClasses('*/*Connector.php'));

test('every request turns its response into a typed DTO', function (string $request) {
    expect($request)
        ->toBeSaloonRequest()
        ->toCreateDtoFromResponse();
})->with(fn (): array => integrationClasses('*/Requests/*.php'));

test('the arr connector sends the API key in a header and gives up quickly on a dead host', function () {
    expect('App\Http\Integrations\Arr\ArrConnector')
        ->toUseHeaderAuthentication()
        ->toSetConnectTimeout(connectTimeout: 5)
        ->toSetRequestTimeout(requestTimeout: 30);
});
