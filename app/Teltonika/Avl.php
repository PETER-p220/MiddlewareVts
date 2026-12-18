<?php

namespace App\Teltonika;

use RuntimeException;

/**
 * Teltonika TCP protocol: Codec 8, Codec 8 Extended (AVL data) and Codec 12 (GPRS commands).
 */
final class Avl
{
    public const CODEC_8 = 0x08;
    public const CODEC_8E = 0x8E;
    public const CODEC_12 = 0x0C;

    /** CRC-16/IBM (ARC) as used by Teltonika. */
    public static function crc16(string $data): int
    {
        $crc = 0;
        $len = strlen($data);
        for ($i = 0; $i < $len; $i++) {
            $crc ^= ord($data[$i]);
            for ($b = 0; $b < 8; $b++) {
                $crc = ($crc & 1) ? (($crc >> 1) ^ 0xA001) : ($crc >> 1);
            }
        }

        return $crc;
    }

    /** Wrap a codec body (codec id ... second record count) into a full frame. */
    public static function frame(string $body): string
    {
        return "\0\0\0\0".pack('N', strlen($body)).$body.pack('N', self::crc16($body));
    }

    /**
     * Parse one complete frame.
     *
     * @return array{codec:int, records:array, responses:array}
     */
    public static function parse(string $packet): array
    {
        if (strlen($packet) < 12 || substr($packet, 0, 4) !== "\0\0\0\0") {
            throw new RuntimeException('Bad preamble');
        }

        $length = unpack('N', substr($packet, 4, 4))[1];
        if (strlen($packet) !== 8 + $length + 4) {
            throw new RuntimeException('Bad frame length');
        }

        $body = substr($packet, 8, $length);
        $crc = unpack('N', substr($packet, 8 + $length, 4))[1];
        if ($crc !== self::crc16($body)) {
            throw new RuntimeException('CRC mismatch');
        }

        $r = new Reader($body);
        $codec = $r->u8();

        return match ($codec) {
            self::CODEC_8, self::CODEC_8E => [
                'codec' => $codec,
                'records' => self::parseRecords($r, $codec === self::CODEC_8E),
                'responses' => [],
            ],
            self::CODEC_12 => [
                'codec' => $codec,
                'records' => [],
                'responses' => self::parseCodec12($r),
            ],
            default => throw new RuntimeException(sprintf('Unsupported codec 0x%02X', $codec)),
        };
    }

    private static function parseRecords(Reader $r, bool $ext): array
    {
        $count = $r->u8();
        $records = [];

        for ($n = 0; $n < $count; $n++) {
            $timestamp = $r->u64();
            $priority = $r->u8();
            $lng = $r->s32() / 10000000;
            $lat = $r->s32() / 10000000;
            $alt = $r->s16();
            $angle = $r->u16();
            $sats = $r->u8();
            $speed = $r->u16();

            $eventId = $ext ? $r->u16() : $r->u8();
            $ioTotal = $ext ? $r->u16() : $r->u8();

            $io = [];
            foreach ([1, 2, 4, 8] as $size) {
                $groupCount = $ext ? $r->u16() : $r->u8();
                for ($i = 0; $i < $groupCount; $i++) {
                    $id = $ext ? $r->u16() : $r->u8();
                    $io[$id] = $r->uint($size);
                }
            }
            if ($ext) {
                $variable = $r->u16();
                for ($i = 0; $i < $variable; $i++) {
                    $id = $r->u16();
                    $len = $r->u16();
                    $raw = $r->bytes($len);
                    $io[$id] = $len <= 8 ? self::bytesToInt($raw) : bin2hex($raw);
                }
            }

            $records[] = [
                'timestamp_ms' => $timestamp,
                'priority' => $priority,
                'lat' => $lat,
                'lng' => $lng,
                'altitude' => $alt,
                'angle' => $angle,
                'satellites' => $sats,
                'speed' => $speed,
                'event_io' => $eventId,
                'io_total' => $ioTotal,
                'io' => $io,
            ];
        }

        if ($r->u8() !== $count) {
            throw new RuntimeException('Record count mismatch');
        }

        return $records;
    }

    private static function parseCodec12(Reader $r): array
    {
        $qty = $r->u8();
        $out = [];
        for ($i = 0; $i < $qty; $i++) {
            $type = $r->u8();           // 0x05 command, 0x06 response
            $size = $r->u32();
            $out[] = ['type' => $type, 'text' => $r->bytes($size)];
        }

        return $out;
    }

    private static function bytesToInt(string $raw): int
    {
        $v = 0;
        foreach (str_split($raw) as $c) {
            $v = ($v << 8) | ord($c);
        }

        return $v;
    }

    /** Codec 12 command (server -> device). */
    public static function encodeCommand(string $command): string
    {
        $body = chr(self::CODEC_12)."\x01\x05".pack('N', strlen($command)).$command."\x01";

        return self::frame($body);
    }

    /** Codec 12 response (device -> server). Used by the simulator and tests. */
    public static function encodeResponse(string $text): string
    {
        $body = chr(self::CODEC_12)."\x01\x06".pack('N', strlen($text)).$text."\x01";

        return self::frame($body);
    }

    /**
     * Codec 8 AVL packet. Used by the simulator and tests.
     *
     * @param  array<int, array{timestamp_ms?:int, lat?:float, lng?:float, speed?:int, io?:array<int,int>}>  $records
     */
    public static function encodeCodec8(array $records): string
    {
        $body = chr(self::CODEC_8).chr(count($records));

        foreach ($records as $rec) {
            $ts = $rec['timestamp_ms'] ?? (int) (microtime(true) * 1000);
            $body .= pack('J', $ts)."\x01";
            $body .= pack('N', self::toUnsigned32((int) round(($rec['lng'] ?? 0) * 10000000)));
            $body .= pack('N', self::toUnsigned32((int) round(($rec['lat'] ?? 0) * 10000000)));
            $body .= pack('nnCn', 0, 0, 8, $rec['speed'] ?? 0);

            $io = $rec['io'] ?? [];
            $groups = [1 => [], 2 => [], 4 => [], 8 => []];
            foreach ($io as $id => $value) {
                $size = $value < 0x100 ? 1 : ($value < 0x10000 ? 2 : ($value < 0x100000000 ? 4 : 8));
                $groups[$size][$id] = $value;
            }

            $body .= "\x00".chr(count($io));
            foreach ($groups as $size => $items) {
                $body .= chr(count($items));
                foreach ($items as $id => $value) {
                    $body .= chr($id).match ($size) {
                        1 => chr($value),
                        2 => pack('n', $value),
                        4 => pack('N', $value),
                        8 => pack('J', $value),
                    };
                }
            }
        }

        $body .= chr(count($records));

        return self::frame($body);
    }

    private static function toUnsigned32(int $v): int
    {
        return $v < 0 ? $v + 0x100000000 : $v;
    }
}
