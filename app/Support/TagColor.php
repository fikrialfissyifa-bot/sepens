<?php
namespace App\Support;

final class TagColor
{
    public const HEX_PATTERN = '/^#[0-9a-f]{6}$/iD';

    public static function textColor(string $hex): string
    {
        [$red, $green, $blue] = array_map(function (string $pair): float {
            $channel = hexdec($pair) / 255;

            return $channel <= 0.04045 ? $channel / 12.92 : (($channel + 0.055) / 1.055) ** 2.4;
        }, str_split(substr($hex, 1), 2));
        $luminance = 0.2126 * $red + 0.7152 * $green + 0.0722 * $blue;

        return $luminance > 0.179 ? '#000000' : '#FFFFFF';
    }
}
