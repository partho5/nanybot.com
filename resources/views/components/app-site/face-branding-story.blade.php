{{-- Four visual story beats for Face Branding (/face-branding), rendered between the hero and the "One app" steps section. --}}
@props(['story'])
@php
    $openSecret = $story['open_secret'];
    $howItWorks = $story['how_it_works'];
    $reality = $story['reality'];
    $turn = $story['turn'];

    // Face count per month (1..12) to visually show consistency building over a full year.
    $monthTiles = [1, 2, 3, 4, 5, 6, 7, 7, 8, 8, 8, 8];
    $tilePalette = ['#e9b48f', '#d9a07b', '#f0c4a3', '#c8916d'];
@endphp

{{-- Beat 1: The Open Secret --}}
<section id="open-secret" class="mx-auto max-w-6xl px-5 py-20 sm:py-28">
    <div class="mx-auto max-w-3xl text-center">
        <p class="font-display text-[clamp(1.7rem,4vw,2.75rem)] font-bold leading-[1.2] text-snow">
            {{ $openSecret['lead'] }}
            <span class="text-cyan">{{ $openSecret['accent'] }}</span>
        </p>
        <p class="mt-6 font-display text-[clamp(1.35rem,3vw,2.1rem)] font-semibold leading-snug text-snow">
            {{ $openSecret['line_one'] }}
        </p>
        <p class="mt-2 font-display text-[clamp(1.35rem,3vw,2.1rem)] font-semibold leading-snug text-soft">
            {{ $openSecret['line_two'] }}
        </p>
    </div>

    <div class="mx-auto mt-14 grid max-w-4xl gap-5 md:grid-cols-3">
        @foreach ($openSecret['cards'] as $card)
            @php
                $tone = $card['tone'] ?? 'cyan';
                $accentClass = match ($tone) {
                    'amber' => 'border-amber-400/35 text-amber-300',
                    'rose' => 'border-rose-400/35 text-rose-300',
                    default => 'border-cyan/35 text-cyan',
                };
                $dotClass = match ($tone) {
                    'amber' => 'bg-amber-400/15 text-amber-300 ring-amber-400/30',
                    'rose' => 'bg-rose-400/15 text-rose-300 ring-rose-400/30',
                    default => 'bg-cyan/15 text-cyan ring-cyan/30',
                };
            @endphp
            <div class="flex flex-col items-center rounded-2xl border bg-panel p-7 text-center {{ $accentClass }}">
                <span class="flex size-11 items-center justify-center rounded-full ring-1 {{ $dotClass }}" aria-hidden="true">
                    @if ($tone === 'amber')
                        <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="9"/>
                            <path d="M12 7v5l3 2"/>
                        </svg>
                    @elseif ($tone === 'rose')
                        <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m22 17-8.5-8.5-5 5L2 7"/>
                            <path d="M16 17h6v-6"/>
                        </svg>
                    @else
                        <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 6 9 17l-5-5"/>
                        </svg>
                    @endif
                </span>
                <h2 class="mt-4 font-display text-2xl font-bold">{{ $card['label'] }}</h2>
                <p class="mt-2 text-base text-soft">{{ $card['text'] }}</p>
            </div>
        @endforeach
    </div>
</section>

