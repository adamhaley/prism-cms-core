@props(['page'])
@php
    $navPages = config('prism.models.page')::query()
        ->where('is_published', true)
        ->where('show_in_nav', true)
        ->whereNull('parent_id')
        ->orderBy('sort_order')
        ->with(['children' => fn ($children) => $children->where('is_published', true)->orderBy('sort_order')])
        ->get();
    $isHome = $page->template->isHome();
@endphp
@if ($navPages->isNotEmpty())
    {{-- The phone menu's button, a hamburger whose bars turn into a cross while the menu is open;
         the script below shows it, so without script the nav stays open --}}
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" hidden>
        <span class="visually-hidden">{{ __('prism::nav.menu') }}</span>
        <svg class="nav-toggle-icon nav-toggle-open" viewBox="0 0 459 459" aria-hidden="true" focusable="false"><path d="M0 382.5h459v-51H0v51zM0 255h459v-51H0v51zM0 76.5v51h459v-51H0z"/></svg>
        <svg class="nav-toggle-icon nav-toggle-close" viewBox="0 0 28 28" aria-hidden="true" focusable="false"><path d="M27.123 25.002l-2.12 2.12-11.44-11.438-11.44 11.44L.003 25l11.438-11.44L.003 2.122l2.12-2.12 11.44 11.44L25.002 0l2.12 2.12-11.438 11.44 11.44 11.44z" fill-rule="evenodd"/></svg>
    </button>
    <nav class="site-nav" id="site-nav" aria-label="{{ __('prism::nav.label') }}">
        <ul>
            @foreach ($navPages as $navPage)
                @php
                    $href = $navPage->nav_anchor ? ($isHome ? '' : '/').'#'.ltrim($navPage->nav_anchor, '#') : $navPage->url();
                    $isCurrent = $navPage->is($page);
                @endphp
                @if ($navPage->children->isNotEmpty())
                    <li @class(['has-dropdown', 'is-current-section' => $isCurrent || $page->parent_id === $navPage->id])>
                        <a href="{{ $href }}" @if ($isCurrent) aria-current="page" @endif>{{ $navPage->title }}<svg class="nav-caret" viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path d="M4 7H16L10 15Z" fill="currentColor"/></svg></a>
                        <button class="nav-subtoggle" type="button" aria-expanded="false" aria-controls="nav-sub-{{ $navPage->id }}" hidden>
                            <span class="visually-hidden">{{ __('prism::nav.open_submenu', ['title' => $navPage->title]) }}</span>
                            <svg class="nav-caret" viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path d="M4 7H16L10 15Z" fill="currentColor"/></svg>
                        </button>
                        <ul class="nav-dropdown" id="nav-sub-{{ $navPage->id }}">
                            @foreach ($navPage->children as $child)
                                <li><a href="{{ $child->url() }}" @if ($child->is($page)) aria-current="page" @endif>{{ $child->title }}</a></li>
                            @endforeach
                        </ul>
                    </li>
                @else
                    <li><a href="{{ $href }}" @if ($isCurrent) aria-current="page" @endif>{{ $navPage->title }}</a></li>
                @endif
            @endforeach
        </ul>
    </nav>
    {{-- Default styles for the hamburger, with zero specificity so the site's stylesheet wins --}}
    <style>
        :where(.nav-toggle) { position: relative; width: 2.75rem; height: 2.75rem; padding: 0; border: 0; background: transparent; color: var(--text); cursor: pointer; }
        :where(.nav-toggle:focus-visible) { outline: 2px solid var(--highlight); outline-offset: 2px; }
        :where(.nav-toggle-icon) { position: absolute; top: 50%; left: 50%; width: 1.25rem; height: 1.25rem; margin: -0.625rem 0 0 -0.625rem; fill: currentColor; transition: opacity 200ms ease-in-out, transform 200ms ease-in-out; }
        :where(.nav-toggle-close) { width: 1.05rem; height: 1.05rem; margin: -0.525rem 0 0 -0.525rem; opacity: 0; transform: rotate(-90deg); }
        :where(.nav-open .nav-toggle-open) { opacity: 0; transform: rotate(90deg); }
        :where(.nav-open .nav-toggle-close) { opacity: 1; transform: rotate(0); }
        @media (prefers-reduced-motion: reduce) { :where(.nav-toggle-icon) { transition: none; } }
    </style>
    <script>
        (() => {
            const toggle = document.querySelector('.nav-toggle');
            const nav = document.getElementById('site-nav');
            const header = nav.closest('header') || nav.parentElement;
            const subtoggles = [...nav.querySelectorAll('.nav-subtoggle')];
            // The stylesheet decides when the phone menu applies, by showing the menu button.
            const isPhone = () => getComputedStyle(toggle).display !== 'none';
            const setSub = (button, open) => button.setAttribute('aria-expanded', String(open));
            const closeSubs = (except) => subtoggles.forEach((button) => button !== except && setSub(button, false));
            const setMenu = (open) => {
                toggle.setAttribute('aria-expanded', String(open));
                header.classList.toggle('nav-open', open);
                closeSubs();
            };

            header.classList.add('js-nav');
            toggle.hidden = false;
            subtoggles.forEach((button) => {
                button.hidden = false;
                button.addEventListener('click', () => {
                    const open = button.getAttribute('aria-expanded') !== 'true';
                    closeSubs(button);
                    setSub(button, open);
                });
            });
            toggle.addEventListener('click', () => setMenu(toggle.getAttribute('aria-expanded') !== 'true'));

            // A link to an anchor on the same page doesn't navigate, so close the phone menu.
            nav.addEventListener('click', (event) => event.target.closest('a') && isPhone() && setMenu(false));

            // A dropdown closes when focus or a click leaves it, and on Escape.
            nav.addEventListener('focusout', (event) => {
                const item = event.target.closest('.has-dropdown');
                if (item && !item.contains(event.relatedTarget) && !isPhone()) {
                    setSub(item.querySelector('.nav-subtoggle'), false);
                }
            });
            document.addEventListener('click', (event) => !nav.contains(event.target) && closeSubs());
            document.addEventListener('keydown', (event) => {
                if (event.key !== 'Escape') {
                    return;
                }
                const openSub = subtoggles.find((button) => button.getAttribute('aria-expanded') === 'true');
                if (openSub) {
                    setSub(openSub, false);
                    openSub.focus();
                } else if (header.classList.contains('nav-open')) {
                    setMenu(false);
                    toggle.focus();
                }
            });

            // Crossing between the phone menu and the full nav starts both closed.
            let wasPhone = isPhone();
            addEventListener('resize', () => {
                if (isPhone() !== wasPhone) {
                    wasPhone = isPhone();
                    setMenu(false);
                }
            });
        })();
    </script>
@endif
