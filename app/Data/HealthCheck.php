<?php

namespace App\Data;

use App\Enums\HealthCheckResult;
use Illuminate\Support\Fluent;

final readonly class HealthCheck
{
    public function __construct(
        public HealthCheckResult $type,
        public string $message,
        public ?string $link = null,
    ) {}

    /**
     * @param  array<array-key, mixed>  $check
     */
    public static function fromArray(array $check): self
    {
        $data = new Fluent($check);

        return new self(
            type: $data->enum('type', HealthCheckResult::class) ?? HealthCheckResult::Warning,
            message: $data->string('message')->toString(),
            link: $data->filled('link') ? $data->string('link')->toString() : null,
        );
    }

    /**
     * @return array{type: string, message: string, link: ?string}
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type->value,
            'message' => $this->message,
            'link' => $this->link,
        ];
    }
}
