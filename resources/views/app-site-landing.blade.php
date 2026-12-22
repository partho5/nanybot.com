{{-- One landing page for both apps. $copy is the app's `copy` block, $page its `page` block (config/face_branding.php, config/nany_social.php); $prices is the plans' data (see FaceBrandingController and NanySocialController). --}}
@php
    $opening = $copy['opening'];
    $button = 'inline-flex min-h-13 items-center justify-center rounded-xl bg-cyan px-8 text-lg font-semibold text-on-cyan hover:bg-cyan-light';
    $outline = 'inline-flex min-h-13 items-center justify-center rounded-xl border-2 border-cyan px-8 text-lg font-semibold text-snow hover:bg-cyan hover:text-on-cyan';
@endphp
<x-app-site.layout :seo="$seo" :page="$page">
    <section class="mx-auto flex max-w-6xl flex-wrap items-center gap-14 px-5 pt-16 pb-24 sm:pt-24">
        <div class="flex-[1_1_28rem] space-y-8">
            <p class="font-semibold text-cyan">{{ $opening['eyebrow'] }}</p>
            <h1 class="font-display text-[clamp(2.6rem,6vw,4.4rem)] font-bold leading-[1.04]">{{ $opening['headline'] }} <span class="text-cyan">{{ $opening['accent'] }}</span></h1>
            @isset($opening['text'])
                <p class="max-w-xl text-xl text-soft">{{ $opening['text'] }}</p>
            @endisset
            @isset($opening['lead'])
                <p class="max-w-xl text-xl"><strong class="font-semibold">{{ $opening['lead']['bold'] }}</strong>{{ $opening['lead']['rest'] }}</p>
            @endisset
            <div class="flex flex-wrap items-center gap-4">
                <a href="{{ $opening['buttons']['primary']['href'] }}" data-testid="opening-primary" class="{{ $button }}">{{ $opening['buttons']['primary']['label'] }}</a>
                <a href="{{ $opening['buttons']['secondary']['href'] }}" data-testid="opening-secondary" class="{{ $outline }}">{{ $opening['buttons']['secondary']['label'] }}</a>
            </div>
        </div>
        @if ($opening['visual'] ?? false)
            <x-app-site.phone-visual />
        @endif
    </section>

    @isset($copy['story'])
        <x-app-site.face-branding-story :story="$copy['story']" />
    @endisset

    @foreach ($copy['sections'] as $section)
        <section id="{{ $section['id'] }}" @class(['mx-auto max-w-6xl px-5 pb-24', 'pt-20 sm:pt-24' => $loop->first && isset($copy['story'])])>
            <div @class(['rounded-3xl border border-cyan/40 bg-panel p-8 sm:p-12' => $section['panel'] ?? false])>
                <h2 class="max-w-3xl font-display text-4xl font-bold leading-tight">{{ $section['heading'] }}</h2>
                @foreach ($section['paragraphs'] ?? [] as $paragraph)
                    <p class="mt-5 max-w-3xl text-lg text-soft">{{ $paragraph }}</p>
                @endforeach
                @isset($section['formula'])
                    <p class="mt-6 max-w-3xl font-display text-2xl font-bold leading-snug text-cyan">{{ $section['formula'] }}</p>
                @endisset
                @foreach ($section['paragraphs_after'] ?? [] as $paragraph)
                    <p class="mt-5 max-w-3xl text-lg text-soft">{{ $paragraph }}</p>
                @endforeach
                @isset($section['signature'])
                    <p class="mt-6 font-semibold">{{ $section['signature'] }}</p>
                @endisset
                @isset($section['cards'])
                    <ol @class(['mt-10 grid gap-5', 'md:grid-cols-2 lg:grid-cols-4' => count($section['cards']) % 4 === 0, 'md:grid-cols-3' => count($section['cards']) % 4 !== 0])>
                        @foreach ($section['cards'] as [$title, $text])
                            <li class="rounded-2xl border border-edge bg-night p-8">
                                @if ($section['numbered'] ?? false)
                                    <p class="font-display text-sm font-bold text-cyan">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</p>
                                @endif
                                <h3 @class(['font-display text-2xl font-bold', 'mt-3' => $section['numbered'] ?? false])>{{ $title }}</h3>
                                <p class="mt-3 text-soft">{{ $text }}</p>
                            </li>
                        @endforeach
                    </ol>
                @endisset
            </div>
        </section>
    @endforeach

    <x-app-site.plans :plans="$prices['plans']" :dashboard="$prices['dashboard']" :title="$copy['prices']['title']" :note="$copy['prices']['note'] ?? null" :single-video="$prices['single_video'] ?? null" :teams="$prices['teams'] ?? null" :agency="$prices['agency'] ?? false" />

    <section id="questions" class="mx-auto flex max-w-6xl flex-wrap gap-10 px-5 pb-24">
        <h2 class="flex-[1_1_16rem] font-display text-4xl font-bold leading-tight">{{ $copy['faq_title'] }}</h2>
        <div class="flex-[2_1_30rem] space-y-7">
            @foreach ($copy['faq'] as $item)
                @php([$question, $answer, $link] = [...$item, null])
                <div>
                    <h3 class="font-display text-xl font-bold">{{ $question }}</h3>
                    <p class="mt-1.5 text-soft">@isset($link){!! str_replace(e($link['text']), '<a href="'.e($link['href']).'" class="text-cyan underline">'.e($link['text']).'</a>', e($answer)) !!}@else{{ $answer }}@endisset</p>
                </div>
            @endforeach
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-5 pb-20">
        <div class="flex flex-col items-center gap-7 rounded-3xl border border-cyan/40 bg-panel px-6 py-16 text-center">
            <h2 class="font-display text-4xl font-bold leading-tight">{{ $copy['closing']['title'] }}</h2>
            <a href="{{ $copy['closing']['button']['href'] }}" data-testid="closing-button" class="{{ $button }}">{{ $copy['closing']['button']['label'] }}</a>
        </div>
    </section>
</x-app-site.layout>