{{-- Beat 2: How It Works --}}
<section id="how-it-works" class="mx-auto max-w-6xl px-5 py-20 sm:py-28">
    <div class="grid items-center gap-12 lg:grid-cols-[minmax(0,0.88fr)_minmax(0,1.12fr)] lg:gap-16">
        <div class="space-y-8">
            <h2 class="font-display text-[clamp(2rem,4vw,3rem)] font-bold leading-tight text-snow">
                {{ $howItWorks['heading'] }}
            </h2>

            <div class="space-y-2.5 text-xl leading-snug text-snow sm:text-2xl">
                @foreach ($howItWorks['steps'] as $line)
                    <p>{{ $line }}</p>
                @endforeach
            </div>

            <div class="space-y-2 border-l-2 border-cyan pl-5 text-xl leading-snug sm:text-2xl">
                <p class="text-soft">{{ $howItWorks['result_one'] }}</p>
                <p class="font-display font-bold text-cyan">{{ $howItWorks['result_two'] }}</p>
            </div>
        </div>

        <figure class="relative">
            <div class="rounded-3xl border border-edge bg-panel p-4 shadow-[0_24px_80px_-24px_rgba(34,211,238,0.22)] sm:p-6" aria-hidden="true">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2 border-b border-edge/80 pb-3.5">
                    <div class="flex items-center gap-2">
                        <span class="size-2.5 rounded-full bg-edge"></span>
                        <span class="size-2.5 rounded-full bg-edge"></span>
                        <span class="size-2.5 rounded-full bg-cyan"></span>
                        <span class="ml-1 font-display text-sm font-bold text-snow">12-month calendar</span>
                    </div>
                    <div class="flex items-center gap-3 text-xs text-soft">
                        <span class="flex items-center gap-1.5"><span class="size-2 rounded-full bg-[#e9b48f]"></span>Video with your face</span>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-2.5 sm:grid-cols-4 sm:gap-3">
                    @foreach ($monthTiles as $index => $filled)
                        @php
                            $month = $index + 1;
                            $isSix = $month === 6;
                            $isTwelve = $month === 12;
                            $cardBorder = $isTwelve
                                ? 'border-cyan bg-[#102a32] shadow-[0_0_28px_-8px_rgba(34,211,238,0.55)]'
                                : ($isSix ? 'border-cyan/50 bg-[#0f2228]' : 'border-edge/70 bg-night/70');
                        @endphp
                        <div class="rounded-xl border p-2.5 sm:p-3 {{ $cardBorder }}">
                            <div class="mb-2 flex items-center justify-between gap-1">
                                <span class="font-display text-[11px] font-bold tracking-wide {{ $isTwelve || $isSix ? 'text-cyan' : 'text-soft' }}">M{{ $month }}</span>
                                @if ($month === 1)
                                    <span class="rounded bg-edge/70 px-1.5 py-0.5 text-[9px] font-medium text-soft">Start</span>
                                @elseif ($isSix)
                                    <span class="rounded bg-cyan/15 px-1.5 py-0.5 text-[9px] font-semibold text-cyan">Seen</span>
                                @elseif ($isTwelve)
                                    <span class="rounded bg-cyan px-1.5 py-0.5 text-[9px] font-bold text-on-cyan">Trusted</span>
                                @endif
                            </div>

                            <div class="grid grid-cols-4 gap-1">
                                @for ($slot = 0; $slot < 8; $slot++)
                                    @if ($slot < $filled)
                                        @php($skin = $tilePalette[($month + $slot) % count($tilePalette)])
                                        <span class="flex aspect-square items-center justify-center rounded-md {{ $isTwelve ? 'bg-cyan/25 ring-1 ring-cyan/60' : ($month >= 6 ? 'bg-cyan/15 ring-1 ring-cyan/30' : 'bg-edge/50') }}">
                                            <svg viewBox="0 0 16 16" class="size-3/4">
                                                <circle cx="8" cy="6.4" r="3" fill="{{ $skin }}"/>
                                                <path d="M3 14c0-2.6 2.2-4.2 5-4.2s5 1.6 5 4.2" fill="{{ $skin }}" opacity="0.9"/>
                                            </svg>
                                        </span>
                                    @else
                                        <span class="aspect-square rounded-md border border-edge/40 bg-panel/40"></span>
                                    @endif
                                @endfor
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-4 flex flex-col items-end gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="hidden items-center gap-2 whitespace-nowrap text-xs text-soft sm:flex">
                        <span>M1</span>
                        <span class="h-px w-6 bg-edge"></span>
                        <span class="text-cyan/80">M6</span>
                        <span class="h-px w-6 bg-cyan/50"></span>
                        <span class="font-semibold text-cyan">M12</span>
                    </div>

                    <div class="relative inline-flex max-w-full shrink-0 items-center gap-3 rounded-2xl rounded-br-sm border border-cyan bg-[#0f2f38] px-4 py-3 shadow-[0_12px_40px_-10px_rgba(34,211,238,0.5)]">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-cyan/20 text-cyan">
                            <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                            </svg>
                        </span>
                        <div>
                            <p class="text-sm font-semibold leading-snug text-snow sm:text-base">{{ $howItWorks['comment'] }}</p>
                            <p class="text-[11px] text-cyan">Month 12 &middot; New comment</p>
                        </div>
                    </div>
                </div>
            </div>
            <figcaption class="sr-only">A 12-month calendar starting with 1 face video in Month 1, growing to frequent videos by Month 6, and resulting in a customer asking "{{ $howItWorks['comment'] }}" in Month 12.</figcaption>
        </figure>
    </div>
