<?php

declare(strict_types=1);

namespace PrismCms\Tests\Theme;

use Generator;
use Illuminate\Support\Facades\Blade;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PrismCms\Enums\SocialPlatform;
use PrismCms\Tests\TestCase;
use PrismCms\Theme\Icon;

#[CoversClass(Icon::class)]
class IconTest extends TestCase
{
    public static function iconProvider(): Generator
    {
        foreach (SocialPlatform::cases() as $platform) {
            yield $platform->value => [$platform->value];
        }

        yield 'email' => ['email'];
        yield 'phone' => ['phone'];
        yield 'address' => ['address'];
    }

    #[Test]
    #[DataProvider('iconProvider')]
    public function it_has_an_icon_for_every_platform_and_contact_detail(string $name): void
    {
        $this->assertStringStartsWith('<svg ', Icon::svg($name));
    }

    public static function unknownNameProvider(): Generator
    {
        yield 'no such icon' => ['mastodon'];
        yield 'a path' => ['../composer'];
    }

    #[Test]
    #[DataProvider('unknownNameProvider')]
    public function it_refuses_a_name_it_has_no_icon_for(string $name): void
    {
        $this->expectException(InvalidArgumentException::class);

        Icon::svg($name);
    }

    #[Test]
    public function the_component_prints_a_decorative_icon_in_the_text_colour(): void
    {
        $html = Blade::render('<x-prism::icon name="linkedin" class="footer-icon" />');

        $this->assertStringStartsWith('<svg fill="currentColor" aria-hidden="true" focusable="false" class="icon footer-icon" ', trim($html));
    }
}
