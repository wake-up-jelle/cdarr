<?php

namespace App\Http\Integrations\Arr\Requests;

use App\Data\ArrCommand;
use Illuminate\Support\Fluent;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

class TriggerCommand extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    /**
     * @param  array<string, mixed>  $parameters
     */
    public function __construct(
        private readonly string $apiVersion,
        private readonly string $name,
        private readonly array $parameters = [],
    ) {}

    public function resolveEndpoint(): string
    {
        return "/api/{$this->apiVersion}/command";
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        return [
            'name' => $this->name,
            ...$this->parameters,
        ];
    }

    public function createDtoFromResponse(Response $response): ArrCommand
    {
        return ArrCommand::fromJson(new Fluent($response->array()));
    }
}
