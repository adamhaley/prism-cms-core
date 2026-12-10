@php($settings = config('prism.models.site_setting')::current())
<x-layouts.site :page="$page">
    @include('pages.partials.hero')
    @include('pages.partials.content')
    @if ($settings->contact_email || $settings->phone)
        <section class="contact-options">
            <div class="container">
                @if ($settings->contact_email)
                    <a class="button button-primary" href="mailto:{{ $settings->contact_email }}">Email {{ $settings->contact_email }}</a>
                @endif
                @if ($settings->phone)
                    <a class="button button-secondary" href="tel:{{ preg_replace('/[^0-9+]/', '', $settings->phone) }}">Call {{ $settings->phone }}</a>
                @endif
            </div>
        </section>
    @endif
</x-layouts.site>
