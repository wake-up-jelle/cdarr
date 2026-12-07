<?php

namespace App\Data;

use Illuminate\Support\Fluent;
use Illuminate\Support\Str;

final readonly class Release
{
    public function __construct(
        public string $version,
        public string $tagName,
        public string $name,
        public string $body,
        public string $url,
        public ?string $publishedAt,
        public bool $prerelease,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromGitHub(array $data): self
    {
        $item = new Fluent($data);
        $tagName = trim($item->string('tag_name')->toString());
        $name = trim($item->string('name')->toString());
        $publishedAt = trim($item->string('published_at')->toString());

        return new self(
            version: self::normalizeVersion($tagName),
            tagName: $tagName,
            name: $name !== '' ? $name : $tagName,
            body: trim($item->string('body')->toString()),
            url: trim($item->string('html_url')->toString()),
            publishedAt: $publishedAt !== '' ? $publishedAt : null,
            prerelease: $item->boolean('prerelease'),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $item = new Fluent($data);
        $publishedAt = trim($item->string('publishedAt')->toString());

        return new self(
            version: $item->string('version')->toString(),
            tagName: $item->string('tagName')->toString(),
            name: $item->string('name')->toString(),
            body: $item->string('body')->toString(),
            url: $item->string('url')->toString(),
            publishedAt: $publishedAt !== '' ? $publishedAt : null,
            prerelease: $item->boolean('prerelease'),
        );
    }

    public static function normalizeVersion(string $version): string
    {
        return Str::ltrim(trim($version), 'vV');
    }

    /**
     * @return array{version: string, tagName: string, name: string, body: string, url: string, publishedAt: string|null, prerelease: bool}
     */
    public function toArray(): array
    {
        return [
            'version' => $this->version,
            'tagName' => $this->tagName,
            'name' => $this->name,
            'body' => $this->body,
            'url' => $this->url,
            'publishedAt' => $this->publishedAt,
            'prerelease' => $this->prerelease,
        ];
    }
}
