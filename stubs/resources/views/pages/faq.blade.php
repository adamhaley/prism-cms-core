{{-- Write each question as a "## Question" heading with its answer below it in the page body. --}}
<x-layouts.site :page="$page">
    @include('pages.partials.hero')
    <div class="faq">
        @include('pages.partials.content')
    </div>
</x-layouts.site>
