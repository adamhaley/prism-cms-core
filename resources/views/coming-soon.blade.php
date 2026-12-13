{{-- The coming-soon page shown while the site's launch mode is `gate`. Publish the views
     (vendor:publish --tag=prism-views) to change it. --}}
@php($email = config('prism.models.site_setting')::current()->contact_email)
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ config('app.name') }}: {{ __('prism::launch.title') }}</title>
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
    <x-prism::theme />
    <style>
        .prism-coming-soon { min-height: 100vh; display: grid; place-content: center; justify-items: center; gap: var(--space-m, 1.5rem); padding: var(--gutter, 1.5rem); text-align: center; background: var(--ground, #fff); color: var(--text, #222); font-family: var(--font-body, system-ui, sans-serif); }
        .prism-coming-soon h1 { margin: 0; font-family: var(--font-display, inherit); font-size: var(--step-4, 2.5rem); letter-spacing: var(--tracking-display, normal); color: var(--logo-color, inherit); }
        .prism-coming-soon p { margin: 0; max-width: 36rem; font-size: var(--step-1, 1.25rem); color: var(--text-dim, inherit); }
        .prism-coming-soon a { color: var(--highlight, inherit); }
    </style>
</head>
<body>
    <main class="prism-coming-soon">
        <h1>{{ config('app.name') }}</h1>
        <p>{{ __('prism::launch.message') }}</p>
        @if ($email)
            <p>{!! __('prism::launch.contact', ['email' => '<a href="mailto:'.e($email).'">'.e($email).'</a>']) !!}</p>
        @endif
    </main>
</body>
</html>
