<?php

declare(strict_types=1);

namespace PrismCms\Tests\Theme;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use PrismCms\Theme\Contrast;
use PrismCms\Theme\Theme;

#[CoversClass(Theme::class)]
#[CoversClass(Contrast::class)]
class ThemeTest extends TestCase
{
    private function theme(): Theme
    {
        return new Theme(
            tokens: [
                '--ground' => ['label' => 'Ground', 'type' => 'color'],
                '--accent' => ['label' => 'Accent', 'type' => 'color'],
                '--font-display' => ['label' => 'Headings', 'type' => 'font', 'options' => [
                    'Serif' => ['family' => 'Georgia, serif'],
                    'Tight' => ['family' => '"Inter Tight", sans-serif', 'href' => 'https://fonts.example/tight.css'],
                ]],
                '--logo-height' => ['label' => 'Logo', 'type' => 'length', 'min' => 3, 'max' => 7, 'unit' => 'rem'],
            ],
            defaults: ['--ground' => '#111111', '--accent' => '#f0904a', '--font-display' => 'Serif', '--logo-height' => '3.9'],
            presets: ['Blue' => ['--accent' => '#b3bddd', '--ground-deep' => '#0a0a0a']],
            contrast: [['--accent', '--ground', 'Accent on ground']],
        );
    }

    #[Test]
    public function nothing_chosen_prints_nothing(): void
    {
        $this->assertSame('', $this->theme()->css($this->theme()->chosen(null, [])));
    }

    #[Test]
    public function a_preset_prints_its_tokens_including_ones_that_are_not_tunable(): void
    {
        $this->assertSame(
            ':root { --accent: #b3bddd; --ground-deep: #0a0a0a; }',
            $this->theme()->css($this->theme()->chosen('Blue', [])),
        );
    }

    #[Test]
    public function an_override_wins_over_its_preset(): void
    {
        $chosen = $this->theme()->chosen('Blue', ['--accent' => ['value' => '#ff0000', 'base' => '#b3bddd']]);

        $this->assertSame('#ff0000', $chosen['--accent']);
    }

    #[Test]
    public function invalid_overrides_are_never_printed(): void
    {
        $chosen = $this->theme()->chosen(null, [
            '--accent' => ['value' => 'red;}body{display:none', 'base' => null],
            '--font-display' => ['value' => 'Comic Sans', 'base' => null],
            '--logo-height' => ['value' => '99', 'base' => null],
            '--not-tunable' => ['value' => '#000000', 'base' => null],
        ]);

        $this->assertSame([], $chosen);
    }

    #[Test]
    public function fonts_print_their_family_and_lengths_their_unit(): void
    {
        $chosen = $this->theme()->chosen(null, [
            '--font-display' => ['value' => 'Tight', 'base' => 'Serif'],
            '--logo-height' => ['value' => '5', 'base' => '3.9'],
        ]);

        $this->assertSame(':root { --font-display: "Inter Tight", sans-serif; --logo-height: 5rem; }', $this->theme()->css($chosen));
        $this->assertSame(['https://fonts.example/tight.css'], $this->theme()->fontLinks($chosen));
    }

    #[Test]
    public function the_base_is_the_preset_value_else_the_design_value(): void
    {
        $this->assertSame('#b3bddd', $this->theme()->base('--accent', 'Blue'));
        $this->assertSame('#111111', $this->theme()->base('--ground', 'Blue'));
    }

    #[Test]
    public function it_names_pairs_below_the_minimum_contrast(): void
    {
        $theme = $this->theme();

        $this->assertSame([], $theme->contrastFailures($theme->effective([])));
        $this->assertSame(['Accent on ground (1.2:1)'], $theme->contrastFailures($theme->effective(['--accent' => '#222222'])));
    }

    #[Test]
    public function contrast_matches_wcag(): void
    {
        $this->assertEqualsWithDelta(21.0, Contrast::ratio('#000000', '#ffffff'), 0.01);
        $this->assertNull(Contrast::ratio('var(--accent)', '#ffffff'));
    }
}
