@php
    $app = $social['app_url'];
    $signUp = $app.'/auth';
    $phoneApp = $face['play_url'];
    $outline = 'inline-flex min-h-13 items-center justify-center rounded-xl border-2 border-cyan px-8 text-lg font-semibold text-snow hover:bg-cyan hover:text-on-cyan';
    $button = 'inline-flex min-h-13 items-center justify-center rounded-xl bg-cyan px-8 text-lg font-semibold text-on-cyan hover:bg-cyan-light';
    $faq = [
        ['I am not good on camera.', 'Practise first. The mobile app shows your lines one step at a time, and you can record again for free.'],
        ['Do I need the mobile app?', 'For AI-edited videos, yes: you record and start the edit in Face Branding, our mobile app. To post your own content you only need the website.'],
        ['Do I need two accounts or two plans?', 'No. The app and the website share one account and one subscription, and video plans include posting.'],
        ['What is one video?', 'Up to 3 minutes of recording. A longer recording counts once for every started 3 minutes, and you see the count before the edit starts.'],
        ['What if I have a quiet month?', 'Videos you do not use carry over for one month.'],
        ['What happens if an edit fails?', 'An edit that fails, or that you cancel, gives its videos back.'],
        ['How do I connect my accounts?', 'You connect each platform with the keys of your own developer app, so your channels stay under your control. Our browser extension guides you through it step by step.'],
        ['Can I leave?', 'Cancel any time. Your plan runs to the end of the paid month, and every video you have stays usable until its own date.'],
    ];
