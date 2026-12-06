<?php

namespace App\Actions;

use App\Data\ArrWebhookEvent;
use App\Data\RenamedMediaFile;
use App\Enums\ConversionStatus;
use App\Models\ArrConnection;
use App\Models\Conversion;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

final readonly class HandleArrWebhook
{
    public function __construct(private QueueConversion $queueConversion) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(ArrConnection $connection, ArrWebhookEvent $event): array
    {
        if ($event->type === 'Test') {
            return ['event' => 'Test', 'status' => 'ok'];
        }

        if (! $connection->enabled) {
            return ['event' => $event->type, 'status' => 'ignored', 'reason' => 'connection disabled'];
        }

        return match ($event->type) {
            'Download' => $this->handleDownload($connection, $event),
            'Rename' => $this->handleRename($event),
            'MovieFileDelete', 'EpisodeFileDelete' => $this->handleDelete($event),
            default => ['event' => $event->type, 'status' => 'ignored'],
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function handleDownload(ArrConnection $connection, ArrWebhookEvent $event): array
    {
        $this->cancelPaths($event->deletedPaths);

        $queued = 0;

        foreach ($event->paths as $path) {
            if (! File::isFile($path)) {
                Log::warning('Webhook file not found on disk.', [
                    'connection' => $connection->name,
                    'type' => $connection->type->value,
                    'path' => $path,
                ]);

                continue;
            }

            $conversion = $this->queueConversion->handle($path, $connection, $event->entityId);

            if ($conversion->wasRecentlyCreated) {
                $queued++;
            }
        }

        return ['event' => 'Download', 'status' => 'ok', 'queued' => $queued];
    }

    /**
     * @return array<string, mixed>
     */
    private function handleRename(ArrWebhookEvent $event): array
    {
        $updated = $event->renamedFiles->sum(
            fn (RenamedMediaFile $file): int => Conversion::query()
                ->where('path', $file->previousPath)
                ->where('status', ConversionStatus::Queued->value)
                ->update(['path' => $file->path]),
        );

        return ['event' => 'Rename', 'status' => 'ok', 'updated' => $updated];
    }

    /**
     * @return array<string, mixed>
     */
    private function handleDelete(ArrWebhookEvent $event): array
    {
        return ['event' => $event->type, 'status' => 'ok', 'cancelled' => $this->cancelPaths($event->paths)];
    }

    /**
     * @param  Collection<int, string>  $paths
     */
    private function cancelPaths(Collection $paths): int
    {
        return $paths->sum(function (string $path): int {
            $cancelledQueued = Conversion::query()
                ->where('path', $path)
                ->where('status', ConversionStatus::Queued->value)
                ->update([
                    'status' => ConversionStatus::Cancelled->value,
                    'finished_at' => now(),
                ]);

            $requestedCancel = Conversion::query()
                ->where('path', $path)
                ->where('status', ConversionStatus::Converting->value)
                ->update(['cancel_requested' => true]);

            return $cancelledQueued + $requestedCancel;
        });
    }
}
