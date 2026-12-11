<?php

namespace Tests\Feature;

use App\Models\DocProduct;
use Database\Seeders\NanySocialDocsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NanySocialTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_landing_page_shows_every_plan_and_links_to_its_billing_page(): void
    {
        $response = $this->get('/nany-social')->assertOk();

        foreach ([...config('face_branding.video_plans'), ...config('nany_social.posting_plans')] as $plan) {
            $response->assertSee('data-testid="plan-'.$plan['key'].'"', false)
                ->assertSee('/billing?tier='.$plan['key'], false);
        }

        $response->assertSee('data-testid="package-teams"', false)
            ->assertSee('data-testid="package-agency"', false)
            ->assertSee(route('contact'), false)
            ->assertSee(config('face_branding.play_url'), false)
            ->assertSee('data-testid="part-app"', false)
            ->assertSee('data-testid="part-web"', false);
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

    public function test_both_pages_name_the_mobile_app_that_video_plans_use(): void
    {
        foreach (['/nany-social', '/nany-social/pricing'] as $path) {
            $this->get($path)->assertSee('Face Branding');
        }
    }

    public function test_prices_have_their_own_page_that_search_engines_and_ai_tools_find(): void
    {
        $response = $this->get('/nany-social/pricing')->assertOk()
            ->assertSee('<link rel="canonical" href="'.url('nany-social/pricing').'">', false)
            ->assertSee('application/ld+json', false);
        foreach ([...config('face_branding.video_plans'), ...config('nany_social.posting_plans'), config('face_branding.teams')] as $plan) {
            $response->assertSee($plan['price']);
        }
        $this->get('/nany-social')->assertSee('href="'.route('nany-social.pricing').'"', false);
        $this->get('/sitemap.xml')->assertSee(url('nany-social/pricing'), false);
        $this->get('/llms.txt')->assertSee(url('nany-social/pricing'), false);
    }
}
