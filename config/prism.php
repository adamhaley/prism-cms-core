<?php

use PrismCms\Models\Page;
use PrismCms\Models\SiteSetting;

return [

    /*
    | The site's models: the core ones, or site models that extend them to add their own columns
    | and relations.
    */
    'models' => [
        'page' => Page::class,
        'site_setting' => SiteSetting::class,
    ],

    /*
    | The accent colour for the admin, and for a site without a theme until one is chosen in Site
    | settings. Sites print it only when one is chosen, so the stylesheet's own --accent stands.
    */
    'accent_color' => env('PRISM_ACCENT_COLOR', '#2563eb'),

    /*
    | The theme panel in Site settings: which tokens the owner may tune, the design's value of
    | each (as in public/css/site.css), named presets and the text pairs that must stay readable
    | (4.5:1). Null: no panel, and only the accent colour is offered. The design owns these
    | values in code; the database keeps only the preset's name and the owner's overrides.
    |
    | 'theme' => [
    |     'tokens' => [
    |         '--accent' => ['label' => 'Accent', 'type' => 'color'],
    |         '--font-display' => ['label' => 'Headings', 'type' => 'font', 'options' => [
    |             'Inter Tight' => ['family' => '"Inter Tight", system-ui, sans-serif',
    |                 'href' => 'https://fonts.googleapis.com/css2?family=Inter+Tight:wght@500;700&display=swap'],
    |         ]],
    |         '--logo-height' => ['label' => 'Logo size', 'type' => 'length', 'min' => 3, 'max' => 7, 'step' => 0.1, 'unit' => 'rem'],
    |     ],
    |     'defaults' => ['--accent' => '#f0904a', '--font-display' => 'Inter Tight', '--logo-height' => '3.9'],
    |     'presets' => ['Cooler' => ['--accent' => '#b3bddd', '--ground-deep' => '#241914']],
    |     'contrast' => [['--accent-ink', '--accent', 'Button text on accent']],
    | ],
    */
    'theme' => null,

    /*
    | The site's template enum. It implements PrismCms\Contracts\PageTemplate, so each template
    | says which view renders it, which form sections it uses and what extra data it needs.
    */
    'page_template' => 'App\\Enums\\PageTemplate',

    /*
    | Register the home route and the catch-all route that resolves every other URL to a page by
    | its path. Turn off to register PrismCms\Http\Controllers\PageController routes yourself.
    */
    'routes' => true,

    /*
    | Who may see the public site (PrismCms\Enums\LaunchMode): 'gate' shows a coming-soon page
    | (503) to everyone but signed-in users and browsers that opened the preview link,
    | /prism/preview/{preview_token}; 'noindex' shows the site but keeps it out of search
    | engines; 'live' is the launched site, with an open robots.txt and a sitemap. Both 'gate'
    | and 'noindex' send X-Robots-Tag: noindex. Change the token to revoke every preview link.
    */
    'launch' => [
        'mode' => env('PRISM_LAUNCH_MODE', 'live'),
        'preview_token' => env('PRISM_PREVIEW_TOKEN'),
    ],

    /*
    | The break-glass admin, seeded by PrismCms\Auth\BreakGlassAdminSeeder only locally and on
    | agent previews, the only places that accept a password. A weak local password is fine:
    | nowhere deployed seeds this account or accepts a password sign-in.
    */
    'admin' => [
        'name' => env('PRISM_ADMIN_NAME'),
        'email' => env('PRISM_ADMIN_EMAIL'),
        'password' => env('PRISM_ADMIN_PASSWORD'),
    ],

    /*
    | The content snapshot: `php artisan prism:content-export` writes the site's content to
    | `path` (snapshot.json and the files it uses), and PrismCms\Snapshot\ContentSnapshotSeeder
    | imports it into an empty database. Core and modules register their tables; list the
    | site's own here, after the tables they point to. `drafts` also exports unpublished rows:
    | only for a private repository.
    */
    'snapshot' => [
        'path' => 'database/seeders/content',
        'tables' => [],
        'drafts' => false,
    ],

];
