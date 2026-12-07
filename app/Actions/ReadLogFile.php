<?php

namespace App\Actions;

use App\Data\LogFileTail;
use Illuminate\Support\Facades\File;
use SplFileObject;

final readonly class ReadLogFile
{
    public const int DEFAULT_MAX_BYTES = 262_144;

    public function __construct(private ListLogFiles $listLogFiles) {}

    public function handle(string $filename, int $maxBytes = self::DEFAULT_MAX_BYTES): ?LogFileTail
    {
        $path = $this->listLogFiles->resolvePath($filename);

        if ($path === null) {
            return null;
        }

        $size = File::size($path);

        if ($size === 0) {
            return new LogFileTail($filename, '', 0, false, 0);
        }

        if ($size <= $maxBytes) {
            $content = mb_scrub(File::get($path), 'UTF-8');

            return new LogFileTail($filename, $content, $size, false, $size);
        }

        $file = new SplFileObject($path, 'rb');
        $file->fseek($size - $maxBytes);
        $chunk = (string) $file->fread($maxBytes);

        $firstNewline = strpos($chunk, "\n");
        if ($firstNewline !== false) {
            $chunk = substr($chunk, $firstNewline + 1);
        }

        $content = mb_scrub($chunk, 'UTF-8');

        return new LogFileTail($filename, $content, $size, true, strlen($content));
    }
}
