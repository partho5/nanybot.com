{{-- One docs page. Also the admin preview ($preview): same markup, preview bar on top. --}}
@php
    $toc = $toc ?? collect();
    $hasToc = $toc->count() >= 3;
    $crumbLink = 'hover:text-zinc-900 dark:hover:text-white';
@endphp
<x-docs.layout :seo="$seo" :product="$product" :sidebar="$sidebar" :current-page="$page" :other-products="$otherProducts"
    :preview="$preview" :preview-label="$previewLabel" :edit-url="$editUrl" :wide="true">
    <div class="xl:grid xl:grid-cols-[minmax(0,1fr)_11rem] xl:gap-10">
        <div class="min-w-0">
            <nav aria-label="Breadcrumb" class="text-sm text-zinc-400">
                <p>
                    <a href="{{ route('docs.index') }}" class="{{ $crumbLink }}">Docs</a>
                    <span class="mx-1.5">/</span>
                    <a href="{{ route('docs.product', $product) }}" class="{{ $crumbLink }}">{{ $product->name }}</a>
                    @if ($category)
                        <span class="mx-1.5">/</span>
                        <span>{{ $category->name }}</span>
                    @endif
                    <span class="mx-1.5">/</span>
                    <span class="text-zinc-600 dark:text-zinc-300" aria-current="page">{{ $page->title }}</span>
                </p>
            </nav>

            <h1 class="mt-3 break-words text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white sm:text-4xl">{{ $page->title }}</h1>
            @if ($page->leadIsSeparate())
                <p class="mt-4 text-lg text-zinc-500 dark:text-zinc-400">{{ $page->lead }}</p>
            @endif

            @if ($hasToc)
                {{-- Below xl the TOC is a collapsible box; from xl the rail on the right takes over. --}}
                <details class="mt-8 rounded-xl border border-zinc-200 dark:border-zinc-800 xl:hidden">
                    <summary class="flex cursor-pointer list-none items-center justify-between px-4 py-3 text-sm font-medium text-zinc-900 dark:text-white [&::-webkit-details-marker]:hidden">
                        On this page
                        <span aria-hidden="true" class="text-zinc-400">&#9662;</span>
                    </summary>
                    <ol data-toc="list" class="space-y-2 border-t border-zinc-200 px-4 py-3 text-[15px] dark:border-zinc-800">
                        @foreach ($toc as $item)
                            <li @class(['pl-4' => $item['level'] === 3])><a href="#{{ $item['id'] }}" class="text-zinc-600 hover:text-brand-dark dark:text-zinc-400 dark:hover:text-brand-light">{{ $item['text'] }}</a></li>
                        @endforeach
                    </ol>
                </details>
            @endif

            <div class="docs-prose mt-10 text-[16px] leading-[1.75] text-zinc-600 dark:text-zinc-400">
                {!! $page->displayBodyHtml() !!}
            </div>

            @if ($page->updated_at)
                <p class="mt-12 text-sm text-zinc-400 sm:mt-16">
                    Last updated <time datetime="{{ $page->updated_at->toAtomString() }}">{{ $page->updated_at->format('M j, Y') }}</time>
                </p>
            @endif

            <nav aria-label="Previous and next pages" class="mt-6 flex justify-between gap-4 border-t border-zinc-100 pt-6 text-sm sm:pt-8 dark:border-zinc-900">
                @if ($prev)
                    <a href="{{ route('docs.page', [$product, $prev]) }}" class="text-zinc-500 hover:text-zinc-900 dark:hover:text-white">&larr; {{ $prev->title }}</a>
                @else
                    <span></span>
                @endif
                @if ($next)
                    <a href="{{ route('docs.page', [$product, $next]) }}" class="text-right text-zinc-500 hover:text-zinc-900 dark:hover:text-white">{{ $next->title }} &rarr;</a>
                @endif
            </nav>
        </div>

        @if ($hasToc)
            <aside class="hidden xl:sticky xl:top-24 xl:block xl:self-start" aria-labelledby="on-this-page">
                <p id="on-this-page" class="text-xs font-semibold uppercase tracking-wider text-zinc-400">On this page</p>
                <ol data-toc="rail" class="mt-3 space-y-2 border-l border-zinc-200 text-[14px] dark:border-zinc-800">
                    @foreach ($toc as $item)
                        <li @class(['pl-4' => $item['level'] === 3])><a href="#{{ $item['id'] }}" class="text-zinc-500 hover:text-zinc-900 dark:hover:text-white">{{ $item['text'] }}</a></li>
                    @endforeach
                </ol>
            </aside>
        @endif
    </div>
</x-docs.layout>
