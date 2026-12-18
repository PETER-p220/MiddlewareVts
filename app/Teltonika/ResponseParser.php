<?php

namespace App\Teltonika;

/** Turns the text answers to getver / getparam into structured values. */
final class ResponseParser
{
    /** @return array{firmware:?string, params:array<string,string>} */
    public static function parse(string $text): array
    {
        $firmware = null;
        $params = [];

        if (preg_match('/\bVer:(\S+)/i', $text, $m)) {
            $firmware = $m[1];
        }

        // "Param ID:2004 Value:host Param ID:2005 Value:12000"
        if (preg_match_all('/Param ID:(\d+)\s+Value:(.*?)(?=\s*Param ID:|;?\s*$)/s', $text, $all, PREG_SET_ORDER)) {
            foreach ($all as $m) {
                $params[$m[1]] = trim($m[2]);
            }
        } elseif ($firmware === null && preg_match_all('/(\d+):([^;]*)/', $text, $all, PREG_SET_ORDER)) {
            // "2004:host;2005:12000"
            foreach ($all as $m) {
                $params[$m[1]] = trim($m[2]);
            }
        }

        return ['firmware' => $firmware, 'params' => $params];
    }
}
