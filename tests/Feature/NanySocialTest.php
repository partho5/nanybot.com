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

        foreach ([...config('nany_social.video_plans'), ...config('nany_social.posting_plans')] as $plan) {
            $response->assertSee('data-testid="plan-'.$plan['key'].'"', false)
                ->assertSee('/billing?tier='.$plan['key'], false);
        }

        $response->assertSee('data-testid="package-teams"', false)
            ->assertSee('data-testid="package-agency"', false)
            ->assertSee(route('contact'), false)
            ->assertSee(config('nany_social.phone_app_url'), false)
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
}
