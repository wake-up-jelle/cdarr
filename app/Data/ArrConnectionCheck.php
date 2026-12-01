<?php

namespace App\Data;

use Illuminate\Support\Collection;

final readonly class ArrConnectionCheck
{
    /**
     * @param  Collection<int, ArrRootFolder>  $rootFolders
     */
    public function __construct(
        public string $apiVersion,
        public ArrSystemStatus $status,
        public Collection $rootFolders,
    ) {}
}
