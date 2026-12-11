<?php

declare(strict_types=1);

namespace PrismCms\Theme;

use InvalidArgumentException;

/**
 * The package's inline icons (resources/icons): one per social platform, named by its
 * PrismCms\Enums\SocialPlatform value, plus email, phone and address. Font Awesome Free
 * (CC BY 4.0); the credit stays in each file.
 */
final class Icon
{
    /** The icon's SVG markup, with the given attributes on its root element. */
    public static function svg(string $name, string $attributes = ''): string
    {
        $path = __DIR__.'/../../resources/icons/'.$name.'.svg';

        if (preg_match('/^[a-z]+$/', $name) !== 1 || ! is_file($path)) {
            throw new InvalidArgumentException("No Prism icon named [{$name}].");
        }

        return (string) preg_replace('/^<svg /', '<svg '.($attributes === '' ? '' : $attributes.' '), (string) file_get_contents($path), 1);
    }
}
