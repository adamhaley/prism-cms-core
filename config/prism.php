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
    | The accent colour used across the site and the admin until one is chosen in Site settings.
    */
    'accent_color' => env('PRISM_ACCENT_COLOR', '#2563eb'),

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

];
