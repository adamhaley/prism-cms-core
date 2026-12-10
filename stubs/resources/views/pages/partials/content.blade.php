@if ($page->body || $page->section_heading || $page->bullets || $page->buttons || $page->circle_image)
<section class="content">
    <div class="container content-inner">
        @if ($page->circle_image)
            <img class="circle-image" src="{{ Storage::disk('public')->url($page->circle_image) }}" alt="{{ $page->circle_image_alt }}">
        @endif
        <div class="prose">
            @if ($page->section_eyebrow)
                <p class="eyebrow">{{ $page->section_eyebrow }}</p>
            @endif
            @if ($page->section_heading)
                <h2>{{ $page->section_heading }}</h2>
            @endif
            {{ $page->bodyHtml() }}
            @if ($page->bullets)
                <ul class="bullets">
                    @foreach ($page->bullets as $bullet)
                        <li>{{ $bullet }}</li>
                    @endforeach
                </ul>
            @endif
            @if ($page->buttons)
                <p class="buttons">
                    @foreach ($page->buttons as $button)
                        <a class="button button-{{ $button['style'] }}" href="{{ $button['url'] }}">{{ $button['label'] }}</a>
                    @endforeach
                </p>
            @endif
        </div>
    </div>
</section>
@endif
