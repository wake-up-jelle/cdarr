<?php

namespace App\Http\Integrations\GitHub\Requests;

use App\Data\Release;
use App\Data\ReleaseFeed;
use Illuminate\Support\Collection;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

class GetReleases extends Request
{
    protected Method $method = Method::GET;

    public function __construct(
        private readonly string $repository,
        private readonly ?string $etag = null,
    ) {}

    public function resolveEndpoint(): string
    {
        return "/repos/{$this->repository}/releases";
    }

    /**
     * @return array<string, int>
     */
    protected function defaultQuery(): array
    {
        return [
            'per_page' => 15,
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function defaultHeaders(): array
    {
        if ($this->etag === null || $this->etag === '') {
            return [];
        }

        return [
            'If-None-Match' => $this->etag,
        ];
    }

    public function createDtoFromResponse(Response $response): ReleaseFeed
    {
        $etagHeader = $response->header('ETag');
        $etag = is_string($etagHeader) && $etagHeader !== '' ? $etagHeader : $this->etag;

        if ($response->status() === 304) {
            return new ReleaseFeed(
                notModified: true,
                releases: collect(),
                etag: $etag,
            );
        }

        /** @var Collection<int, Release> $releases */
        $releases = collect($response->json())
            ->filter(fn (mixed $item): bool => is_array($item) && ! ($item['draft'] ?? false))
            ->map(fn (array $item): Release => Release::fromGitHub($item))
            ->filter(fn (Release $release): bool => $release->version !== '')
            ->values();

        return new ReleaseFeed(
            notModified: false,
            releases: $releases,
            etag: $etag,
        );
    }
}
