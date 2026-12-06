<?php

namespace App\Http\Controllers\Activity;

use App\Enums\ConversionStatus;
use App\Http\Controllers\Controller;
use App\Models\Conversion;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class QueueController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('activity/Queue', [
            'conversions' => Conversion::query()
                ->whereIn('status', ConversionStatus::active())
                ->orderBy('id')
                ->get()
                ->map(fn (Conversion $conversion): array => [
                    'id' => $conversion->id,
                    'fileName' => $conversion->fileName(),
                    'path' => $conversion->path,
                    'status' => $conversion->status->value,
                    'statusLabel' => $conversion->status->label(),
                    'percent' => $this->percent($conversion),
                    'speed' => $conversion->status === ConversionStatus::Converting ? $conversion->speed : null,
                    'secondsLeft' => $conversion->status === ConversionStatus::Converting ? $conversion->secondsLeft() : null,
                    'cancelRequested' => $conversion->cancel_requested,
                ]),
        ]);
    }

    public function cancel(Conversion $conversion): RedirectResponse
    {
        $cancelledQueued = Conversion::query()
            ->whereKey($conversion->id)
            ->where('status', ConversionStatus::Queued->value)
            ->update([
                'status' => ConversionStatus::Cancelled->value,
                'finished_at' => now(),
            ]);

        if ($cancelledQueued > 0) {
            Inertia::flash('toast', ['type' => 'success', 'message' => __(':file removed from the queue.', ['file' => $conversion->fileName()])]);

            return back();
        }

        $requestedCancel = Conversion::query()
            ->whereKey($conversion->id)
            ->where('status', ConversionStatus::Converting->value)
            ->update(['cancel_requested' => true]);

        if ($requestedCancel > 0) {
            Inertia::flash('toast', ['type' => 'success', 'message' => __('Cancelling :file…', ['file' => $conversion->fileName()])]);

            return back();
        }

        $status = $conversion->fresh()?->status;

        Inertia::flash('toast', in_array($status, [ConversionStatus::Verifying, ConversionStatus::Replacing], true)
            ? ['type' => 'warning', 'message' => __(':file is already being verified or replaced and can no longer be cancelled.', ['file' => $conversion->fileName()])]
            : ['type' => 'info', 'message' => __(':file is no longer in the queue.', ['file' => $conversion->fileName()])]);

        return back();
    }

    private function percent(Conversion $conversion): ?float
    {
        if (in_array($conversion->status, [ConversionStatus::Verifying, ConversionStatus::Replacing], true)) {
            return 100.0;
        }

        if ($conversion->status !== ConversionStatus::Converting || ! $conversion->duration || $conversion->seconds_done === null) {
            return null;
        }

        return min(100.0, round($conversion->seconds_done / $conversion->duration * 100, 1));
    }
}
