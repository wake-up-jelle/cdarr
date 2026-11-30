<?php

namespace App\Actions;

use Illuminate\Support\Facades\File;
use SplFileObject;

final class DetectFaststart
{
    private const int HEADER_SIZE = 8;

    private const int EXTENDED_HEADER_SIZE = 16;

    public function handle(string $path): ?bool
    {
        if (! File::isFile($path) || ! File::isReadable($path)) {
            return null;
        }

        $file = new SplFileObject($path, 'rb');
        $fileSize = File::size($path);
        $offset = 0;

        while ($offset + self::HEADER_SIZE <= $fileSize) {
            $file->fseek($offset);
            $header = $file->fread(self::EXTENDED_HEADER_SIZE);

            if ($header === false || strlen($header) < self::HEADER_SIZE) {
                return null;
            }

            $type = substr($header, 4, 4);

            if ($type === 'moov') {
                return true;
            }

            if ($type === 'mdat') {
                return false;
            }

            $size = match ($size = $this->uint32($header, 0)) {
                0 => $fileSize - $offset,
                1 => strlen($header) === self::EXTENDED_HEADER_SIZE ? $this->uint64($header, 8) : 0,
                default => $size,
            };

            if ($size < self::HEADER_SIZE) {
                return null;
            }

            $offset += $size;
        }

        return null;
    }

    private function uint32(string $bytes, int $offset): int
    {
        /** @var array{1: int} $value */
        $value = unpack('N', $bytes, $offset);

        return $value[1];
    }

    private function uint64(string $bytes, int $offset): int
    {
        /** @var array{1: int} $value */
        $value = unpack('J', $bytes, $offset);

        return $value[1];
    }
}
