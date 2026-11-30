<x-docs.layout :seo="$seo" :product="$product" :sidebar="$sidebar" :other-products="$otherProducts">
    <h1 class="text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white sm:text-4xl">{{ $product->name }} docs</h1>
    @if ($product->intro)
        <p class="mt-4 text-lg text-zinc-500 dark:text-zinc-400">{{ $product->intro }}</p>
    @endif

    <form method="get" action="{{ route('docs.search', $product) }}" role="search" class="mt-8">
        <label for="home-search" class="sr-only">Search {{ $product->name }} docs</label>
        <div class="relative">
            <svg class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-zinc-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input id="home-search" type="search" name="q" minlength="2" autocomplete="off" placeholder="Search {{ $product->name }} docs..."
                class="w-full rounded-xl border border-zinc-200 bg-zinc-50 py-3.5 pl-12 pr-28 text-base placeholder-zinc-400 focus:border-brand focus:bg-white focus:outline-none dark:border-zinc-800 dark:bg-zinc-900" />
            <button type="submit" class="absolute right-2 top-1/2 -translate-y-1/2 rounded-lg bg-brand px-4 py-2 text-sm font-medium text-white hover:bg-brand-dark">Search</button>
        </div>
    </form>

    @if ($startHere->isNotEmpty())
        <section class="mt-14" aria-labelledby="start-here">
            <h2 id="start-here" class="text-xl font-semibold tracking-tight text-zinc-950 dark:text-white">Start here</h2>
            <ul class="mt-5 grid gap-4 sm:grid-cols-2">
                @foreach ($startHere as $item)
                    <li>
                        <a href="{{ route('docs.page', [$product, $item]) }}" class="block h-full rounded-xl border border-zinc-200 p-5 transition hover:border-brand dark:border-zinc-800">
                            <p class="text-xs text-zinc-400">{{ $item->category?->name }}</p>
                            <p class="mt-1 font-semibold text-zinc-950 dark:text-white">{{ $item->title }}</p>
                            @if ($item->lead)
                                <p class="mt-1.5 text-sm leading-relaxed text-zinc-500 dark:text-zinc-400">{{ $item->lead }}</p>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @forelse ($sidebar as $category)
        <section class="mt-14" aria-labelledby="category-{{ $category->id }}">
            <h2 id="category-{{ $category->id }}" class="text-xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ $category->name }}</h2>
            @if ($category->description)
                <p class="mt-2 text-[15px] text-zinc-500 dark:text-zinc-400">{{ $category->description }}</p>
            @endif

            <ul class="mt-4 divide-y divide-zinc-100 rounded-xl border border-zinc-200 dark:divide-zinc-900 dark:border-zinc-800">
                @foreach ($category->pages->take(5) as $item)
                    <li>
                        <a href="{{ route('docs.page', [$product, $item]) }}" class="block px-5 py-3 font-medium text-zinc-900 hover:bg-zinc-50 hover:text-brand-dark dark:text-zinc-100 dark:hover:bg-zinc-900 dark:hover:text-brand-light">{{ $item->title }}</a>
                    </li>
                @endforeach
            </ul>

            @if ($category->pages->count() > 5)
                <details class="group mt-3">
                    <summary class="cursor-pointer list-none text-sm font-medium text-brand-dark marker:hidden dark:text-brand-light [&::-webkit-details-marker]:hidden">View all {{ $category->pages->count() }}</summary>
                    <ul class="mt-3 divide-y divide-zinc-100 rounded-xl border border-zinc-200 dark:divide-zinc-900 dark:border-zinc-800">
                        @foreach ($category->pages->slice(5) as $item)
                            <li>
                                <a href="{{ route('docs.page', [$product, $item]) }}" class="block px-5 py-3 font-medium text-zinc-900 hover:bg-zinc-50 hover:text-brand-dark dark:text-zinc-100 dark:hover:bg-zinc-900 dark:hover:text-brand-light">{{ $item->title }}</a>
                            </li>
                        @endforeach
                    </ul>
                </details>
            @endif
        </section>
    @empty
        <p class="mt-14 text-zinc-500 dark:text-zinc-400">No pages are published yet.</p>
    @endforelse

    @if ($recent->isNotEmpty())
        <section class="mt-14" aria-labelledby="recently-updated">
            <h2 id="recently-updated" class="text-xl font-semibold tracking-tight text-zinc-950 dark:text-white">Recently updated</h2>
            <ul class="mt-5 space-y-4">
                @foreach ($recent as $item)
                    <li class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                        <a href="{{ route('docs.page', [$product, $item]) }}" class="font-medium text-zinc-900 hover:text-brand-dark dark:text-white dark:hover:text-brand-light">{{ $item->title }}</a>
                        <span class="text-sm text-zinc-400">
                            <time datetime="{{ $item->updated_at->toAtomString() }}">{{ $item->updated_at->format('M j, Y') }}</time>
                            @if ($item->category)
                                <span class="mx-1.5">/</span>{{ $item->category->name }}
                            @endif
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <div class="mt-16 border-t border-zinc-100 pt-8 dark:border-zinc-900">
        <p class="font-semibold text-zinc-950 dark:text-white">Still need help?</p>
        <p class="mt-1 text-[15px] text-zinc-500 dark:text-zinc-400">
            Can't find what you're looking for? <a href="{{ route('contact') }}" class="text-brand-dark underline underline-offset-4 decoration-brand/40 hover:decoration-brand dark:text-brand-light">Contact us</a>.
        </p>
    </div>
</x-docs.layout>
