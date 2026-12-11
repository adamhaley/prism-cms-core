<?php

declare(strict_types=1);

namespace PrismCms\Theme;

/** WCAG contrast between two colours. */
final class Contrast
{
    /** The contrast ratio (1 to 21) of two `#rrggbb` colours, or null if either isn't one. */
    public static function ratio(string $first, string $second): ?float
    {
        $lighter = self::luminance($first);
        $darker = self::luminance($second);

        if ($lighter === null || $darker === null) {
            return null;
        }

        if ($darker > $lighter) {
            [$lighter, $darker] = [$darker, $lighter];
        }

        return ($lighter + 0.05) / ($darker + 0.05);
    }

    private static function luminance(string $hex): ?float
    {
        if (! preg_match('/^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i', $hex, $match)) {
            return null;
        }

        $weights = [0.2126, 0.7152, 0.0722];
        $luminance = 0.0;

        foreach ([1, 2, 3] as $index) {
            $channel = hexdec($match[$index]) / 255;
            $linear = $channel <= 0.03928 ? $channel / 12.92 : (($channel + 0.055) / 1.055) ** 2.4;
            $luminance += $linear * $weights[$index - 1];
        }

        return $luminance;
    }
}
