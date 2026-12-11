{{--
    Docs shell: SEO head, dark sidebar, sticky header (search + theme toggle), mobile menu and the
    small script for the menu, theme, group toggles and live sidebar filter. Standalone: no site header.
    $wide widens the column at xl for the page view's "On this page" rail.
--}}
@props([
    'seo',
    'product' => null,
    'sidebar' => null,
    'currentPage' => null,
    'otherProducts' => null,
    'preview' => false,
    'previewLabel' => 'Preview',
    'editUrl' => null,
    'wide' => false,
])
@php
    use App\Support\InlineAssets;

    $sidebar = $sidebar ?? collect();
    $otherProducts = $otherProducts ?? collect();
    $ogImage = $seo->image ?: url(config('blog.logo'));
    $ogImageAlt = $seo->imageAlt ?: config('blog.name');
    $column = $wide ? 'max-w-3xl xl:max-w-5xl' : 'max-w-3xl';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>{{ $seo->fullTitle() }}</title>
    <meta name="description" content="{{ $seo->description }}">
    <meta name="robots" content="{{ $seo->robots }}">
    @if ($seo->canonical)
        <link rel="canonical" href="{{ $seo->canonical }}">
    @endif

    <meta property="og:site_name" content="{{ config('blog.name') }}">
    <meta property="og:locale" content="{{ config('blog.locale') }}">
    <meta property="og:type" content="{{ $seo->type }}">
    <meta property="og:title" content="{{ $seo->title }}">
    <meta property="og:description" content="{{ $seo->description }}">
    <meta property="og:url" content="{{ $seo->canonical }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:alt" content="{{ $ogImageAlt }}">
    <meta name="twitter:card" content="{{ $seo->image ? 'summary_large_image' : 'summary' }}">
    <meta name="twitter:title" content="{{ $seo->title }}">
    <meta name="twitter:description" content="{{ $seo->description }}">
    <meta name="twitter:image" content="{{ $ogImage }}">
    <meta name="twitter:image:alt" content="{{ $ogImageAlt }}">

    <link rel="icon" href="/favicon.ico" sizes="48x48">
    <link rel="icon" href="/favicon-32x32.png" type="image/png" sizes="32x32">
    <link rel="icon" href="/favicon-16x16.png" type="image/png" sizes="16x16">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png" sizes="180x180">
    @foreach ($seo->links as $link)
        <link rel="{{ $link['rel'] }}" href="{{ $link['href'] }}"@isset($link['type']) type="{{ $link['type'] }}"@endisset @isset($link['title']) title="{{ $link['title'] }}"@endisset>
    @endforeach

    <script>
        try { if (localStorage.getItem('theme') === 'dark') document.documentElement.classList.add('dark'); } catch (e) {}
    </script>

    <script type="application/ld+json">{!! $seo->jsonLd() !!}</script>

    {{ InlineAssets::css('resources/css/docs.css') }}
</head>

