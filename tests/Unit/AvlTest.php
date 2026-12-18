<?php

namespace Tests\Unit;

use App\Teltonika\Avl;
use App\Teltonika\ResponseParser;
use PHPUnit\Framework\TestCase;

class AvlTest extends TestCase
{
    public function test_parses_teltonika_codec8_example_packet(): void
    {
        // Example from the Teltonika wiki (Codec 8, 1 record)
        $hex = '000000000000003608010000016B40D8EA30010000000000000000000000000000000105021503010101425E0F01F10000601A014E0000000000000000010000C7CF';

        $p = Avl::parse(hex2bin($hex));

        $this->assertSame(Avl::CODEC_8, $p['codec']);
        $this->assertCount(1, $p['records']);
        $rec = $p['records'][0];
        $this->assertSame(1560161086000, $rec['timestamp_ms']);
        $this->assertSame(0, $rec['speed']);
        $this->assertSame(3, $rec['io'][0x15]);
        $this->assertSame(1, $rec['io'][0x01]);
        $this->assertSame(0x5E0F, $rec['io'][0x42]);
        $this->assertSame(0x601A, $rec['io'][0xF1]);
    }

    public function test_rejects_corrupted_crc(): void
    {
        $hex = '000000000000003608010000016B40D8EA30010000000000000000000000000000000105021503010101425E0F01F10000601A014E0000000000000000010000C7CE';
        $this->expectExceptionMessage('CRC mismatch');
        Avl::parse(hex2bin($hex));
    }

    public function test_encode_then_parse_roundtrip_with_negative_coordinates(): void
    {
        $frame = Avl::encodeCodec8([[
            'timestamp_ms' => 1700000000000,
            'lat' => -6.7924, 'lng' => 39.2083, 'speed' => 95,
            'io' => [239 => 1, 66 => 24100, 252 => 1, 16 => 123456789],
        ]]);

        $rec = Avl::parse($frame)['records'][0];
        $this->assertEqualsWithDelta(-6.7924, $rec['lat'], 0.000001);
        $this->assertEqualsWithDelta(39.2083, $rec['lng'], 0.000001);
        $this->assertSame(95, $rec['speed']);
        $this->assertSame(24100, $rec['io'][66]);
        $this->assertSame(123456789, $rec['io'][16]);
    }

    public function test_codec12_command_and_response(): void
    {
        $cmd = Avl::parse(Avl::encodeCommand('getver'));
        $this->assertSame(Avl::CODEC_12, $cmd['codec']);
        $this->assertSame(['type' => 5, 'text' => 'getver'], $cmd['responses'][0]);

        $resp = Avl::parse(Avl::encodeResponse('Ver:1.2'));
        $this->assertSame(6, $resp['responses'][0]['type']);
    }

    public function test_response_parser(): void
    {
        $v = ResponseParser::parse('Ver:04.00.00.Rev.13 GPS:AXN_5.1.7 Hw:FMB130 Init:2026-12-13 10:20:30');
        $this->assertSame('04.00.00.Rev.13', $v['firmware']);
        $this->assertSame([], $v['params']);

        $p = ResponseParser::parse('Param ID:2004 Value:vtms.latra.go.tz Param ID:2005 Value:11011');
        $this->assertSame(['2004' => 'vtms.latra.go.tz', '2005' => '11011'], $p['params']);

        $p = ResponseParser::parse('2004:host.example;2005:12000');
        $this->assertSame(['2004' => 'host.example', '2005' => '12000'], $p['params']);
    }
}
