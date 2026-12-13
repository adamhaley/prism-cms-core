<?php

declare(strict_types=1);

namespace PrismCms\Launch;

use Closure;
use DateTimeInterface;
use PrismCms\Models\Page;

/**
 * The URLs in `/sitemap.xml`: every published page, plus what modules and sites register,
 * typically in a service provider's boot():
 *
 *     app(Sitemap::class)->register(fn () => Post::query()->published()->get()
 *         ->map(fn (Post $post) => ['url' => $post->url(), 'lastmod' => $post->updated_at]));
 *
 * Each entry's `url` is a path or a full URL.
 */
class Sitemap
{
    /** @var list<Closure(): iterable<array{url: string, lastmod?: ?DateTimeInterface}>> */
    private array $sources = [];

    /** @param Closure(): iterable<array{url: string, lastmod?: ?DateTimeInterface}> $source */
    public function register(Closure $source): static
    {
        $this->sources[] = $source;

        return $this;
    }

    /** @return list<array{url: string, lastmod: ?DateTimeInterface}> */
    public function entries(): array
    {
        /** @var class-string<Page> $pageModel */
        $pageModel = config('prism.models.page');

        $entries = $pageModel::query()
            ->where('is_published', true)
            ->orderBy('path')
            ->get()
            ->map(fn (Page $page): array => ['url' => $page->url(), 'lastmod' => $page->updated_at])
            ->all();

        foreach ($this->sources as $source) {
            foreach ($source() as $entry) {
                $entries[] = ['url' => $entry['url'], 'lastmod' => $entry['lastmod'] ?? null];
            }
        }

        return array_map(fn (array $entry): array => ['url' => self::absolute($entry['url']), 'lastmod' => $entry['lastmod']], $entries);
    }

    /** A full URL, keeping a page path's trailing slash (Laravel's url() drops it). */
    private static function absolute(string $url): string
    {
        return preg_match('#^https?://#', $url) === 1 ? $url : url('/').'/'.ltrim($url, '/');
    }
}
