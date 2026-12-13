<?php

declare(strict_types=1);

namespace PrismCms\Enums;

/**
 * Who may see the public site, set per environment in `PRISM_LAUNCH_MODE`. `Gate` shows a
 * coming-soon page to everyone but signed-in users and browsers holding the preview link;
 * `Noindex` shows the site but keeps it out of search engines; `Live` is the launched site.
 */
enum LaunchMode: string
{
    case Gate = 'gate';
    case Noindex = 'noindex';
    case Live = 'live';

    /** The configured mode. An unknown value gates the site rather than exposing it. */
    public static function current(): self
    {
        return self::tryFrom((string) config('prism.launch.mode')) ?? self::Gate;
    }
}
