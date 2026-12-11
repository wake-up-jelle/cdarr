<?php

namespace App\Http\Controllers\Activity;

use App\Actions\QueueConversion;
use App\Actions\RestoreOriginal;
use App\Enums\ConversionStatus;
use App\Exceptions\ReplaceFailed;
use App\Http\Controllers\Controller;
use App\Models\Conversion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Inertia\Inertia;
use Inertia\Response;

class HistoryController extends Controller
{
    private const int DEFAULT_PAGE_SIZE = 25;

    private const int MIN_PAGE_SIZE = 5;

    private const int MAX_PAGE_SIZE = 250;

    public function index(Request $request): Response
    {
        $statusFilter = ConversionStatus::tryFrom($request->string('status')->toString());

        if ($statusFilter !== null && ! in_array($statusFilter, ConversionStatus::finished(), true)) {
            $statusFilter = null;
        }

        $statuses = $statusFilter !== null ? [$statusFilter] : ConversionStatus::finished();
        $pageSize = $this->resolvePageSize($request);

        $paginator = Conversion::query()
            ->with('arrConnection.pathMappings')
            ->whereIn('status', $statuses)
            ->orderByDesc('finished_at')
            ->orderByDesc('id')
            ->paginate($pageSize)
            ->withQueryString();

        return Inertia::render('activity/History', [
            'statusFilter' => $statusFilter?->value,
            'pageSize' => $pageSize,
            'conversions' => [
                'data' => $paginator->getCollection()->map(fn (Conversion $conversion): array => [
                    'id' => $conversion->id,
                    'fileName' => $conversion->fileName(),
                    'directory' => File::dirname($conversion->path),
                    'path' => $conversion->path,
                    'outputPath' => $conversion->output_path,
                    'recycledPath' => $conversion->recycled_path,
                    'status' => $conversion->status->value,
                    'statusLabel' => $conversion->status->label(),
                    'source' => $conversion->arrConnection !== null
                        ? [
                            'name' => $conversion->arrConnection->name,
                            'type' => $conversion->arrConnection->type->value,
                        ]
                        : null,
                    'duration' => $conversion->duration,
                    'elapsedSeconds' => $conversion->started_at !== null && $conversion->finished_at !== null
                        ? (int) max(0, $conversion->started_at->diffInSeconds($conversion->finished_at))
                        : null,
                    'steps' => $conversion->steps ?? [],
                    'checks' => $conversion->checks ?? [],
                    'command' => $conversion->command,
                    'ffmpegOutput' => $conversion->ffmpeg_output,
                    'error' => $conversion->error,
                    'startedAt' => $conversion->started_at?->toIso8601String(),
                    'finishedAt' => $conversion->finished_at?->toIso8601String(),
                    'canRetry' => in_array($conversion->status, [ConversionStatus::Failed, ConversionStatus::Cancelled], true)
                        && File::isFile($conversion->mappedPath()),
                    'canRestore' => $conversion->status === ConversionStatus::Done
                        && $conversion->recycled_path !== null
                        && File::isFile($conversion->recycled_path),
                ])->values()->all(),
                'currentPage' => $paginator->currentPage(),
                'lastPage' => $paginator->lastPage(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
                'total' => $paginator->total(),
                'prevPageUrl' => $paginator->previousPageUrl(),
                'nextPageUrl' => $paginator->nextPageUrl(),
            ],
        ]);
    }

    public function retry(Conversion $conversion, QueueConversion $queueConversion): RedirectResponse
    {
        if (! in_array($conversion->status, [ConversionStatus::Failed, ConversionStatus::Cancelled], true)) {
            Inertia::flash('toast', ['type' => 'info', 'message' => __('Only failed or cancelled conversions can be retried.')]);

            return back();
        }

        $path = $conversion->mappedPath();

        if (! File::isFile($path)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __("Can't retry :file: the file is no longer on disk.", ['file' => $conversion->fileName()])]);

            return back();
        }

        $queued = $queueConversion->handle($path, $conversion->arrConnection, $conversion->arr_entity_id, $conversion->arr_path);

        Inertia::flash('toast', $queued->wasRecentlyCreated
            ? ['type' => 'success', 'message' => __('Queued :file for conversion.', ['file' => $conversion->fileName()])]
            : ['type' => 'info', 'message' => __(':file is already in the queue.', ['file' => $conversion->fileName()])]);

        return back();
    }

    public function restore(Conversion $conversion, RestoreOriginal $restoreOriginal): RedirectResponse
    {
        try {
            $restoreOriginal->handle($conversion);
        } catch (ReplaceFailed $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $exception->getMessage()]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Restored original :file.', ['file' => $conversion->fileName()])]);

        return back();
    }

    private function resolvePageSize(Request $request): int
    {
        $raw = $request->query('perPage');

        if (! is_numeric($raw)) {
            return self::DEFAULT_PAGE_SIZE;
        }

        return max(self::MIN_PAGE_SIZE, min(self::MAX_PAGE_SIZE, (int) $raw));
    }
}
