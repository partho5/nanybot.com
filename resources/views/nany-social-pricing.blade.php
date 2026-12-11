@php
    $offers = collect([...$face['video_plans'], ...$social['posting_plans'], $face['teams']])->map(fn (array $plan) => [
        '@type' => 'Offer',
        'name' => $plan['name'] ?? $plan['big'].' '.$plan['unit'],
        'price' => ltrim($plan['price'], '$'),
        'priceCurrency' => 'USD',
        'url' => $social['app_url'].'/billing?tier='.$plan['key'],
    ])->values()->all();
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'SoftwareApplication',
        'name' => 'Nany Social',
        'applicationCategory' => 'BusinessApplication',
        'url' => $seo->canonical,
        'offers' => $offers,
    ];
@endphp
<x-app-site.layout :seo="$seo" :page="$social['page']">
    <div class="pt-14">
        <x-app-site.prices :face="$face" :social="$social" heading="h1" title="Nany Social prices" />
    </div>
    <section class="mx-auto max-w-3xl px-5 pb-24 text-soft">
        <p>All prices are in US dollars, per month. Video plans use the Nany Social mobile app (Face Branding). Posting plans use the website. Start free with 3 edited videos in the mobile app. <a href="/docs/nany-social/how-videos-are-counted" class="text-cyan underline">How videos are counted</a>.</p>
    </section>
    <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
</x-app-site.layout>
