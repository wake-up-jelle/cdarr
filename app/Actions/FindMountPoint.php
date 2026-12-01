<?php

namespace App\Actions;

use Illuminate\Support\Facades\Process;

final class FindMountPoint
{
    public function handle(string $path): ?string
    {
        $result = Process::run([
            'findmnt',
            '--target', $path, // the mount that holds this file or folder, read from the kernel's mount table (/proc/self/mountinfo)
            '--noheadings',
            '--first-only',
            '--output', 'TARGET',
        ]);

        $mountPoint = trim($result->output());

        return $result->successful() && $mountPoint !== '' ? $mountPoint : null;
    }
}
