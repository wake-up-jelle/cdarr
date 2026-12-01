<?php

namespace Database\Seeders;

use App\Data\ArrRootFolder;
use App\Enums\ArrType;
use App\Http\Integrations\Arr\Requests\AddRootFolder;
use App\Http\Integrations\Arr\Requests\GetRootFolders;
use App\Models\ArrConnection;
use Illuminate\Database\Seeder;
use Saloon\Exceptions\SaloonException;

class SandboxSeeder extends Seeder
{
    private const array SANDBOX = [
        'sonarr' => ['url' => 'http://sonarr-dev:8989', 'api_key' => '00000000000000000000000000500a77', 'root_folder' => '/sandbox/media/tv'],
        'radarr' => ['url' => 'http://radarr-dev:7878', 'api_key' => '00000000000000000000000000a0aa77', 'root_folder' => '/sandbox/media/movies'],
    ];

    /**
     * Connect cdarr to the sandbox Sonarr and Radarr from .devcontainer/compose.yaml and give them their root folders.
     */
    public function run(): void
    {
        foreach (self::SANDBOX as $type => $sandbox) {
            $connection = ArrConnection::query()->firstOrCreate(
                ['type' => ArrType::from($type), 'name' => ArrType::from($type)->label().' (sandbox)'],
                ['url' => $sandbox['url'], 'api_key' => $sandbox['api_key'], 'api_version' => 'v3', 'enabled' => true],
            );

            $this->ensureRootFolder($connection, $sandbox['root_folder']);
        }
    }

    private function ensureRootFolder(ArrConnection $connection, string $path): void
    {
        $apiVersion = $connection->api_version ?? 'v3';
        $connector = $connection->connector();

        try {
            $rootFoldersRequest = new GetRootFolders($apiVersion);
            $rootFolders = $rootFoldersRequest->createDtoFromResponse($connector->send($rootFoldersRequest));

            if ($rootFolders->contains(fn (ArrRootFolder $folder): bool => $folder->path === $path)) {
                return;
            }

            $connector->send(new AddRootFolder($apiVersion, $path));
        } catch (SaloonException $exception) {
            $this->command?->warn("Could not give {$connection->name} the root folder {$path}: {$exception->getMessage()}");
        }
    }
}
