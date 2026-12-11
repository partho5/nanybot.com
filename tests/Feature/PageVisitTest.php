<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\PageVisit;
use App\Models\User;
use App\Services\Visits\CountryLookup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PageVisitTest extends TestCase
{
    use RefreshDatabase;

    /** @param array<string, mixed>|string $body */
    private function beacon(array|string $body, array $server = []): TestResponse
    {
        return $this->call('POST', '/api/visits', [], [], [], array_merge([
            'REMOTE_ADDR' => '203.0.113.7',
            'HTTP_USER_AGENT' => 'TestBrowser/1.0',
            'HTTP_ACCEPT_LANGUAGE' => 'de-CH,de;q=0.9,en;q=0.8',
            'CONTENT_TYPE' => 'text/plain;charset=UTF-8',
        ], $server), is_array($body) ? json_encode($body) : $body);
    }

    public function test_a_beacon_is_saved_with_server_and_browser_fields(): void
    {
        $this->app->instance(CountryLookup::class, new class('') extends CountryLookup
        {
            public function country(string $ip): ?string
            {
                return $ip === '203.0.113.7' ? 'CH' : null;
            }
        });

        $this->beacon([
            'path' => '/nany-social?utm_source=FB',
            'title' => 'Nany Social',
            'referrer' => 'https://l.facebook.com/x?y=1',
            'screen' => '390x844',
            'visit' => 'abc123',
            'landing' => '/nany-social?utm_source=FB',
            'source' => 'FB',
            'medium' => 'social',
            'campaign' => 'launch',
        ])->assertNoContent();

        $visit = PageVisit::sole();
        $this->assertNotNull($visit->visited_at);
        $this->assertSame([
            'path' => '/nany-social?utm_source=FB',
            'title' => 'Nany Social',
            'referrer' => 'https://l.facebook.com/x?y=1',
            'screen' => '390x844',
            'visit' => 'abc123',
            'landing' => '/nany-social?utm_source=FB',
            'source' => 'FB',
            'medium' => 'social',
            'campaign' => 'launch',
            'ip' => '203.0.113.7',
            'country' => 'CH',
            'user_agent' => 'TestBrowser/1.0',
            'language' => 'de-CH',
        ], $visit->visit_details);
    }

    public function test_unknown_keys_and_server_fields_from_the_browser_are_dropped(): void
    {
        $this->beacon([
            'path' => '/blog',
            'source' => 'Facebook',
            'ip' => '1.2.3.4',
            'country' => 'XX',
            'user_agent' => 'spoofed',
            'language' => 'xx',
            'extra' => 'nope',
            'term' => ['not', 'a', 'string'],
        ])->assertNoContent();

        $details = PageVisit::sole()->visit_details;
        $this->assertSame('203.0.113.7', $details['ip']);
        $this->assertNull($details['country']);
        $this->assertSame('TestBrowser/1.0', $details['user_agent']);
        $this->assertSame('de-CH', $details['language']);
        $this->assertSame('Facebook', $details['source']);
        $this->assertArrayNotHasKey('extra', $details);
        $this->assertArrayNotHasKey('term', $details);
    }

    public function test_sources_are_stored_exactly_as_received(): void
    {
        $this->beacon(['path' => '/', 'source' => 'fb'])->assertNoContent();
        $this->beacon(['path' => '/', 'source' => 'facebook'])->assertNoContent();

        $this->assertSame(['fb', 'facebook'], PageVisit::orderBy('id')->get()->pluck('visit_details.source')->all());
    }

    public function test_an_oversize_body_saves_nothing(): void
    {
        $this->beacon(['path' => '/blog', 'title' => str_repeat('a', 5000)])->assertNoContent();

        $this->assertSame(0, PageVisit::count());
    }

    public function test_a_body_that_is_not_a_json_object_with_a_path_saves_nothing(): void
    {
        $this->beacon('not json')->assertNoContent();
        $this->beacon('[1,2,3]')->assertNoContent();
        $this->beacon(['title' => 'no path'])->assertNoContent();
        $this->beacon(['path' => ['/array']])->assertNoContent();

        $this->assertSame(0, PageVisit::count());
    }

    public function test_a_missing_country_file_still_saves_the_visit(): void
    {
        $this->app->instance(CountryLookup::class, new CountryLookup(storage_path('app/geoip/does-not-exist.mmdb')));

        $this->beacon(['path' => '/'])->assertNoContent();

        $this->assertNull(PageVisit::sole()->visit_details['country']);
    }

    public function test_the_beacon_needs_no_session_or_csrf_token(): void
    {
        $this->beacon(['path' => '/'])->assertNoContent()->assertCookieMissing('laravel_session');
    }

    public function test_a_cached_public_page_contains_the_beacon_script(): void
    {
        config(['blog.page_cache' => true]);

        foreach (['/' => 'index.html', '/nany-social' => 'nany-social.html', '/privacy' => 'privacy.html', '/blog' => 'blog.html', '/docs' => 'docs.html'] as $url => $file) {
            $this->get($url)->assertOk()->assertSee("sendBeacon('/api/visits'", false);
            $this->assertStringContainsString("sendBeacon('/api/visits'", File::get($this->pageCachePath().'/'.$file));
        }
    }

    public function test_the_beacon_script_is_one_file_that_the_blade_component_inlines(): void
    {
        $script = File::get(public_path('visit-beacon.js'));

        $this->assertStringContainsString("sendBeacon('/api/visits'", $script);
        $this->assertStringNotContainsString('Android', $script);
        $this->assertStringNotContainsString('</script', $script);
        $this->assertStringContainsString($script, Blade::render('<x-visit-beacon />'));
    }

    public function test_every_ai_laptop_solver_static_page_loads_the_beacon_script(): void
    {
        $pages = collect(File::allFiles(public_path('ai-laptop-solver')))
            ->filter(fn ($file) => $file->getExtension() === 'html');

        $this->assertCount(5, $pages);

        foreach ($pages as $page) {
            $html = File::get($page->getPathname());
            $this->assertSame(1, substr_count($html, '<script defer src="/visit-beacon.js"></script>'), $page->getPathname());
            $this->assertStringNotContainsString("sendBeacon('/api/visits'", $html, 'The script is never copied into a static page.');
        }
    }

    public function test_the_nany_social_page_does_not_contain_the_word_android(): void
    {
        $this->assertStringNotContainsString('Android', $this->get('/nany-social')->assertOk()->getContent());
    }

    public function test_admin_pages_and_previews_do_not_contain_the_beacon_script(): void
    {
        $admin = User::factory()->admin()->create();
        $article = Article::factory()->published()->create();

        $this->actingAs($admin)->get(route('admin.articles.preview', $article))->assertOk()->assertDontSee('/api/visits', false);
        $this->actingAs($admin)->get(route('admin.articles.index'))->assertOk()->assertDontSee('/api/visits', false);
    }

    public function test_the_country_update_keeps_the_old_file_when_the_download_fails(): void
    {
        $path = storage_path('framework/testing/geoip-'.getmypid().'.mmdb');
        File::ensureDirectoryExists(dirname($path));
        File::put($path, 'old');
        config(['services.geoip.path' => $path]);
        Http::preventStrayRequests();

        Http::fake([
            'download.db-ip.com/*' => Http::response('not a database', 200),
        ]);
        $this->artisan('geoip:update')->assertFailed();
        $this->assertSame('old', File::get($path));

        Http::fake([
            'download.db-ip.com/*' => Http::response('', 404),
        ]);
        $this->artisan('geoip:update')->assertFailed();
        $this->assertSame('old', File::get($path));
        $this->assertSame([], glob($path.'.*') ?: []);

        File::delete($path);
    }
}
