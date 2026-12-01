<?php

namespace App\Http\Integrations\Arr\Requests;

use App\Data\ArrApiInfo;
use Illuminate\Support\Fluent;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

class GetApiInfo extends Request
{
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/api';
    }

    public function createDtoFromResponse(Response $response): ArrApiInfo
    {
        return ArrApiInfo::fromJson(new Fluent($response->array()));
    }
}
