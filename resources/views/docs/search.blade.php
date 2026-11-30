<x-docs.layout :seo="$seo" :product="$product" :sidebar="$sidebar" :other-products="$otherProducts">
    <h1 class="text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white sm:text-4xl">Search</h1>

    @if (mb_strlen($q) < 2)
        <p class="mt-4 text-lg text-zinc-500 dark:text-zinc-400">Type at least two characters to search {{ $product->name }} docs.</p>
    @elseif ($results->isEmpty())
        <p class="mt-4 text-lg text-zinc-500 dark:text-zinc-400">No pages in {{ $product->name }} docs match <span class="font-medium text-zinc-900 dark:text-white">&ldquo;{{ $q }}&rdquo;</span>.</p>
        <p class="mt-3 text-[15px] text-zinc-500 dark:text-zinc-400">Try fewer or different words, or browse the sections in the sidebar.</p>
    @else
        <p class="mt-4 text-lg text-zinc-500 dark:text-zinc-400">
            {{ $results->count() }} {{ Str::plural('result', $results->count()) }} for <span class="font-medium text-zinc-900 dark:text-white">&ldquo;{{ $q }}&rdquo;</span> in {{ $product->name }}.
        </p>

        <ul class="mt-10 space-y-8">
            @foreach ($results as $item)
                <li>
                    <a href="{{ route('docs.page', [$product, $item]) }}" class="text-xl font-semibold text-zinc-950 hover:text-brand-dark dark:text-white dark:hover:text-brand-light">{{ $item->title }}</a>
                    @if ($item->category)
                        <p class="mt-1 text-sm text-zinc-400">{{ $item->category->name }}</p>
                    @endif
                    @if ($item->snippet_html)
                        <p class="mt-2 text-[15px] leading-relaxed text-zinc-500 dark:text-zinc-400">{!! $item->snippet_html !!}</p>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</x-docs.layout>
