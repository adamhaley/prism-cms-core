<?php

declare(strict_types=1);

namespace PrismCms\Snapshot;

/** Where a site's content snapshot lives: `snapshot.json` plus the files its rows use. */
class ContentSnapshot
{
    public const string File = 'snapshot.json';

    public static function path(): string
    {
        return base_path((string) config('prism.snapshot.path', 'database/seeders/content'));
    }
}
