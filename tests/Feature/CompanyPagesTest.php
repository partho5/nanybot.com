<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_pages_render_with_canonical_and_no_external_scripts(): void
    {
        foreach (['privacy', 'terms', 'refund', 'contact'] as $page) {
            $this->get(route($page))
                ->assertOk()
                ->assertSee('<link rel="canonical" href="'.route($page).'">', false)
                ->assertDontSee('cdn.tailwindcss.com');
        }
    }

    public function test_privacy_page_has_the_visit_records_section(): void
    {
        $this->get(route('privacy'))
            ->assertOk()
            ->assertSee('id="visit-records"', false)
            ->assertSee('href="#visit-records"', false);
    }

    public function test_sitemap_lists_company_pages_and_the_laptop_solver_site(): void
    {
        $this->get(route('sitemap'))
            ->assertOk()
            ->assertSee(route('privacy'), false)
            ->assertSee(url('ai-laptop-solver/'), false)
            ->assertSee(url('ai-laptop-solver/support/'), false)
            ->assertSee(url('face-branding/'), false)
            ->assertSee(url('face-branding/pricing'), false)
            ->assertSee(url('nany-social/'), false)
            ->assertSee(url('nany-social/pricing'), false);
    }

    public function test_llms_txt_has_one_line_per_app_and_per_pricing_page_about_its_own_service(): void
    {
        $text = $this->get('/llms.txt')->assertOk()->getContent();
        $lines = collect(explode("\n", $text));

        $face = $lines->first(fn ($line) => str_contains($line, url('face-branding').'/'));
        $social = $lines->first(fn ($line) => str_contains($line, url('nany-social').'/'));

        $this->assertStringContainsString('online presence framework', $face);
        $this->assertStringNotContainsString('Nany Social', $face);
        $this->assertStringNotContainsString('posting', $face);
        $this->assertStringNotContainsString('Face Branding', $social);
        $this->assertStringNotContainsString('30+', $social);
        $this->assertStringContainsString(url('face-branding/pricing'), $text);
        $this->assertStringContainsString(url('nany-social/pricing'), $text);
    }

    public function test_landing_has_one_separate_card_for_each_app(): void
    {
        $html = $this->get(route('home'))->assertOk()
            ->assertSee('href="/face-branding/"', false)
            ->assertSee('href="/nany-social/"', false)
            ->getContent();

        preg_match('~<a href="/face-branding/".*?</a>~s', $html, $face);
        preg_match('~<a href="/nany-social/".*?</a>~s', $html, $social);

        $this->assertStringNotContainsString('Nany Social', strip_tags($face[0]));
        $this->assertStringNotContainsString('Face Branding', strip_tags($social[0]));
        $this->assertStringNotContainsString('30+', strip_tags($social[0]));
        $this->assertStringNotContainsString('Android', $html);
    }

    public function test_landing_links_to_company_pages(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('href="'.route('contact').'"', false);
    }
}
