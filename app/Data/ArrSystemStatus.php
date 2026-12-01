<?php

namespace App\Data;

use Illuminate\Support\Fluent;

final readonly class ArrSystemStatus
{
    public function __construct(
        public string $appName,
        public string $instanceName,
        public string $version,
    ) {}

    /**
     * @param  Fluent<string, mixed>  $json
     */
    public static function fromJson(Fluent $json): self
    {
        $appName = $json->string('appName')->toString();

        return new self(
            appName: $appName,
            instanceName: $json->string('instanceName', $appName)->toString(),
            version: $json->string('version')->toString(),
        );
    }
}
