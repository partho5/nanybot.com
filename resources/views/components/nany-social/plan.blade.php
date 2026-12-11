@props(['plan', 'href'])
@php($best = $plan['recommended'] ?? false)
<article data-testid="plan-{{ $plan['key'] ?? 'free' }}" class="flex flex-col rounded-2xl border-2 bg-panel p-7 xl:p-8 {{ $best ? 'border-cyan shadow-[0_0_40px_-12px] shadow-cyan/50' : 'border-edge' }}">
    <p class="min-h-6 text-center text-sm font-semibold text-cyan">{{ $best ? 'Recommended' : '' }}</p>
    <h3 class="mt-2 rounded-full bg-snow px-4 py-3.5 text-center font-display text-xl font-bold text-night">{{ $plan['name'] }}</h3>
    <div class="pt-6 text-center">
        <p class="flex min-h-20 items-center justify-center font-display font-bold leading-none text-cyan text-7xl">{{ $plan['big'] }}</p>
        <p class="text-lg font-semibold">{{ $plan['unit'] }}</p>
        <p class="min-h-6 text-soft">{{ $plan['sub'] ?? '' }}</p>
    </div>
    <p class="border-b border-edge pt-3 pb-6 text-center text-xl">{{ $plan['price'] }} <span class="text-soft">a month</span></p>
    <ul class="space-y-3.5 py-6">
        @foreach ($plan['lines'] as $line)
            <li class="flex gap-3 leading-snug">
                <svg class="mt-0.5 size-[18px] shrink-0" viewBox="0 0 18 18" aria-hidden="true"><circle cx="9" cy="9" r="9" fill="#22d3ee"/><path d="M5 9.3l2.7 2.7L13 6.6" stroke="#031417" stroke-width="2" fill="none"/></svg>
                <span>{{ $line }}</span>
            </li>
        @endforeach
    </ul>
    <a href="{{ $href }}" class="mt-auto flex min-h-13 items-center justify-center rounded-xl border border-cyan bg-cyan text-lg font-semibold text-on-cyan hover:bg-cyan-light">{{ $plan['key'] ? 'Start' : 'Start free' }}</a>
</article>
