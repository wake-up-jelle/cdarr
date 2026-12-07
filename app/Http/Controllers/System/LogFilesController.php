<?php

namespace App\Http\Controllers\System;

use App\Actions\ClearLogFiles;
use App\Actions\ListLogFiles;
use App\Actions\ReadLogFile;
use App\Data\LogFile;
use App\Enums\LogLevel;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LogFilesController extends Controller
{
    public function index(ListLogFiles $listLogFiles): Response
    {
        return Inertia::render('system/LogFiles', [
            'logDirectory' => $listLogFiles->directory(),
            'logLevel' => LogLevel::current()->label(),
            'files' => $listLogFiles->handle()
                ->map(fn (LogFile $file): array => $file->toArray())
                ->all(),
        ]);
    }

    public function show(string $filename, ReadLogFile $readLogFile): JsonResponse
    {
        $tail = $readLogFile->handle($filename);

        abort_if($tail === null, 404);

        return response()->json($tail->toArray());
    }

    public function download(string $filename, ListLogFiles $listLogFiles): BinaryFileResponse
    {
        $path = $listLogFiles->resolvePath($filename);

        abort_if($path === null, 404);

        return response()->download($path, $filename, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    public function destroy(ClearLogFiles $clearLogFiles): RedirectResponse
    {
        $clearLogFiles->handle();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Log files cleared.')]);

        return back();
    }
}
