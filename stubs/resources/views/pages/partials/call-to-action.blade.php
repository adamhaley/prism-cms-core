@php
    $contactPage = config('prism.models.page')::query()
        ->where('template', 'contact')
        ->where('is_published', true)
        ->first();
@endphp
@if ($page->cta_heading && $contactPage && ! $contactPage->is($page))
    <section class="call-to-action">
        <div class="container">
            @if ($page->cta_eyebrow)
                <p class="eyebrow">{{ $page->cta_eyebrow }}</p>
            @endif
            <h2>{{ $page->cta_heading }}</h2>
            <a class="button button-primary" href="{{ $contactPage->url() }}">{{ $page->cta_button_label ?: $contactPage->title }}</a>
        </div>
    </section>
@endif
