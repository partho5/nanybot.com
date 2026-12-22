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

    public function test_the_opening_is_followed_by_the_four_beat_story_and_steps(): void
    {
        $response = $this->get('/face-branding')->assertSeeInOrder([
            'Growing a personal brand has an',
            'open-secret formula.',
            'Everyone knows it.',
            'Almost no one can execute it.',
            'Known',
            'The formula is simple',
            'Hard',
            'Execution takes huge time',
            'Risky',
            'One gap, and the algorithm cuts your reach',
            "Here's how it works:",
            'Show up with your face.',
            'Consistently. For 6 months to 1 year.',
            'Follow a few simple strategies.',
            'People start recognizing you.',
            'Then they start trusting your service.',
            'How much do you charge?',
            '90%',
            'Give up',
            '10%',
            'You see them everywhere',
            '90% of people give up.',
            'They are the remaining 10%.',
            'Face Branding app makes building a personal brand',
            'easier than ever.',
            'You do: talk for 2 minutes.',
            'This software does: everything else.',
            'Start with 3 free videos',
            'One app instead of many tools.',
            'Why I built this.',
            'How many videos do you want each month?',
            'Which account do I use?',
        ]);

        $response->assertDontSee('trusting on your service');
    }

    public function test_the_opening_stays_focused_without_paragraph_copy(): void
    {
        $opening = $this->opening($this->get('/face-branding')->getContent());

        $this->assertStringContainsString('Online presence framework for service providers', $opening);
        $this->assertStringContainsString('Make your potential customers', $opening);
        $this->assertStringContainsString('choose you over your competitors.', $opening);
        $this->assertStringNotContainsString('We cut that cost sharply', $opening);
        $this->assertStringNotContainsString('Your job: talk for 2 minutes.', $opening);
        $this->assertStringNotContainsString('2 minutes a day', $opening);
    }
}
