@php($children = $page->children->where('is_published', true))
@if ($children->isNotEmpty())
    <section class="cards">
        <div class="container card-grid">
            @foreach ($children as $child)
                <a class="card" href="{{ $child->url() }}">
                    @if ($cardImage = $child->card_image ?: $child->hero_image)
                        <img src="{{ Storage::disk('public')->url($cardImage) }}" alt="">
                    @endif
                    <h3>{{ $child->title }}</h3>
                    @if ($child->card_excerpt)
                        <p>{{ $child->card_excerpt }}</p>
                    @endif
                </a>
            @endforeach
        </div>
    </section>
@endif
