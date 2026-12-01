<?php

namespace App\Http\Integrations\Arr\Requests;

use App\Data\ArrSystemStatus;
use Illuminate\Support\Fluent;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

class GetSystemStatus extends Request
{
    protected Method $method = Method::GET;

    public function __construct(private readonly string $apiVersion) {}

    public function resolveEndpoint(): string
    {
        return "/api/{$this->apiVersion}/system/status";
    }

    public function createDtoFromResponse(Response $response): ArrSystemStatus
    {
        return ArrSystemStatus::fromJson(new Fluent($response->array()));
    }
}