<body class="bg-white text-zinc-800 font-sans antialiased dark:bg-zinc-950 dark:text-zinc-300">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:bg-white focus:px-3 focus:py-2 focus:text-zinc-900">Skip to content</a>

    <x-docs.sidebar :product="$product" :sidebar="$sidebar" :current-page="$currentPage" :other-products="$otherProducts" />
    <div id="overlay" class="fixed inset-0 z-30 bg-black/40 hidden lg:hidden"></div>

    <div class="lg:pl-64">
        @if ($preview)
            <div role="region" aria-label="Preview" class="border-b border-zinc-800 bg-zinc-950 text-zinc-100">
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 px-4 py-2.5 sm:px-6">
                    <span class="inline-flex items-center gap-2 border border-brand px-2 py-1 font-mono text-[11px] font-medium uppercase leading-none tracking-[0.08em]"><span class="size-1.5 bg-brand" aria-hidden="true"></span>{{ $previewLabel }}</span>
                    <span class="text-sm text-zinc-300">Only you can see this.</span>
                    @if ($editUrl)
                        <a href="{{ $editUrl }}" class="ml-auto text-sm font-semibold underline decoration-brand decoration-2 underline-offset-4 hover:decoration-white">&larr; Back to editor</a>
                    @else
                        <button type="button" class="js-close-preview ml-auto text-sm font-semibold underline decoration-brand decoration-2 underline-offset-4 hover:decoration-white" hidden>Close preview</button>
                    @endif
                </div>
            </div>
        @endif

        <header class="sticky top-0 z-20 border-b border-zinc-100 bg-white/80 backdrop-blur dark:border-zinc-900 dark:bg-zinc-950/80">
            <div class="{{ $column }} mx-auto flex h-14 items-center gap-3 px-4 sm:h-16 sm:px-6">
                <button id="menuBtn" type="button" class="-ml-2 p-2 lg:hidden" aria-label="Menu" aria-controls="sidebar">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                </button>

                @if ($product)
                    <form method="get" action="{{ route('docs.search', $product) }}" role="search" class="relative max-w-sm flex-1">
                        <label for="search" class="sr-only">Search {{ $product->name }} documentation</label>
                        <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-zinc-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                        <input id="search" type="search" name="q" minlength="2" autocomplete="off" placeholder="Search documentation..."
                            value="{{ request()->routeIs('docs.search') ? request('q') : '' }}"
                            class="w-full rounded-lg border border-zinc-200 bg-zinc-50 py-2 pl-9 pr-3 text-sm placeholder-zinc-400 focus:border-brand focus:bg-white focus:outline-none dark:border-zinc-800 dark:bg-zinc-900" />
                    </form>
                @endif

                <button id="themeBtn" type="button" class="ml-auto rounded-lg p-2 text-zinc-500 hover:text-zinc-900 dark:hover:text-white" aria-label="Toggle theme">
                    <svg class="h-5 w-5 dark:hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                    <svg class="hidden h-5 w-5 dark:block" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8Z"/></svg>
                </button>
            </div>
        </header>

        <main id="main" tabindex="-1" class="{{ $column }} mx-auto px-4 py-8 sm:px-6 sm:py-14 focus:outline-none">
            {{ $slot }}
        </main>
    </div>

    {{-- Image zoom: one dialog for every content image (see the script below). --}}
    <dialog id="lightbox" class="lightbox" aria-label="Enlarged image">
        <button type="button" class="lightbox-close" aria-label="Close image">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
        </button>
        <img alt="" decoding="async">
    </dialog>

    <button id="toTop" type="button" class="to-top" aria-label="Back to top" hidden>
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.25" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 15 6-6 6 6"/></svg>
    </button>

    <script>
        (() => {
            const root = document.documentElement;
            const $ = (selector) => document.querySelector(selector);
            const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
            const sidebar = $('#sidebar');
            const overlay = $('#overlay');
            const search = $('#search');

            // Storage is optional: private windows and blocked site data make it throw.
            const store = {
                get: (key) => { try { return sessionStorage.getItem(key); } catch (e) { return null; } },
                set: (key, value) => { try { sessionStorage.setItem(key, value); } catch (e) {} },
            };

            // ─── Mobile menu, theme, Ctrl/⌘ K ───
            const toggleMenu = (open) => {
                sidebar?.classList.toggle('-translate-x-full', !open);
                overlay?.classList.toggle('hidden', !open);
            };
            $('#menuBtn')?.addEventListener('click', () => toggleMenu(true));
            overlay?.addEventListener('click', () => toggleMenu(false));

            $('#themeBtn')?.addEventListener('click', () => {
                const dark = root.classList.toggle('dark');
                try { localStorage.setItem('theme', dark ? 'dark' : 'light'); } catch (e) {}
            });

            // Ctrl/⌘ K focuses the search field (the hub has none)
            const focusSearch = () => {
                if (!search) return;
                toggleMenu(false);
                search.focus();
            };
            $('#searchBtn')?.addEventListener('click', focusSearch);
            document.addEventListener('keydown', (e) => {
                if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k' && search) {
                    e.preventDefault();
                    focusSearch();
                }
            });

            // ─── Sidebar groups: animated open and close ───
            // data-open is the user's own state (server-rendered: the group with the current page is open).
            // The visual state is aria-expanded on the button: CSS animates the panel from it, and `inert` keeps
            // a closed list out of the tab order and the accessibility tree. The live filter changes only the visual state.
            const groups = [...document.querySelectorAll('[data-group]')];
            const setOpen = (g, open) => {
                const list = g.querySelector('.group-list');
                const btn = g.querySelector('.group-btn');
                // An inert list drops focus to <body>: move it to the toggle first.
                if (!open && list.contains(document.activeElement)) btn.focus({ preventScroll: true });
                btn.setAttribute('aria-expanded', String(open));
                list.inert = !open;
                g.querySelector('.chev').classList.toggle('rotate-180', open);
            };
            groups.forEach((g) => {
                setOpen(g, g.dataset.open === 'true');
                g.querySelector('.group-btn').addEventListener('click', () => {
                    g.dataset.open = g.dataset.open === 'true' ? 'false' : 'true';
                    setOpen(g, g.dataset.open === 'true');
                });
            });

            // ─── Live filter of the sidebar ───
            // While typing, matching groups open; when cleared, the user's own state returns.
            search?.addEventListener('input', () => {
                const q = search.value.trim().toLowerCase();
                const has = (el) => el.textContent.toLowerCase().includes(q);

                document.querySelectorAll('.nav > ul > li').forEach((li) => { li.hidden = !!q && !has(li); });

                groups.forEach((g) => {
                    const titleHit = has(g.querySelector('.group-btn'));
                    let any = false;
                    g.querySelectorAll('.group-list li').forEach((li) => {
                        const hit = !q || titleHit || has(li);
                        li.hidden = !hit;
                        any ||= hit;
                    });
                    g.hidden = !any;
                    setOpen(g, q ? any : g.dataset.open === 'true');
                });
            });

            // ─── Sidebar scroll: remember the nav's scrollTop; keep the current page's link in view ───
            const nav = $('.nav');
            const NAV_KEY = 'docs:nav';
            if (nav) {
                const savedNav = Number(store.get(NAV_KEY));
                if (savedNav > 0) nav.scrollTop = savedNav;

                // Only the nav scrolls here. scrollIntoView could move the page as well.
                const link = nav.querySelector('a[aria-current="page"]');
                if (link) {
                    const navBox = nav.getBoundingClientRect();
                    const box = link.getBoundingClientRect();
                    if (box.top < navBox.top || box.bottom > navBox.bottom) {
                        nav.scrollTop += box.top - navBox.top - (navBox.height - box.height) / 2;
                    }
                }
            }
            const saveNav = () => { if (nav) store.set(NAV_KEY, String(nav.scrollTop)); };

            // ─── Reading position: scrollY per path ───
            // Restored only on a plain navigation: not back/forward (the browser does that), not reload, not a #hash.
            const posKey = 'docs:pos:' + location.pathname;
            const navType = performance.getEntriesByType('navigation')[0]?.type;
            const savedY = Number(store.get(posKey));
            let ready = false; // nothing is saved before the restore, or the stored value would be overwritten with 0
            let lastSave = 0;
            const savePosition = (force = false) => {
                if (!ready) return;
                const now = Date.now();
                if (!force && now - lastSave < 300) return;
                lastSave = now;
                store.set(posKey, String(Math.round(window.scrollY)));
            };

            // ─── Scroll: back to top, "On this page" scroll spy, reading position (one rAF-throttled handler) ───
            const toTop = $('#toTop');
            const tocLinks = [...document.querySelectorAll('[data-toc] a[href^="#"]')];
            const tocTargets = [...new Set(tocLinks.map((a) => a.getAttribute('href').slice(1)))]
                .map((id) => document.getElementById(id))
                .filter(Boolean);
            const SPY_OFFSET = 96; // sticky header (64px) plus some air
            let activeId = null;

            // The last heading whose top has passed the header line is current; at the very bottom, the last one is.
            const spy = () => {
                if (!tocTargets.length) return;
                let current = null;
                const atBottom = window.scrollY > 0 && window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 4;
                if (atBottom) {
                    current = tocTargets.at(-1);
                } else {
                    for (const el of tocTargets) {
                        if (el.getBoundingClientRect().top > SPY_OFFSET) break;
                        current = el;
                    }
                }
                const id = current?.id ?? null;
                if (id === activeId) return;
                activeId = id;
                tocLinks.forEach((a) => {
                    if (id !== null && a.getAttribute('href') === '#' + id) a.setAttribute('aria-current', 'true');
                    else a.removeAttribute('aria-current');
                });
            };

            const backToTop = () => {
                if (toTop) toTop.hidden = window.scrollY < window.innerHeight * 1.5;
            };
            toTop?.addEventListener('click', () => {
                window.scrollTo({ top: 0, behavior: reduceMotion.matches ? 'instant' : 'smooth' });
                // The button hides near the top, and hiding a focused element drops focus to <body>. Move it to <main> first.
                $('#main')?.focus({ preventScroll: true });
            });

            let frame = 0;
            const update = () => {
                frame = 0;
                backToTop();
                spy();
                savePosition();
            };
            const onScroll = () => {
                if (!frame) frame = requestAnimationFrame(update);
            };
            window.addEventListener('scroll', onScroll, { passive: true });
            window.addEventListener('resize', onScroll, { passive: true });
            window.addEventListener('pagehide', () => { savePosition(true); saveNav(); });

            // Restore after the first layout. scroll-behavior is smooth in CSS, so 'instant' is explicit here.
            requestAnimationFrame(() => {
                if (!location.hash && navType === 'navigate' && savedY > 0) {
                    window.scrollTo({ top: savedY, behavior: 'instant' });
                }
                ready = true;
                update();
            });

            // ─── Image zoom: one <dialog> for content images that are not inside a link ───
            const lightbox = $('#lightbox');
            const lightboxImg = lightbox?.querySelector('img');
            const canZoom = !!lightbox && typeof lightbox.showModal === 'function';
            let zoomReturn = null;

            // Widest candidate of srcset ("url 1600w"). URLs contain commas, so the width token is what gets matched.
            const largestSrc = (img) => {
                let best = '';
                let bestWidth = 0;
                for (const [, url, width] of (img.getAttribute('srcset') || '').matchAll(/(\S+)\s+(\d+)w/g)) {
                    if (Number(width) > bestWidth) {
                        bestWidth = Number(width);
                        best = url.replace(/^,+/, '');
                    }
                }
                return best || img.currentSrc || img.src;
            };

            const openZoom = (img) => {
                if (!canZoom || lightbox.open) return;
                zoomReturn = img;
                lightboxImg.src = largestSrc(img);
                lightboxImg.alt = img.alt;
                root.classList.add('no-scroll');
                lightbox.showModal();
            };
            lightbox?.addEventListener('close', () => {
                root.classList.remove('no-scroll');
                zoomReturn?.focus({ preventScroll: true });
                zoomReturn = null;
            });
            // Esc closes natively. A click on the backdrop (the dialog itself) or the button closes too.
            lightbox?.addEventListener('click', (e) => { if (e.target === lightbox) lightbox.close(); });
            lightbox?.querySelector('.lightbox-close')?.addEventListener('click', () => lightbox.close());

            if (canZoom) {
                document.querySelectorAll('.docs-prose img').forEach((img) => {
                    if (img.closest('a')) return;
                    img.classList.add('zoomable');
                    img.tabIndex = 0;
                    img.setAttribute('role', 'button');
                    img.setAttribute('aria-label', img.alt ? `Enlarge image: ${img.alt}` : 'Enlarge image');
                });
            }
            document.addEventListener('click', (e) => {
                const img = e.target instanceof Element ? e.target.closest('.docs-prose img') : null;
                if (img?.classList.contains('zoomable')) openZoom(img);
            });
            document.addEventListener('keydown', (e) => {
                if ((e.key === 'Enter' || e.key === ' ') && e.target.classList?.contains('zoomable')) {
                    e.preventDefault();
                    openZoom(e.target);
                }
            });

            // ─── Preview without an editor link: the close button only makes sense in a tab we opened ───
            document.querySelectorAll('.js-close-preview').forEach((b) => {
                b.hidden = false;
                b.addEventListener('click', () => window.close());
            });

            // Transitions switch on after first paint, so the server-open group never slides on load.
            requestAnimationFrame(() => requestAnimationFrame(() => root.classList.add('motion-ready')));
        })();
    </script>
    @unless ($preview)
        <x-visit-beacon />
    @endunless
</body>
</html>
