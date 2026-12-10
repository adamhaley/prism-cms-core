<?php

declare(strict_types=1);

namespace PrismCms\Theme;

/**
 * The CSS custom properties every Prism site's stylesheet defines, by role. The published views
 * use only these, so a design that defines them all styles every template, and the theme panel
 * tunes them. Sites may add their own tokens beside them.
 */
final class TokenContract
{
    /** @var array<string, string> token => role */
    public const array Tokens = [
        '--ground-deepest' => 'deepest ground: footer',
        '--ground-deep' => 'deep ground: header',
        '--ground' => 'page ground',
        '--ground-raised' => 'raised panels and cards',
        '--ground-light' => 'contrasting light sections',
        '--text' => 'body text on the grounds',
        '--text-dim' => 'secondary text on the grounds',
        '--ink' => 'text on the light ground',
        '--ink-soft' => 'secondary text on the light ground',
        '--accent' => 'buttons and emphasis',
        '--accent-deep' => 'non-text accents: markers, rules, glows',
        '--accent-ink' => 'text on accent buttons',
        '--highlight' => 'headings, links and focus rings',
        '--rule' => 'hairlines and borders',
        '--logo-color' => 'the logo or site name',
        '--logo-height' => 'the logo in the header',
        '--font-display' => 'headings',
        '--font-body' => 'body text',
        '--tracking-display' => 'heading letter spacing',
        '--step--1' => 'small print, labels and buttons',
        '--step-0' => 'body text size',
        '--step-1' => 'lead text and h3',
        '--step-2' => 'h2 in content',
        '--step-3' => 'section headings',
        '--step-4' => 'hero heading',
        '--space-xs' => 'spacing, extra small',
        '--space-s' => 'spacing, small',
        '--space-m' => 'spacing, medium',
        '--space-l' => 'spacing, large',
        '--space-xl' => 'spacing between sections',
        '--gutter' => 'page side margin',
        '--max' => 'content width',
    ];
}
