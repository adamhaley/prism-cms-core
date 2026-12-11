<?php

declare(strict_types=1);

namespace PrismCms\Theme;

/**
 * A site's theme, declared in code (`prism.theme`): which tokens the owner may tune, the
 * design's value for each, named presets and the text pairs that must stay readable. The
 * database holds only the owner's choices (a preset name and single-token overrides), so a
 * design pass that changes a default or a preset reaches the live site on deploy.
 *
 * Values are kept as the owner picks them: a hex colour, a font's label, a number for a length.
 *
 * @phpstan-type TokenSpec array{label: string, type: 'color'|'font'|'length', options?: array<string, array{family: string, href?: string}>, min?: float, max?: float, step?: float, unit?: string}
 * @phpstan-type Override array{value: string, base: ?string}
 */
final class Theme
{
    /** WCAG AA for normal text. */
    public const float MinimumContrast = 4.5;

    /**
     * @param  array<string, TokenSpec>  $tokens  tunable tokens, in panel order
     * @param  array<string, string>  $defaults  the design's value of each tunable token, as in the stylesheet
     * @param  array<string, array<string, string>>  $presets  name => token => value
     * @param  list<array{0: string, 1: string, 2?: string}>  $contrast  [text token, ground token, label]
     */
    public function __construct(
        public readonly array $tokens,
        public readonly array $defaults = [],
        public readonly array $presets = [],
        public readonly array $contrast = [],
    ) {}

    /** The site's theme, or null when it declares none (no panel, no theme output). */
    public static function current(): ?self
    {
        $config = config('prism.theme');

        if (! is_array($config) || empty($config['tokens'])) {
            return null;
        }

        return new self(
            $config['tokens'],
            $config['defaults'] ?? [],
            $config['presets'] ?? [],
            $config['contrast'] ?? [],
        );
    }

    /** The value a token falls back to without an override: the preset's, else the design's. */
    public function base(string $token, ?string $preset): ?string
    {
        return $this->presets[$preset ?? ''][$token] ?? $this->defaults[$token] ?? null;
    }

    /**
     * The tokens to print after the stylesheet: the preset's, then the owner's valid overrides.
     * Empty when nothing was chosen, so the stylesheet's own values stand.
     *
     * @param  array<string, Override>  $overrides
     * @return array<string, string> token => value as picked
     */
    public function chosen(?string $preset, array $overrides): array
    {
        $values = $this->presets[$preset ?? ''] ?? [];

        foreach ($overrides as $token => $override) {
            if ($this->isValid($token, $override['value'] ?? null)) {
                $values[$token] = $override['value'];
            }
        }

        return $values;
    }

    /**
     * Every tunable token's value as the page will show it: the design's, then the chosen ones.
     *
     * @param  array<string, string>  $chosen
     * @return array<string, string>
     */
    public function effective(array $chosen): array
    {
        return [...$this->defaults, ...$chosen];
    }

    /** Whether a value may be stored for a tunable token (and so printed into a style block). */
    public function isValid(string $token, mixed $value): bool
    {
        $spec = $this->tokens[$token] ?? null;

        if ($spec === null || ! is_string($value) || $value === '') {
            return false;
        }

        return match ($spec['type']) {
            'color' => (bool) preg_match('/^#[0-9a-f]{6}$/i', $value),
            'font' => isset($spec['options'][$value]),
            'length' => is_numeric($value)
                && (float) $value >= ($spec['min'] ?? PHP_INT_MIN)
                && (float) $value <= ($spec['max'] ?? PHP_INT_MAX),
        };
    }

    /**
     * The CSS for a set of chosen values: a `:root` block, or an empty string.
     *
     * @param  array<string, string>  $values
     */
    public function css(array $values): string
    {
        $declarations = [];

        foreach ($values as $token => $value) {
            $css = $this->cssValue($token, $value);

            if ($css !== null) {
                $declarations[] = "{$token}: {$css};";
            }
        }

        return $declarations === [] ? '' : ':root { '.implode(' ', $declarations).' }';
    }

    /**
     * Stylesheet links for the fonts in a set of values (only those not already the design's).
     *
     * @param  array<string, string>  $values
     * @return list<string>
     */
    public function fontLinks(array $values): array
    {
        $links = [];

        foreach ($values as $token => $value) {
            $href = $this->tokens[$token]['options'][$value]['href'] ?? null;

            if (($this->tokens[$token]['type'] ?? null) === 'font' && $href !== null && $value !== ($this->defaults[$token] ?? null)) {
                $links[] = $href;
            }
        }

        return array_values(array_unique($links));
    }

    /**
     * The text pairs that fall below the minimum contrast, by label. Pairs whose values aren't
     * plain hex colours (a `var()` or a derived colour) can't be measured and are skipped.
     *
     * @param  array<string, string>  $effective
     * @return list<string>
     */
    public function contrastFailures(array $effective): array
    {
        $failures = [];

        foreach ($this->contrast as $pair) {
            [$text, $ground] = $pair;
            $ratio = Contrast::ratio($effective[$text] ?? '', $effective[$ground] ?? '');

            if ($ratio !== null && $ratio < self::MinimumContrast) {
                $failures[] = sprintf('%s (%.1f:1)', $pair[2] ?? "{$text} on {$ground}", $ratio);
            }
        }

        return $failures;
    }

    /**
     * The value to print for a token. Presets come from the site's code and may set tokens that
     * aren't tunable (shades worked out by the design, say); those are printed as written, but
     * never anything that could close the style block.
     */
    private function cssValue(string $token, string $value): ?string
    {
        $spec = $this->tokens[$token] ?? null;

        if ($spec === null) {
            return preg_match('/^--[a-z0-9-]+$/i', $token) && ! preg_match('/[<>{};]/', $value) ? $value : null;
        }

        if (! $this->isValid($token, $value)) {
            return null;
        }

        return match ($spec['type']) {
            'color' => strtolower($value),
            'font' => $spec['options'][$value]['family'],
            'length' => ((float) $value).($spec['unit'] ?? ''),
        };
    }
}
