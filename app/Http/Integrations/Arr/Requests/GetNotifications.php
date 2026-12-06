<?php

namespace App\Http\Integrations\Arr\Requests;

use App\Data\ArrNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Fluent;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

class GetNotifications extends Request
{
    protected Method $method = Method::GET;

    public function __construct(private readonly string $apiVersion) {}

    public function resolveEndpoint(): string
    {
        return "/api/{$this->apiVersion}/notification";
    }

    /**
     * @return Collection<int, ArrNotification>
     */
    public function createDtoFromResponse(Response $response): Collection
    {
        return collect($response->array())
            ->map(fn (mixed $notification): ArrNotification => ArrNotification::fromJson(new Fluent(is_array($notification) ? $notification : [])))
            ->values();
    }
}
