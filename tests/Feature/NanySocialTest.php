<?php

namespace Tests\Feature;

use App\Models\DocProduct;
use Database\Seeders\NanySocialDocsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NanySocialTest extends TestCase
{
    use RefreshDatabase;

    /** The page's text before the plans: the header and the first section, with tags removed. */
    private function opening(string $html): string
    {
        preg_match('~<header.*?</header>.*?<section.*?</section>~s', $html, $match);

        return strip_tags($match[0] ?? '');
    }

    public function test_both_pages_show_only_the_posting_plans_and_link_each_to_its_billing_page(): void
    {
        foreach (['/nany-social', '/nany-social/pricing'] as $path) {
            $response = $this->get($path)->assertOk();

            foreach (config('nany_social.posting_plans') as $plan) {
                $response->assertSee('data-testid="plan-'.$plan['key'].'"', false)
                    ->assertSee('/billing?tier='.$plan['key'], false)
                    ->assertSee($plan['price']);
            }
            foreach (['PLAN_4', 'PLAN_5', 'PLAN_6', 'PLAN_7', 'PLAN_8'] as $key) {
                $response->assertDontSee($key);
            }
            $response->assertDontSee('data-testid="tab-', false)
                ->assertDontSee('data-testid="package-', false)
                ->assertDontSee('Get 3 edited videos free')
                ->assertDontSee('30+ platforms')
                ->assertDontSee('Android')
                ->assertSee('/api/visits', false);
        }
    }

    public function test_the_landing_page_has_the_approved_opening_with_the_lowest_price_on_its_button(): void
    {
        $lowest = collect(config('nany_social.posting_plans'))->min(fn (array $plan) => (int) ltrim($plan['price'], '$'));

        $landing = $this->get('/nany-social')->assertOk()
            ->assertSee('For content you already have')
            ->assertSee('Post to all your social media,')
            ->assertSee('on schedule, from one place.')
            ->assertSee('Staying visible means posting often. Nany Social tells you what to post each week, writes the post text with you, and schedules it to all your social media from one calendar.')
            ->assertSee('Start posting: from $'.$lowest.' a month')
            ->assertSee('See plans');
        $this->assertSame(1, substr_count($landing->getContent(), '<h1'));
        $this->get('/nany-social/')->assertOk();
    }

    public function test_the_other_service_is_named_only_in_the_videos_answer_and_links_to_its_page(): void
    {
        $html = $this->get('/nany-social')->getContent();
        $plain = strip_tags($html);

        $this->assertStringNotContainsString('Face Branding', $this->opening($html));
        $this->assertStringNotContainsString('Face Branding', strip_tags($this->get('/nany-social/pricing')->getContent()));
        $this->assertSame(1, substr_count($plain, 'Face Branding'));
        $this->assertStringContainsString('Face Branding', substr($plain, (int) strpos($plain, 'Can you make videos for me?')));
        $this->assertStringContainsString('<a href="/face-branding/" class="text-cyan underline">Face Branding</a>', $html);
    }

    public function test_the_home_page_links_to_the_landing_page(): void
    {
        $this->get('/')->assertOk()->assertSee('href="/nany-social/"', false);
    }

    public function test_the_docs_seeder_publishes_the_pages_once(): void
    {
        $this->seed(NanySocialDocsSeeder::class);
        $this->seed(NanySocialDocsSeeder::class);

        $this->assertSame(4, DocProduct::where('slug', 'nany-social')->firstOrFail()->pages()->count());
        $this->get('/docs/nany-social/how-videos-are-counted')->assertOk()->assertSee('Advanced uses 1 video');
    }

    public function test_the_docs_migration_points_each_docs_product_to_its_own_page_and_keeps_an_edited_link(): void
    {
        $face = DocProduct::factory()->create(['slug' => 'face-branding', 'website_url' => null]);
        $social = DocProduct::factory()->create(['slug' => 'nany-social', 'website_url' => 'https://example.com/own']);

        (require database_path('migrations/2026_12_11_000003_point_docs_products_to_their_product_pages.php'))->up();

        $this->assertSame('/face-branding/', $face->refresh()->website_url);
        $this->assertSame('https://example.com/own', $social->refresh()->website_url);
    }

    public function test_the_wording_migration_updates_a_page_that_was_already_seeded(): void
    {
        $this->seed(NanySocialDocsSeeder::class);
        $page = DocProduct::where('slug', 'nany-social')->firstOrFail()->pages()->where('slug', 'sign-up')->firstOrFail();
        $page->update(['body' => str_replace('mobile app', 'phone app for Android', $page->body)]);

        (require database_path('migrations/2026_12_11_000000_reword_nany_social_docs_mobile_app.php'))->up();

        $this->assertStringNotContainsString('Android', $page->refresh()->body);
        $this->assertSame('published', $page->status->value);
    }

    public function test_the_link_migration_points_a_seeded_page_to_the_pricing_page(): void
    {
        $this->seed(NanySocialDocsSeeder::class);
        $page = DocProduct::where('slug', 'nany-social')->firstOrFail()->pages()->where('slug', 'how-videos-are-counted')->firstOrFail();
        $page->update(['body' => str_replace('/nany-social/pricing', '/nany-social/#prices', $page->body)]);

        (require database_path('migrations/2026_12_11_000001_point_nany_social_docs_to_pricing_page.php'))->up();

        $this->assertStringContainsString('/nany-social/pricing', $page->refresh()->body);
        $this->assertSame('published', $page->status->value);
    }

    public function test_the_page_says_mobile_app_and_never_android_app(): void
    {
        $this->get('/nany-social')->assertSee('mobile app')->assertDontSee('Android');
    }

    public function test_prices_have_their_own_page_that_search_engines_and_ai_tools_find(): void
    {
        $response = $this->get('/nany-social/pricing')->assertOk()
            ->assertSee('<link rel="canonical" href="'.url('nany-social/pricing').'">', false)
            ->assertSee('application/ld+json', false);
        foreach (config('nany_social.posting_plans') as $plan) {
            $response->assertSee($plan['price'])->assertSee('/billing?tier='.$plan['key'], false);
        }
        $this->get('/nany-social')->assertSee('href="'.route('nany-social.pricing').'"', false);
        $this->get('/sitemap.xml')->assertSee(url('nany-social/pricing'), false);
        $this->get('/llms.txt')->assertSee(url('nany-social/pricing'), false);
    }
}
