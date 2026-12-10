<?php

namespace App\Support;

use App\Models\Restaurant;

final class GuestAppearance
{
    public const DEFAULTS = ['background' => '#F7F8FA', 'surface' => '#FFFFFF', 'accent' => '#D22630'];

    public static function colors(Restaurant $restaurant): array
    {
        $stored = $restaurant->settings['guest_appearance'] ?? [];
        $defaults = self::DEFAULTS;
        $defaults['accent'] = $restaurant->primary_color ?: $defaults['accent'];
        foreach ($defaults as $key => $fallback) {
            $candidate = $stored[$key] ?? $fallback;
            $defaults[$key] = is_string($candidate) && preg_match('/^#[0-9a-f]{6}$/iD', $candidate)
                ? $candidate : self::DEFAULTS[$key];
        }
        return $defaults;
    }

    public static function foreground(string $hex): string
    {
        $channels = array_map(fn ($channel) => $channel / 255, sscanf($hex, '#%02x%02x%02x'));
        [$red, $green, $blue] = array_map(fn ($value) => $value <= 0.04045
            ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4, $channels);
        $luminance = 0.2126 * $red + 0.7152 * $green + 0.0722 * $blue;
        return $luminance > 0.179 ? '#000000' : '#FFFFFF';
    }

    public static function style(array $colors): string
    {
        $style = [];
        foreach ($colors as $name => $hex) {
            $style[] = "--guest-$name:$hex";
            $style[] = "--guest-$name-ink:".self::foreground($hex);
        }
        return implode(';', $style);
    }
}
