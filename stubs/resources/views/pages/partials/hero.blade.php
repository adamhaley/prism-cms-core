<section @class(['hero', 'has-image' => $page->hero_image])>
    <div class="container hero-inner">
        <div class="hero-text">
            <h1>{{ $page->hero_heading ?: $page->title }}</h1>
            @if ($page->hero_subheading)
                <p class="lead">{{ $page->hero_subheading }}</p>
            @endif
        </div>
        @if ($page->hero_image)
            <img class="hero-image" src="{{ Storage::disk('public')->url($page->hero_image) }}" alt="">
        @endif
    </div>
</section>