</section>

{{-- Beat 3: 90% vs 10% --}}
<section id="reality" class="mx-auto max-w-6xl px-5 py-20 sm:py-28">
    <div class="mx-auto max-w-4xl">
        <div class="space-y-6 rounded-3xl border border-edge bg-panel p-6 sm:p-10" aria-label="90 percent give up while 10 percent stay visible everywhere">
            {{-- 90% Row --}}
            <div class="space-y-2">
                <div class="flex items-baseline justify-between gap-4">
                    <span class="font-display text-[clamp(2.4rem,6vw,3.75rem)] font-bold leading-none text-soft">90%</span>
                    <span class="font-display text-lg font-semibold text-soft sm:text-xl">{{ $reality['majority_label'] }}</span>
                </div>
                <div class="h-10 w-full overflow-hidden rounded-xl bg-night/70 p-1 sm:h-12">
                    <div class="story-hatch h-full w-[90%] rounded-lg border border-edge bg-[#222f37]"></div>
                </div>
            </div>

            {{-- 10% Row --}}
            <div class="space-y-2 pt-2">
                <div class="flex items-baseline justify-between gap-4">
                    <span class="font-display text-[clamp(2.4rem,6vw,3.75rem)] font-bold leading-none text-cyan">10%</span>
                </div>
                <div class="flex h-10 w-full items-center gap-3 rounded-xl bg-night/70 p-1 sm:h-12">
                    <div class="h-full w-[10%] min-w-8 rounded-lg bg-cyan shadow-[0_0_32px_-4px_rgba(34,211,238,0.8)]"></div>
                    <span class="font-display text-base font-bold text-cyan sm:text-xl">{{ $reality['minority_label'] }}</span>
                </div>
            </div>
        </div>

        <div class="mx-auto mt-12 max-w-3xl space-y-5 text-center">
            <p class="text-xl leading-relaxed text-soft sm:text-2xl">
                {{ $reality['line_one'] }} <strong class="font-semibold text-snow sm:whitespace-nowrap">{{ $reality['line_one_bold'] }}</strong>
            </p>
            <p class="text-xl leading-relaxed text-soft sm:text-2xl">
                {{ $reality['line_two'] }}<br>
                <strong class="font-display font-bold text-cyan">{{ $reality['line_two_bold'] }}</strong>
            </p>
        </div>
    </div>
</section>

{{-- Beat 4: The Turn (full-width dark contrast band) --}}
<section id="the-turn" class="story-turn relative my-6 w-full overflow-hidden border-y border-cyan/25 px-5 py-24 sm:py-32">
    <div class="mx-auto flex max-w-5xl flex-col items-center gap-7 text-center">
        <h2 class="font-display text-[clamp(2.1rem,5.2vw,3.8rem)] font-bold leading-[1.08] tracking-tight text-snow">
            {{ $turn['headline'] }}
            <span class="text-cyan">{{ $turn['accent'] }}</span>
        </h2>
        <div class="max-w-2xl space-y-1.5 text-xl text-soft sm:text-2xl">
            <p><strong class="font-semibold text-snow">{{ $turn['subline_bold'] }}</strong></p>
            <p><strong class="font-semibold text-cyan">{{ $turn['subline_rest'] }}</strong></p>
        </div>
        <a href="{{ $turn['button']['href'] }}" data-testid="turn-button" class="mt-2 inline-flex min-h-13 items-center justify-center rounded-xl bg-cyan px-9 text-lg font-semibold text-on-cyan transition-colors hover:bg-cyan-light">
            {{ $turn['button']['label'] }}
        </a>
    </div>
</section>
