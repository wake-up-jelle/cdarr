<?php

namespace App\Http\Integrations\Arr\Requests;

use App\Data\ArrRootFolder;
use Illuminate\Support\Fluent;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

class AddRootFolder extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly string $apiVersion,
        private readonly string $path,
    ) {}

    public function resolveEndpoint(): string
    {
        return "/api/{$this->apiVersion}/rootfolder";
    }

    /**
     * @return array<string, string>
     */
    protected function defaultBody(): array
    {
        return ['path' => $this->path];
    }

    public function createDtoFromResponse(Response $response): ArrRootFolder
    {
        return ArrRootFolder::fromJson(new Fluent($response->array()));
    }
}
