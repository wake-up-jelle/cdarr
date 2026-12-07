<?php

namespace App\Http\Controllers\System;

use App\Enums\SystemEventLevel;
use App\Http\Controllers\Controller;
use App\Models\SystemEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EventsController extends Controller
{
    public function index(Request $request): Response
    {
        $levelFilter = SystemEventLevel::tryFrom($request->string('level')->toString());

        $query = SystemEvent::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($levelFilter !== null) {
            $query->where('level', $levelFilter);
        }

        $paginator = $query->paginate(50)->withQueryString();

        return Inertia::render('system/Events', [
            'levelFilter' => $levelFilter?->value,
            'events' => [
                'data' => $paginator->getCollection()->map(fn (SystemEvent $event): array => [
                    'id' => $event->id,
                    'level' => $event->level->value,
                    'levelLabel' => $event->level->label(),
                    'component' => $event->component,
                    'message' => $event->message,
                    'context' => $event->context,
                    'exception' => $event->exception,
                    'createdAt' => $event->created_at->toIso8601String(),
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

    public function destroy(): RedirectResponse
    {
        SystemEvent::query()->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Events cleared.')]);

        return back();
    }
}
