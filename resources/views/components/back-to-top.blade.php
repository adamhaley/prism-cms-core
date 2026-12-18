@props(['threshold' => 200, 'position' => 'right'])
{{-- A back-to-top arrow in the accent colour that fades in once the page has scrolled past the
     threshold (in pixels) and scrolls smoothly back up. Place it once, at the end of the layout's
     body; position="left" puts it in the bottom left corner. --}}
<div class="back-to-top-link" data-threshold="{{ $threshold }}" data-position="{{ $position }}">
    <a href="#top" aria-label="{{ __('prism::nav.back_to_top') }}">
        <svg viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path d="M10 3L17.5 11H2.5L10 3Z"/></svg>
    </a>
</div>
{{-- Default styles, with zero specificity so the site's stylesheet wins --}}
<style>
    :where(.back-to-top-link) { cursor: pointer; width: 2.75rem; height: 2.75rem; position: fixed; right: 1rem; bottom: 1rem; display: none; z-index: 30; opacity: 0; transform: translateY(0.35rem); transition: opacity 180ms ease, transform 180ms ease; }
    :where(.back-to-top-link[data-position="left"]) { left: 1rem; right: auto; }
    :where(.back-to-top-link.in) { display: block; }
    :where(.back-to-top-link.visible) { opacity: 1; transform: translateY(0); }
    :where(.back-to-top-link a) { display: grid; place-items: center; width: 100%; height: 100%; }
    :where(.back-to-top-link svg) { width: 85%; height: 85%; }
    :where(.back-to-top-link path) { fill: var(--accent); transition: fill 180ms ease; }
    :where(.back-to-top-link:hover path) { fill: var(--text); }
    @media (prefers-reduced-motion: reduce) { :where(.back-to-top-link, .back-to-top-link path) { transition: none; } }
</style>
<script>
    (() => {
        const root = document.querySelector('.back-to-top-link');
        if (!root) {
            return;
        }

        const threshold = Number(root.dataset.threshold) || 200;
        const link = root.querySelector('a');
        let hideTimer;

        function syncBackToTop() {
            if (window.scrollY > threshold) {
                root.classList.add('in');
                clearTimeout(hideTimer);
                requestAnimationFrame(() => root.classList.add('visible'));
                return;
            }

            root.classList.remove('visible');
            hideTimer = window.setTimeout(() => root.classList.remove('in'), 180);
        }

        link.addEventListener('click', (event) => {
            event.preventDefault();
            const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            window.scrollTo({ top: 0, behavior: reduceMotion ? 'instant' : 'smooth' });
        });

        window.addEventListener('scroll', syncBackToTop, { passive: true });
        syncBackToTop();
    })();
</script>
