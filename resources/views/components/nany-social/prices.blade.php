@props(['social', 'heading' => 'h2', 'title' => 'How often do you want to show up?'])
@php
    $app = $social['app_url'];
    $phoneApp = $social['phone_app_url'];
    $planHref = fn (string $key) => $app.'/billing?tier='.$key;
    $teams = $social['teams'];
    $button = 'inline-flex min-h-13 items-center justify-center rounded-xl bg-cyan px-8 text-lg font-semibold text-on-cyan hover:bg-cyan-light';
@endphp
    <section id="prices" class="scroll-mt-4 pb-24">
        <div class="mx-auto max-w-[100rem] px-3 sm:px-4">
            <{{ $heading }} class="text-center font-display text-4xl font-bold">{{ $title }}</{{ $heading }}>
            <div class="mt-8">
                <input type="radio" name="plans" id="tab-edit" class="sr-only" checked>
                <input type="radio" name="plans" id="tab-post" class="sr-only">
                <div class="tabs mx-auto flex w-fit flex-wrap justify-center gap-1.5 rounded-2xl bg-panel p-1.5">
                    <label for="tab-edit" data-testid="tab-edit" class="flex min-h-12 cursor-pointer items-center justify-center rounded-xl px-6 py-2 text-center">Mobile app: edit my videos and post them</label>
                    <label for="tab-post" data-testid="tab-post" class="flex min-h-12 cursor-pointer items-center justify-center rounded-xl px-6 py-2 text-center">Website: just post my content</label>
                </div>
                <p class="plans-edit-note mt-5 text-center text-soft">You record and edit in <a href="{{ $phoneApp }}" class="text-cyan underline">Face Branding</a>, the Nany Social mobile app. Posting is included.</p>
                <p class="plans-post-note mt-5 text-center text-soft">You use the Nany Social website. No app needed.</p>
                <div class="plans-edit mt-8 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    @foreach ($social['video_plans'] as $plan)
                        <x-nany-social.plan :plan="$plan" :href="$planHref($plan['key'])" />
                    @endforeach
                </div>
                <div class="plans-post mx-auto mt-8 max-w-7xl gap-4 md:grid-cols-3">
                    @foreach ($social['posting_plans'] as $plan)
                        <x-nany-social.plan :plan="$plan" :href="$planHref($plan['key'])" />
                    @endforeach
                </div>
            </div>
            <p class="mt-6 text-center text-soft">Cancel any time. Just one video? {{ $social['single_video_price'] }}.</p>

            <div class="mt-10 grid gap-4 lg:grid-cols-2">
                <div data-testid="package-teams" class="flex flex-wrap items-center justify-between gap-6 rounded-2xl border-2 border-edge bg-panel p-8">
                    <div>
                        <h3 class="font-display text-2xl font-bold">{{ $teams['name'] }}</h3>
                        <p class="mt-2 text-soft">{{ $teams['videos'] }} &middot; {{ $teams['price'] }} a month &middot; everything in the video plans</p>
                    </div>
                    <a href="{{ $planHref($teams['key']) }}" class="{{ $button }}">Start</a>
                </div>
                <div data-testid="package-agency" class="flex flex-wrap items-center justify-between gap-6 rounded-2xl border-2 border-edge bg-panel p-8">
                    <div>
                        <h3 class="font-display text-2xl font-bold">Agency</h3>
                        <p class="mt-2 text-soft">Want your content made for you? Tell us what you need.</p>
                    </div>
                    <a href="{{ route('contact') }}" class="{{ $button }}">Contact us</a>
                </div>
            </div>
        </div>
    </section>
