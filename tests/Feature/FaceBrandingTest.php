<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FaceBrandingTest extends TestCase
{
    use RefreshDatabase;

    /** The page's text before the plans: the header and the first section, with tags removed. */
    private function opening(string $html): string
    {
        preg_match('~<header.*?</header>.*?<section.*?</section>~s', $html, $match);

        return strip_tags($match[0] ?? '');
    }

    public function test_both_pages_load_with_their_headline_and_the_visit_beacon(): void
    {
        $landing = $this->get('/face-branding')->assertOk()
            ->assertSee('<h1', false)
            ->assertSee('Make your potential customers')
            ->assertSee('choose you over your competitors.')
            ->assertSee('Online presence framework for service providers')
            ->assertSee('Install the app: 3 edited videos free')
            ->assertSee('See plans')
            ->assertSee('/api/visits', false);
        $this->assertSame(1, substr_count($landing->getContent(), '<h1'));

        $this->get('/face-branding/pricing')->assertOk()
            ->assertSee('<h1', false)
            ->assertSee('<link rel="canonical" href="'.url('face-branding/pricing').'">', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('/api/visits', false);
        $this->get('/face-branding/')->assertOk();
    }

    public function test_the_pages_never_say_android_and_sell_only_video_plans(): void
    {
        foreach (['/face-branding', '/face-branding/pricing'] as $path) {
            $response = $this->get($path)->assertDontSee('Android');
            foreach (['PLAN_1', 'PLAN_2', 'PLAN_3'] as $key) {
                $response->assertDontSee($key);
            }
            foreach (config('face_branding.video_plans') as $plan) {
                $response->assertSee('data-testid="plan-'.$plan['key'].'"', false)
                    ->assertSee('/billing?tier='.$plan['key'], false)
                    ->assertSee($plan['price']);
            }
            $response->assertSee('data-testid="package-teams"', false)
                ->assertSee('data-testid="package-agency"', false)
                ->assertDontSee('data-testid="tab-', false)
                ->assertSee('Scheduling and posting are included. You do not need any other plan.');
        }
    }

    public function test_the_other_service_is_named_only_in_the_account_answer(): void
    {
        $html = $this->get('/face-branding')->getContent();

        $this->assertStringNotContainsString('Nany Social', $this->opening($html));
        $this->assertStringNotContainsString('Nany Social', strip_tags($this->get('/face-branding/pricing')->getContent()));
        $plain = strip_tags($html);
        $this->assertSame(1, substr_count(substr($plain, (int) strpos($plain, 'Before you start')), 'Nany Social'));
        $this->assertStringNotContainsString('Nany Social', substr($plain, 0, (int) strpos($plain, 'Before you start')));
    }

    public function test_the_opening_is_followed_by_the_framework_story(): void
    {
        $this->get('/face-branding')->assertSeeInOrder([
            'We cut that cost sharply, in time and in money.',
            'Your job: talk for 2 minutes. Our job: everything else,',
            'so your customers keep seeing your face until they trust you.',
            'One app instead of many tools.',
            'Trust comes from a face people keep seeing.',
            'Why almost everyone stops.',
            'Why I built this.',
            'How many videos do you want each month?',
            'Which account do I use?',
        ]);
    }

    public function test_the_opening_says_the_cost_is_cut_and_why_the_face_matters(): void
    {
        $html = $this->get('/face-branding')->getContent();
        $opening = $this->opening($html);

        $this->assertStringContainsString('We cut that cost sharply, in time and in money.', $opening);
        $this->assertStringContainsString('<strong class="font-semibold">Your job: talk for 2 minutes. Our job: everything else,</strong> so your customers keep seeing your face until they trust you.', $html);
        $this->assertStringContainsString('Your job: talk for 2 minutes. Our job: everything else, so your customers keep seeing your face until they trust you.', $opening);
        $this->assertStringNotContainsString('2 minutes a day', $opening);
        $this->assertStringNotContainsString('scheduling on 30+ platforms free', $opening);
    }
}
