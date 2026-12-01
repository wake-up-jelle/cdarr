<?php

namespace App\Http\Integrations\Arr\Requests;

use App\Data\ArrRootFolder;
use Illuminate\Support\Collection;
use Illuminate\Support\Fluent;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

class GetRootFolders extends Request
{
    protected Method $method = Method::GET;

    public function __construct(private readonly string $apiVersion) {}

    public function resolveEndpoint(): string
    {
        return "/api/{$this->apiVersion}/rootfolder";
    }

    /**
     * @return Collection<int, ArrRootFolder>
     */
    public function createDtoFromResponse(Response $response): Collection
    {
        return collect($response->array())
            ->map(fn (mixed $folder): ArrRootFolder => ArrRootFolder::fromJson(new Fluent(is_array($folder) ? $folder : [])))
            ->values();
    }
}
