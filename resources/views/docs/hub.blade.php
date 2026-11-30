<x-docs.layout :seo="$seo" :other-products="$otherProducts">
    <h1 class="text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white sm:text-4xl">Docs</h1>
    <p class="mt-4 text-lg text-zinc-500 dark:text-zinc-400">Guides and reference for each nanybot product.</p>

    @if ($products->isEmpty())
        <div class="mt-12 rounded-xl border border-dashed border-zinc-300 p-8 text-center dark:border-zinc-700">
            <p class="font-medium text-zinc-900 dark:text-white">No documentation yet</p>
            <p class="mt-2 text-sm text-zinc-500 dark:text-zinc-400">Documentation for nanybot products will appear here.</p>
        </div>
    @else
        <ul class="mt-10 grid gap-4 sm:grid-cols-2">
            @foreach ($products as $item)
                <li>
                    <a href="{{ route('docs.product', $item) }}" class="group block h-full rounded-xl border border-zinc-200 p-6 transition hover:border-brand dark:border-zinc-800">
                        <h2 class="text-xl font-semibold text-zinc-950 group-hover:text-brand-dark dark:text-white dark:group-hover:text-brand-light">{{ $item->name }}</h2>
                        @if ($item->description)
                            <p class="mt-2 text-[15px] leading-relaxed text-zinc-500 dark:text-zinc-400">{{ $item->description }}</p>
                        @endif
                        <p class="mt-5 text-sm font-medium text-brand-dark dark:text-brand-light">Read the docs &rarr;</p>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</x-docs.layout>
