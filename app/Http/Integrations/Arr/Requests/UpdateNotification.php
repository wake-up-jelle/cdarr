<?php

namespace App\Http\Integrations\Arr\Requests;

use App\Data\ArrNotification;
use Illuminate\Support\Fluent;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

class UpdateNotification extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::PUT;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        private readonly string $apiVersion,
        private readonly int $notificationId,
        private readonly array $payload,
        private readonly bool $forceSave = false,
    ) {}

    public function resolveEndpoint(): string
    {
        return "/api/{$this->apiVersion}/notification/{$this->notificationId}";
    }

    /**
     * @return array<string, string>
     */
    protected function defaultQuery(): array
    {
        return $this->forceSave ? ['forceSave' => 'true'] : [];
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        return ['id' => $this->notificationId, ...$this->payload];
    }

    public function createDtoFromResponse(Response $response): ArrNotification
    {
        return ArrNotification::fromJson(new Fluent($response->array()));
    }
}
