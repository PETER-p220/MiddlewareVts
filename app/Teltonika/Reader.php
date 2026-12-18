<?php

namespace App\Teltonika;

use RuntimeException;

/** Sequential big-endian binary reader. */
final class Reader
{
    private int $pos = 0;

    public function __construct(private readonly string $data) {}

    public function bytes(int $n): string
    {
        if ($this->pos + $n > strlen($this->data)) {
            throw new RuntimeException('Unexpected end of data');
        }
        $chunk = substr($this->data, $this->pos, $n);
        $this->pos += $n;

        return $chunk;
    }

    public function u8(): int
    {
        return ord($this->bytes(1));
    }

    public function u16(): int
    {
        return unpack('n', $this->bytes(2))[1];
    }

    public function s16(): int
    {
        $v = $this->u16();

        return $v >= 0x8000 ? $v - 0x10000 : $v;
    }

    public function u32(): int
    {
        return unpack('N', $this->bytes(4))[1];
    }

    public function s32(): int
    {
        $v = $this->u32();

        return $v >= 0x80000000 ? $v - 0x100000000 : $v;
    }

    public function u64(): int
    {
        return unpack('J', $this->bytes(8))[1];
    }

    public function uint(int $size): int
    {
        return match ($size) {
            1 => $this->u8(),
            2 => $this->u16(),
            4 => $this->u32(),
            8 => $this->u64(),
        };
    }
}
