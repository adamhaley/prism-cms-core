@props(['page'])
@php
    $settings = config('prism.models.site_setting')::current();
    $navPages = config('prism.models.page')::query()
        ->where('is_published', true)
        ->where('show_in_nav', true)
        ->whereNull('parent_id')
        ->orderBy('sort_order')
        ->get();
    $isHome = $page->template->isHome();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $page->meta_title ?: ($isHome ? config('app.name') : $page->title.' | '.config('app.name')) }}</title>
    @if ($page->meta_description)
        <meta name="description" content="{{ $page->meta_description }}">
    @endif
    @if ($ogImage = $page->og_image ?: $page->hero_image)
        <meta property="og:image" content="{{ Storage::disk('public')->url($ogImage) }}">
    @endif
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
    <x-prism::theme />
</head>
<body>
    <a class="skip-link" href="#main">Skip to content</a>
    <header class="site-header">
        <div class="container header-inner">
            <a class="site-name" href="/" @if ($isHome) aria-current="page" @endif>{{ config('app.name') }}</a>
            @if ($navPages->isNotEmpty())
                <nav class="site-nav" aria-label="Main">
                    @foreach ($navPages as $navPage)
                        <a href="{{ $navPage->nav_anchor ? ($isHome ? '' : '/').'#'.ltrim($navPage->nav_anchor, '#') : $navPage->url() }}"
                           @if ($navPage->is($page)) aria-current="page" @endif>{{ $navPage->title }}</a>
                    @endforeach
                </nav>
            @endif
        </div>
    </header>

    <main id="main">
        {{ $slot }}
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            @if ($settings->contact_email || $settings->phone || $settings->address)
                <address class="contact-details">
                    @if ($settings->contact_email)
                        <a href="mailto:{{ $settings->contact_email }}"><x-prism::icon name="email" />{{ $settings->contact_email }}</a>
                    @endif
                    @if ($settings->phone)
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $settings->phone) }}"><x-prism::icon name="phone" />{{ $settings->phone }}</a>
                    @endif
                    @if ($settings->address)
                        <span><x-prism::icon name="address" /><span>{!! nl2br(e($settings->address)) !!}</span></span>
                    @endif
                </address>
            @endif
            @if ($settings->socialLinks->isNotEmpty())
                <ul class="social-links">
                    @foreach ($settings->socialLinks as $link)
                        <li><a href="{{ $link->url }}" rel="me noopener" target="_blank" aria-label="{{ $link->platform->getLabel() }}" title="{{ $link->platform->getLabel() }}"><x-prism::icon :name="$link->platform->value" /></a></li>
                    @endforeach
                </ul>
            @endif
            <p class="copyright">&copy; {{ now()->year }} {{ config('app.name') }}</p>
        </div>
    </footer>
</body>
</html>
