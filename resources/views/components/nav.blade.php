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
    {{-- The phone menu's button; the script below shows it, so without script the nav stays open --}}
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" hidden>{{ __('prism::nav.menu') }}</button>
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
    <script>
        (() => {
            const toggle = document.querySelector('.nav-toggle');
            const nav = document.getElementById('site-nav');
            const header = nav.closest('header') || nav.parentElement;
            const subtoggles = [...nav.querySelectorAll('.nav-subtoggle')];
            // The stylesheet decides when the phone menu applies, by showing the Menu button.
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
