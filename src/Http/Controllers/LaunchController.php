<?php

declare(strict_types=1);

namespace PrismCms\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use PrismCms\Enums\LaunchMode;
use PrismCms\Launch\PreviewAccess;
use PrismCms\Launch\Sitemap;

/** The preview link, robots.txt and sitemap.xml, each following the launch mode. */
class LaunchController
{
    public function preview(string $token): RedirectResponse
    {
        abort_unless(PreviewAccess::accepts($token), 404);

        return redirect('/')->withCookie(PreviewAccess::cookie());
    }

    public function robots(): Response
    {
        $rules = LaunchMode::current() === LaunchMode::Live
            ? "User-agent: *\nDisallow:\n\nSitemap: ".url('/sitemap.xml')."\n"
            : "User-agent: *\nDisallow: /\n";

        return response($rules)->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function sitemap(Sitemap $sitemap): Response
    {
        abort_unless(LaunchMode::current() === LaunchMode::Live, 404);

        $urls = array_map(
            fn (array $entry): string => '<url><loc>'.e($entry['url']).'</loc>'
                .($entry['lastmod'] ? '<lastmod>'.$entry['lastmod']->format('Y-m-d').'</lastmod>' : '').'</url>',
            $sitemap->entries(),
        );

        return response('<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.implode('', $urls).'</urlset>'."\n")
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
