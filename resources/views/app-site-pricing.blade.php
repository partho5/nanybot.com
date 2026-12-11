{{-- One pricing page for both apps. Same data as app-site-landing.blade.php; the structured data lists the plans. --}}
@php
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'SoftwareApplication',
        'name' => $page['name'],
        'applicationCategory' => 'BusinessApplication',
        'url' => $seo->canonical,
        'offers' => collect([...$prices['plans'], ...(isset($prices['teams']) ? [$prices['teams']] : [])])->map(fn (array $plan) => [
            '@type' => 'Offer',
            'name' => $plan['name'] ?? $plan['big'].' '.$plan['unit'],
            'price' => ltrim($plan['price'], '$'),
            'priceCurrency' => 'USD',
            'url' => $prices['dashboard'].'/billing?tier='.$plan['key'],
        ])->values()->all(),
    ];
@endphp
<x-app-site.layout :seo="$seo" :page="$page">
    <div class="pt-14">
        <x-app-site.plans :plans="$prices['plans']" :dashboard="$prices['dashboard']" heading="h1" :title="$copy['pricing_page']['title']" :note="$copy['prices']['note'] ?? null" :single-video="$prices['single_video'] ?? null" :teams="$prices['teams'] ?? null" :agency="$prices['agency'] ?? false" />
    </div>
    <section class="mx-auto max-w-3xl px-5 pb-24 text-soft">
        <p>{{ $copy['pricing_page']['text'] }} <a href="{{ $copy['pricing_page']['link']['href'] }}" class="text-cyan underline">{{ $copy['pricing_page']['link']['label'] }}</a>.</p>
    </section>
    <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
</x-app-site.layout>
