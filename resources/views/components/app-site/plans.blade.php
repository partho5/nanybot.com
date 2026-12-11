{{-- The plan cards of one app, with no tabs. $plans are its plans (config), $teams its Teams plan, $agency adds the Agency box. --}}
@props(['plans', 'dashboard', 'heading' => 'h2', 'title', 'note' => null, 'singleVideo' => null, 'teams' => null, 'agency' => false])
@php
    $planHref = fn (string $key) => $dashboard.'/billing?tier='.$key;
    $button = 'inline-flex min-h-13 items-center justify-center rounded-xl bg-cyan px-8 text-lg font-semibold text-on-cyan hover:bg-cyan-light';
    $columns = count($plans) === 3 ? 'mx-auto max-w-7xl md:grid-cols-3' : 'md:grid-cols-2 xl:grid-cols-4';
@endphp
    <section id="prices" class="scroll-mt-4 pb-24">
        <div class="mx-auto max-w-[100rem] px-3 sm:px-4">
            <{{ $heading }} class="text-center font-display text-4xl font-bold">{{ $title }}</{{ $heading }}>
            <div class="mt-8 grid gap-4 {{ $columns }}">
                @foreach ($plans as $plan)
                    <x-app-site.plan :plan="$plan" :href="$planHref($plan['key'])" />
                @endforeach
            </div>
            @if ($note)
                <p data-testid="plans-note" class="mt-6 text-center text-lg">{{ $note }}</p>
            @endif
            <p class="mt-3 text-center text-soft">Cancel any time.@if ($singleVideo) Just one video? {{ $singleVideo }}.@endif</p>

            @if ($teams || $agency)
                <div class="mt-10 grid gap-4 lg:grid-cols-2">
                    @if ($teams)
                        <div data-testid="package-teams" class="flex flex-wrap items-center justify-between gap-6 rounded-2xl border-2 border-edge bg-panel p-8">
                            <div>
                                <h3 class="font-display text-2xl font-bold">{{ $teams['name'] }}</h3>
                                <p class="mt-2 text-soft">{{ $teams['videos'] }} &middot; {{ $teams['price'] }} a month &middot; everything in the video plans</p>
                            </div>
                            <a href="{{ $planHref($teams['key']) }}" class="{{ $button }}">Start</a>
                        </div>
                    @endif
                    @if ($agency)
                        <div data-testid="package-agency" class="flex flex-wrap items-center justify-between gap-6 rounded-2xl border-2 border-edge bg-panel p-8">
                            <div>
                                <h3 class="font-display text-2xl font-bold">Agency</h3>
                                <p class="mt-2 text-soft">Want your content made for you? Tell us what you need.</p>
                            </div>
                            <a href="{{ route('contact') }}" class="{{ $button }}">Contact us</a>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </section>
