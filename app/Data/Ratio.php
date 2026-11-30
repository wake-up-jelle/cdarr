<?php

namespace App\Data;

use Illuminate\Support\Str;

final readonly class Ratio
{
    public function __construct(
        public int $numerator,
        public int $denominator,
    ) {}

    public static function parse(?string $ratio): ?self
    {
        if (! Str::isMatch('#^\d+[:/]\d+$#', (string) $ratio)) {
            return null;
        }

        [$numerator, $denominator] = Str::of((string) $ratio)->replace('/', ':')->explode(':')->map(fn (string $part): int => (int) $part)->all();

        if ($numerator === 0 || $denominator === 0) {
            return null;
        }

        return new self($numerator, $denominator);
    }

    public function simplified(): self
    {
        $divisor = self::greatestCommonDivisor($this->numerator, $this->denominator);

        return new self(intdiv($this->numerator, $divisor), intdiv($this->denominator, $divisor));
    }

    public function value(): float
    {
        return $this->numerator / $this->denominator;
    }

    public function toString(string $separator = ':'): string
    {
        return $this->numerator.$separator.$this->denominator;
    }

    private static function greatestCommonDivisor(int $a, int $b): int
    {
        return $b === 0 ? $a : self::greatestCommonDivisor($b, $a % $b);
    }
}
