<?php

declare(strict_types=1);

namespace PrismCms\Tests\View;

use Generator;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PrismCms\Tests\TestCase;

#[CoversNothing]
class BackToTopTest extends TestCase
{
    public static function placementProvider(): Generator
    {
        yield 'the defaults' => ['<x-prism::back-to-top />', 'data-threshold="200" data-position="right"'];
        yield 'a site\'s own threshold and corner' => ['<x-prism::back-to-top threshold="140" position="left" />', 'data-threshold="140" data-position="left"'];
    }

    #[Test]
    #[DataProvider('placementProvider')]
    public function it_places_the_arrow_by_its_threshold_and_corner(string $component, string $attributes): void
    {
        $this->blade($component)->assertSee('<div class="back-to-top-link" '.$attributes.'>', escape: false);
    }

    #[Test]
    public function it_links_back_to_the_top_with_a_label(): void
    {
        $this->blade('<x-prism::back-to-top />')->assertSee('<a href="#top" aria-label="Back to top">', escape: false);
    }

    #[Test]
    public function the_arrow_takes_the_accent_colour(): void
    {
        $this->blade('<x-prism::back-to-top />')->assertSee(':where(.back-to-top-link path) { fill: var(--accent);', escape: false);
    }
}
