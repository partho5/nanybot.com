<?php

namespace Tests\Feature;

use App\Models\PageVisit;
use App\Services\Visits\CountryLookup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\IpUtils;
use Tests\TestCase;

class CloudflareProxyTest extends TestCase
{
    use RefreshDatabase;

    private const CLOUDFLARE_PEER = '162.158.128.146';

    private const VISITOR = '198.51.100.9';

    protected function setUp(): void
    {
        parent::setUp();

        // DB-IP says "DE" for everything, so a different country in a test must come from Cloudflare.
        $this->app->instance(CountryLookup::class, new class('') extends CountryLookup
        {
            public function country(string $ip): ?string
            {
                return 'DE';
            }
        });
    }

    private function beacon(array $server): TestResponse
    {
        return $this->call('POST', '/api/visits', [], [], [], array_merge([
            'CONTENT_TYPE' => 'text/plain;charset=UTF-8',
        ], $server), json_encode(['path' => '/']));
    }

    public function test_the_cloudflare_ranges_are_listed_and_valid(): void
    {
        $ranges = config('cloudflare.proxies');

        $this->assertNotEmpty($ranges, 'config/cloudflare.php has no Cloudflare ranges: every visitor would look like one client.');
        $this->assertGreaterThanOrEqual(15, count($ranges));

        foreach ($ranges as $range) {
            $this->assertMatchesRegularExpression('#^[0-9a-f:.]+/\d{1,3}$#i', $range);
            $this->assertTrue(IpUtils::checkIp(explode('/', $range)[0], $range), "Invalid range {$range}");
        }
    }

    public function test_a_request_from_cloudflare_stores_the_visitor_ip_and_the_cloudflare_country(): void
    {
        $this->beacon([
            'REMOTE_ADDR' => self::CLOUDFLARE_PEER,
            'HTTP_X_FORWARDED_FOR' => self::VISITOR,
            'HTTP_CF_CONNECTING_IP' => self::VISITOR,
            'HTTP_CF_IPCOUNTRY' => 'ch',
        ])->assertNoContent();

        $details = PageVisit::sole()->visit_details;
        $this->assertSame(self::VISITOR, $details['ip']);
        $this->assertSame('CH', $details['country']);
    }

    public function test_an_ip_sent_by_the_visitor_in_front_of_cloudflare_does_not_win(): void
    {
        // The visitor sent "6.6.6.6"; Cloudflare appended the address it really saw.
        $this->beacon([
            'REMOTE_ADDR' => '2606:4700:10::1',
            'HTTP_X_FORWARDED_FOR' => '6.6.6.6, '.self::VISITOR,
        ])->assertNoContent();

        $this->assertSame(self::VISITOR, PageVisit::sole()->visit_details['ip']);
    }

    public function test_the_same_headers_from_a_peer_outside_cloudflare_are_ignored(): void
    {
        $this->beacon([
            'REMOTE_ADDR' => '203.0.113.7',
            'HTTP_X_FORWARDED_FOR' => '6.6.6.6',
            'HTTP_CF_CONNECTING_IP' => '6.6.6.6',
            'HTTP_CF_IPCOUNTRY' => 'CH',
        ])->assertNoContent();

        $details = PageVisit::sole()->visit_details;
        $this->assertSame('203.0.113.7', $details['ip']);
        $this->assertSame('DE', $details['country']);
    }

    public function test_unknown_and_tor_countries_from_cloudflare_fall_back_to_the_database(): void
    {
        foreach (['XX', 'T1', '', 'CHX'] as $header) {
            $this->beacon([
                'REMOTE_ADDR' => self::CLOUDFLARE_PEER,
                'HTTP_X_FORWARDED_FOR' => self::VISITOR,
                'HTTP_CF_IPCOUNTRY' => $header,
            ])->assertNoContent();
        }

        $this->assertSame(['DE', 'DE', 'DE', 'DE'], PageVisit::orderBy('id')->get()->pluck('visit_details.country')->all());
    }

    public function test_the_visit_limit_counts_each_visitor_behind_cloudflare_separately(): void
    {
        $from = fn (string $visitor) => $this->beacon([
            'REMOTE_ADDR' => self::CLOUDFLARE_PEER,
            'HTTP_X_FORWARDED_FOR' => $visitor,
        ]);

        for ($i = 0; $i < 120; $i++) {
            $from('198.51.100.1')->assertNoContent();
        }

        $from('198.51.100.1')->assertTooManyRequests();
        $from('198.51.100.2')->assertNoContent();
    }
}