@endphp
<x-app-site.layout :seo="$seo" :page="$social['page']">
    <section class="mx-auto flex max-w-6xl flex-wrap items-center gap-14 px-5 pt-16 pb-24 sm:pt-24">
        <div class="flex-[1_1_28rem] space-y-8">
            <p class="font-semibold text-cyan">Nany Social mobile app: Face Branding</p>
            <h1 class="font-display text-[clamp(2.6rem,6vw,4.4rem)] font-bold leading-[1.04]">Record on your phone. <span class="text-cyan">We edit it and post it, to all the social media.</span></h1>
            <p class="max-w-xl text-xl text-soft">You know what to say. Talk for two minutes and get back an edited, subtitled video, posted where your customers are.</p>
            <div class="flex flex-wrap items-center gap-4">
                <a href="{{ $signUp }}" class="{{ $button }}">Get 3 edited videos free</a>
                <span class="text-soft">Recording is free, always.</span>
            </div>
            <p class="text-soft">YouTube &middot; TikTok &middot; Instagram &middot; Facebook &middot; LinkedIn &middot; X &middot; Threads and more</p>
        </div>
        <div class="flex flex-[1_1_20rem] items-end justify-center gap-5" aria-hidden="true">
            <div class="flex flex-col items-center gap-3">
                <div class="flex h-72 w-[min(10.5rem,36vw)] flex-col justify-end gap-20 rounded-3xl bg-panel p-4">
                    <div class="space-y-2.5"><div class="h-2.5 w-4/5 rounded bg-edge"></div><div class="h-2.5 w-3/5 rounded bg-edge"></div></div>
                    <div class="size-14 rounded-full bg-soft/60"></div>
                </div>
                <span class="text-sm text-soft">What you record</span>
            </div>
            <div class="flex flex-col items-center gap-3">
                <div class="flex h-96 w-[min(13.5rem,46vw)] flex-col items-center justify-between rounded-3xl border-2 border-cyan bg-[#10333d] px-3.5 py-5 shadow-[0_0_60px_-15px] shadow-cyan/60">
                    <div class="-rotate-3 rounded-lg bg-cyan px-3 py-2 text-center font-display text-xl font-bold text-on-cyan">STOP GUESSING</div>
                    <svg viewBox="0 0 180 130" class="w-full" fill="none">
                        <rect x="14" y="14" width="152" height="104" rx="14" fill="#fff"/>
                        <rect x="32" y="78" width="22" height="26" rx="5" fill="#a78bfa"/>
                        <rect x="64" y="64" width="22" height="40" rx="5" fill="#f472b6"/>
                        <rect x="96" y="50" width="22" height="54" rx="5" fill="#fb923c"/>
                        <rect x="128" y="34" width="22" height="70" rx="5" fill="#34d399"/>
                        <path d="M32 62 66 46 96 36 132 22" stroke="#0b1013" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="m121 19 13 2-5 12" stroke="#0b1013" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
                        <circle cx="19" cy="19" r="17" fill="#f43f5e"/>
                        <path d="M19 28c-6-4-9-7-9-11a4.6 4.6 0 0 1 9-1.5 4.6 4.6 0 0 1 9 1.5c0 4-3 7-9 11Z" fill="#fff"/>
                        <circle cx="162" cy="108" r="17" fill="#facc15"/>
                        <path d="m162 97 3.2 6.8 7.3.9-5.4 5 1.4 7.3-6.5-3.6-6.5 3.6 1.4-7.3-5.4-5 7.3-.9Z" fill="#0b1013"/>
                    </svg>
                    <div class="size-20 shrink-0 rounded-full border-4 border-white bg-[#e9b48f]"></div>
                    <p class="text-center text-lg font-semibold">your <span class="rounded bg-cyan px-1.5 text-on-cyan">customers</span> are watching</p>
                </div>
                <span class="text-sm font-semibold text-cyan">What gets posted</span>
            </div>
        </div>
    </section>

    <section id="parts" class="mx-auto max-w-6xl px-5 pb-24">
        <h2 class="font-display text-4xl font-bold leading-tight">Two parts, one account.</h2>
        <p class="mt-5 max-w-2xl text-lg text-soft">One sign-in and one subscription cover both.</p>
        <div class="mt-10 grid gap-5 md:grid-cols-2">
            <div data-testid="part-app" class="flex flex-col items-start rounded-2xl border border-edge bg-panel p-8">
                <p class="text-sm font-semibold text-cyan">On your phone</p>
                <h3 class="mt-3 font-display text-2xl font-bold">Make the video</h3>
                <p class="mt-1 text-soft">Face Branding, the Nany Social mobile app</p>
                <p class="mt-4 mb-7 text-soft">Record with your slides and your face, then AI edit it: subtitles, text, transitions and sound.</p>
                <a href="{{ $phoneApp }}" class="{{ $button }} mt-auto">Install the app</a>
            </div>
            <div data-testid="part-web" class="flex flex-col items-start rounded-2xl border border-edge bg-panel p-8">
                <p class="text-sm font-semibold text-cyan">In any browser</p>
                <h3 class="mt-3 font-display text-2xl font-bold">Publish it</h3>
                <p class="mt-1 text-soft">Nany Social on the web</p>
                <p class="mt-4 mb-7 text-soft">Plan the week, schedule, post to your accounts and see the results. Your own pictures and videos work too.</p>
                <a href="{{ $signUp }}" class="{{ $outline }} mt-auto">Sign in on the web</a>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-5 pb-24">
        <h2 class="max-w-3xl font-display text-4xl font-bold leading-tight">Posting is easy to plan and hard to keep doing.</h2>
        <p class="mt-5 max-w-2xl text-lg text-soft">You record something good. Then comes trimming, subtitles, three sizes, five apps. The video stays on your phone, and another week goes by quiet.</p>
        <ol class="mt-10 grid gap-5 md:grid-cols-3">
            @foreach ([['Talk', 'Record in the mobile app with your slides, a drawing board and your face. A plan tells you what to say this week.'], ['Tap Go', 'Subtitles, text, transitions and sound that follow what you mean, not just the words.'], ['Done', 'Post now or schedule it. Your calendar shows what goes out, and your results come back to one place.']] as [$title, $text])
                <li class="rounded-2xl border border-edge bg-panel p-8">
                    <p class="font-display text-sm font-bold text-cyan">0{{ $loop->iteration }}</p>
                    <h3 class="mt-3 font-display text-2xl font-bold">{{ $title }}</h3>
                    <p class="mt-3 text-soft">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    <section class="mx-auto max-w-6xl px-5 pb-24">
        <h2 class="font-display text-4xl font-bold leading-tight">The same video, two evenings.</h2>
        <div class="mt-10 grid gap-5 md:grid-cols-2">
            <div class="rounded-2xl border border-edge p-8">
                <h3 class="font-display text-xl font-bold text-soft">By yourself</h3>
                <ul class="mt-5 space-y-3 text-soft">
                    @foreach (['Decide what to talk about', 'Cut the pauses and mistakes', 'Type and time the subtitles', 'Export a size for each app', 'Write the post text', 'Upload to each platform, one by one', 'Remember to do it again next week'] as $task)
                        <li class="border-b border-edge pb-3">{{ $task }}</li>
                    @endforeach
                </ul>
            </div>
            <div class="rounded-2xl border-2 border-cyan bg-panel p-8">
                <h3 class="font-display text-xl font-bold text-cyan">With Nany Social</h3>
                <p class="mt-5 font-display text-3xl font-bold leading-snug">Pick this week's idea. Talk. Tap Go.</p>
                <p class="mt-5 text-soft">The editing, subtitles, sizes, post text and publishing are done for you. On the bigger plans, a day you miss is posted for you too.</p>
                <a href="#prices" class="{{ $button }} mt-8">See the plans</a>
            </div>
        </div>
    </section>

    <x-app-site.prices :face="$face" :social="$social" />

    <section id="questions" class="mx-auto flex max-w-6xl flex-wrap gap-10 px-5 pb-24">
        <h2 class="flex-[1_1_16rem] font-display text-4xl font-bold leading-tight">Before you start</h2>
        <div class="flex-[2_1_30rem] space-y-7">
            @foreach ($faq as [$question, $answer])
                <div>
                    <h3 class="font-display text-xl font-bold">{{ $question }}</h3>
                    <p class="mt-1.5 text-soft">{{ $answer }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-5 pb-20">
        <div class="flex flex-col items-center gap-7 rounded-3xl border border-cyan/40 bg-panel px-6 py-16 text-center">
            <h2 class="font-display text-4xl font-bold leading-tight">Your next video could be posted today.</h2>
            <a href="{{ $signUp }}" class="{{ $button }}">Get 3 edited videos free</a>
        </div>
    </section>
</x-app-site.layout>
