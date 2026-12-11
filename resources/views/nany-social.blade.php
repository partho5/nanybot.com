@php
    $app = $social['app_url'];
    $signUp = $app.'/auth';
    $phoneApp = $social['phone_app_url'];
    $outline = 'inline-flex min-h-13 items-center justify-center rounded-xl border-2 border-cyan px-8 text-lg font-semibold text-snow hover:bg-cyan hover:text-on-cyan';
    $planHref = fn (string $key) => $app.'/billing?tier='.$key;
    $teams = $social['teams'];
    $button = 'inline-flex min-h-13 items-center justify-center rounded-xl bg-cyan px-8 text-lg font-semibold text-on-cyan hover:bg-cyan-light';
    $link = 'text-soft hover:text-cyan';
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
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $seo->title }}</title>
<meta name="description" content="{{ $seo->description }}">
<meta name="robots" content="{{ $seo->robots }}">
<link rel="canonical" href="{{ $seo->canonical }}">
<meta name="color-scheme" content="dark">
<meta name="theme-color" content="#0b1013">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Nany Social">
<meta property="og:title" content="{{ $seo->title }}">
<meta property="og:description" content="{{ $seo->description }}">
<meta property="og:url" content="{{ $seo->canonical }}">
<meta property="og:image" content="{{ url(config('blog.logo')) }}">
<meta name="twitter:card" content="summary">
<link rel="icon" href="/favicon.ico" sizes="48x48">
<link rel="apple-touch-icon" href="/apple-touch-icon.png" sizes="180x180">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
{{ \App\Support\InlineAssets::css('resources/css/nany-social.css') }}
</head>
<body class="bg-night font-sans text-[17px] leading-relaxed text-snow antialiased">
<a href="#main" class="skip">Skip to content</a>

<header class="sticky top-0 z-40 border-b border-edge bg-night/95 backdrop-blur">
    <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-4 gap-y-2 px-5 py-3 sm:py-4">
        <a href="/nany-social/" class="flex items-center gap-2.5 font-display text-xl font-bold"><img src="/logo-64.png" alt="" width="32" height="32" class="block size-8 rounded-lg">Nany Social</a>
        <nav aria-label="Main" class="flex flex-wrap items-center gap-x-4 gap-y-1 text-[15px] sm:gap-x-6 sm:text-[17px]">
            <a href="#prices" class="{{ $link }}">Prices</a>
            <a href="#questions" class="{{ $link }} max-sm:hidden">Questions</a>
            <a href="/docs/nany-social" class="{{ $link }} max-sm:hidden">Docs</a>
            <a href="{{ $signUp }}" class="{{ $link }}">Sign in</a>
            <a href="{{ $signUp }}" class="inline-flex min-h-11 items-center rounded-xl bg-cyan px-5 font-semibold text-on-cyan hover:bg-cyan-light">Start free</a>
        </nav>
    </div>
</header>

<main id="main">
    <section class="mx-auto flex max-w-6xl flex-wrap items-center gap-14 px-5 pt-16 pb-24 sm:pt-24">
        <div class="flex-[1_1_28rem] space-y-8">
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
                    <div class="size-28 rounded-full border-4 border-white bg-[#e9b48f]"></div>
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

    <section id="prices" class="scroll-mt-4 pb-24">
        <div class="mx-auto max-w-[100rem] px-3 sm:px-4">
            <h2 class="text-center font-display text-4xl font-bold">How often do you want to show up?</h2>
            <div class="mt-8">
                <input type="radio" name="plans" id="tab-edit" class="sr-only" checked>
                <input type="radio" name="plans" id="tab-post" class="sr-only">
                <div class="tabs mx-auto flex w-fit flex-wrap justify-center gap-1.5 rounded-2xl bg-panel p-1.5">
                    <label for="tab-edit" data-testid="tab-edit" class="flex min-h-12 cursor-pointer items-center rounded-xl px-6">Edit my videos and post them</label>
                    <label for="tab-post" data-testid="tab-post" class="flex min-h-12 cursor-pointer items-center rounded-xl px-6">I have my own content, just post it</label>
                </div>
                <p class="plans-edit-note mt-5 text-center text-soft">Needs <a href="{{ $phoneApp }}" class="text-cyan underline">our mobile app</a> for recording and editing.</p>
                <p class="plans-post-note mt-5 text-center text-soft">Website only. No app needed.</p>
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
</main>

<footer class="border-t border-edge">
    <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-5 py-8 text-sm text-soft">
        <p>&copy; {{ date('Y') }} Protim Soft. Nany Social is a <a href="{{ route('home') }}" class="underline hover:text-cyan">Nanybot</a> service.</p>
        <nav aria-label="Legal and help" class="flex flex-wrap gap-x-5 gap-y-2">
            <a href="/docs/nany-social" class="{{ $link }}">Docs</a>
            <a href="{{ $phoneApp }}" class="{{ $link }}">Mobile app</a>
            <a href="{{ $app }}/extension/social-connector" class="{{ $link }}">Browser extension</a>
            <a href="{{ $app }}/terms" class="{{ $link }}">Terms</a>
            <a href="{{ $app }}/privacy" class="{{ $link }}">Privacy</a>
            <a href="{{ $app }}/data-deletion" class="{{ $link }}">Data deletion</a>
            <a href="{{ route('contact') }}" class="{{ $link }}">Contact</a>
        </nav>
    </div>
</footer>
</body>
</html>
