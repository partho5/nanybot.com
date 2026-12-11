<?php

namespace Tests\Feature;

use App\Models\PageVisit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class VisitorAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_a_non_admin_gets_403(): void
    {
        $this->actingAs(User::factory()->author()->create())->get('/admin/visitors')->assertForbidden();
    }

    public function test_a_guest_is_sent_to_the_login(): void
    {
        $this->get('/admin/visitors')->assertRedirect('/login');
    }

    public function test_the_admin_sees_the_newest_visit_first_with_its_details(): void
    {
        PageVisit::create(['visited_at' => now()->subDays(2), 'visit_details' => ['path' => '/old', 'source' => 'FB']]);
        PageVisit::create(['visited_at' => now(), 'visit_details' => [
            'path' => '/new',
            'landing' => '/',
            'source' => 'Facebook',
            'medium' => 'social',
            'campaign' => 'launch',
            'referrer' => 'https://facebook.com/',
            'ip' => '203.0.113.7',
            'country' => 'CH',
            'user_agent' => 'TestBrowser/1.0',
        ]]);

        $this->actingAs(User::factory()->admin()->create())->get('/admin/visitors')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/visitors', false)
                ->where('visits.total', 2)
                ->where('visits.data.0.visit_details.path', '/new')
                ->where('visits.data.0.visit_details.source', 'Facebook')
                ->where('visits.data.0.visit_details.medium', 'social')
                ->where('visits.data.0.visit_details.campaign', 'launch')
                ->where('visits.data.0.visit_details.landing', '/')
                ->where('visits.data.0.visit_details.referrer', 'https://facebook.com/')
                ->where('visits.data.0.visit_details.ip', '203.0.113.7')
                ->where('visits.data.0.visit_details.country', 'CH')
                ->where('visits.data.0.visit_details.user_agent', 'TestBrowser/1.0')
                ->where('visits.data.1.visit_details.source', 'FB'));
    }

    public function test_the_list_has_50_rows_per_page(): void
    {
        foreach (range(1, 51) as $i) {
            PageVisit::create(['visited_at' => now()->subMinutes($i), 'visit_details' => ['path' => "/p{$i}"]]);
        }

        $this->actingAs(User::factory()->admin()->create())->get('/admin/visitors')
            ->assertInertia(fn (Assert $page) => $page
                ->has('visits.data', 50)
                ->where('visits.last_page', 2));
    }
}
