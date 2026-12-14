<?php

declare(strict_types=1);

namespace PrismCms\Snapshot;

/** Where a site's content snapshot lives: `snapshot.json` plus the files its rows use. */
class ContentSnapshot
{
    public const string File = 'snapshot.json';

    /** The configured folder: relative to the app's root, or absolute as given. */
    public static function path(): string
    {
        $path = (string) config('prism.snapshot.path', 'database/seeders/content');

        return str_starts_with($path, '/') ? $path : base_path($path);
    }
}
