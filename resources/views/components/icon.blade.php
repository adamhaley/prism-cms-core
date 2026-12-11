{{-- An inline icon (PrismCms\Theme\Icon): a social platform by its SocialPlatform value, or
     email, phone or address. It takes the text colour and is hidden from screen readers, so the
     link around it carries the label. --}}
@props(['name'])
{!! PrismCms\Theme\Icon::svg($name, (string) $attributes->class('icon')->merge(['fill' => 'currentColor', 'aria-hidden' => 'true', 'focusable' => 'false'])) !!}
