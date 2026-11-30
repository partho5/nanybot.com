{{-- Docs sidebar: logo, product name + switcher, Home/Search, then one collapsible group per category. --}}
@props(['product' => null, 'sidebar' => null, 'currentPage' => null, 'otherProducts' => null])
@php
    $sidebar = $sidebar ?? collect();
    $otherProducts = $otherProducts ?? collect();
    $navLink = 'block pl-11 pr-6 py-1.5 hover:text-white';
    $homeActive = $product && request()->routeIs('docs.product');
@endphp
<aside id="sidebar" class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-[#0a0a0b] text-zinc-400 transition-transform lg:translate-x-0">
    <a href="{{ route('docs.index') }}" class="flex h-20 shrink-0 items-center gap-2.5 px-8 text-white">
        <img src="/logo-64.png" alt="" width="28" height="28" class="block size-7">
        <span class="text-lg font-extrabold tracking-tight">nanybot</span>
    </a>

    @if ($product)
        <div class="shrink-0 px-8 pb-5">
            <a href="{{ route('docs.product', $product) }}" class="block text-[15px] font-semibold text-white hover:text-brand-light">{{ $product->name }}</a>
            <details class="mt-1.5 text-xs">
                <summary class="flex cursor-pointer list-none items-center gap-1 text-zinc-500 hover:text-white [&::-webkit-details-marker]:hidden">Switch product <span aria-hidden="true">&#9662;</span></summary>
                <ul class="mt-2 space-y-1.5 border-l border-zinc-800 pl-3 text-[13px]">
                    @foreach ($otherProducts as $other)
                        <li><a href="{{ route('docs.product', $other) }}" class="hover:text-white">{{ $other->name }}</a></li>
                    @endforeach
                    <li><a href="{{ route('docs.index') }}" class="hover:text-white">All docs</a></li>
                </ul>
            </details>
        </div>
    @endif

    <nav class="nav flex-1 overflow-y-auto pb-6 text-[14px]" aria-label="Documentation">
        @if ($product)
            <ul class="space-y-0.5">
                <li>
                    <a href="{{ route('docs.product', $product) }}" class="block py-1.5 pl-8 pr-6 hover:text-white{{ $homeActive ? ' active' : '' }}"@if ($homeActive) aria-current="page" @endif>Home</a>
                </li>
                <li>
                    <button id="searchBtn" type="button" class="flex w-full items-center justify-between py-1.5 pl-8 pr-6 hover:text-white">
                        Search <kbd class="rounded border border-zinc-800 px-1.5 text-[11px] text-zinc-500">Ctrl K</kbd>
                    </button>
                </li>
            </ul>

            <div class="mx-8 my-5 border-t border-zinc-800/80"></div>

            @foreach ($sidebar as $category)
                @php $open = $currentPage && $category->pages->contains('id', $currentPage->id); @endphp
                <div data-group data-open="{{ $open ? 'true' : 'false' }}" class="mb-1">
                    <button type="button" class="group-btn flex w-full items-center justify-between py-2 pl-8 pr-6 font-medium text-zinc-200" aria-expanded="{{ $open ? 'true' : 'false' }}" aria-controls="docs-group-{{ $category->id }}">
                        {{ $category->name }}
                        <svg class="chev h-4 w-4 text-zinc-500 transition-transform duration-200{{ $open ? ' rotate-180' : '' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    {{-- Animated panel: its height is driven by the button's aria-expanded (see docs.css). --}}
                    <div class="group-panel">
                        <div class="group-inner">
                            <ul id="docs-group-{{ $category->id }}" class="group-list space-y-0.5 pb-2"@unless ($open) inert @endunless>
                                @foreach ($category->pages as $item)
                                    @php $active = $currentPage && $currentPage->id === $item->id; @endphp
                                    <li>
                                        <a href="{{ route('docs.page', [$product, $item]) }}" class="{{ $navLink }}{{ $active ? ' active' : '' }}"@if ($active) aria-current="page" @endif>{{ $item->title }}</a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            @endforeach
        @else
            <ul class="space-y-0.5">
                @foreach ($otherProducts as $other)
                    <li><a href="{{ route('docs.product', $other) }}" class="{{ $navLink }}">{{ $other->name }}</a></li>
                @endforeach
            </ul>
        @endif
    </nav>

    @if ($product?->version)
        <div class="flex shrink-0 items-center gap-2 px-8 py-5 text-xs text-zinc-500">
            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span> Version {{ $product->version }}
        </div>
    @endif
</aside>
