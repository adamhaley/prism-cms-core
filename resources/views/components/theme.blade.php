{{-- The owner's theme choices, after the site's stylesheet: font links and a :root block of the
     chosen tokens. Prints nothing when nothing was chosen. Values are validated in PrismCms\Theme\Theme. --}}
@php
    $settings = config('prism.models.site_setting')::current();
    $css = $settings->themeCss();
@endphp
@foreach ($settings->themeFontLinks() as $href)
    <link rel="stylesheet" href="{{ $href }}">
@endforeach
@if ($css !== '')
    <style>{!! $css !!}</style>
@endif
