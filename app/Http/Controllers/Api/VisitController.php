<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PageVisit;
use App\Services\Visits\CountryLookup;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Receives the beacon sent by the inline script of every public page (see
 * resources/views/components/visit-beacon.blade.php). Public pages are static
 * files, so this is the only place PHP learns about a visit. Values are stored
 * raw; nothing here deletes or merges rows.
 */
class VisitController extends Controller
{
    private const MAX_BODY_BYTES = 4096;

    /** The only keys taken from the browser; the server adds ip, country, user_agent and language. */
    private const BROWSER_KEYS = [
        'path', 'title', 'referrer', 'screen', 'visit', 'landing',
        'source', 'medium', 'campaign', 'term', 'content',
    ];

    public function store(Request $request, CountryLookup $countries): Response
    {
        $body = $request->getContent();
        $data = strlen($body) <= self::MAX_BODY_BYTES ? json_decode($body, true) : null;

        if (! is_array($data) || ! is_string($data['path'] ?? null) || $data['path'] === '') {
            return response()->noContent();
        }

        $details = [];
        foreach (self::BROWSER_KEYS as $key) {
            if (is_string($data[$key] ?? null) && $data[$key] !== '') {
                $details[$key] = $data[$key];
            }
        }

        $ip = $request->ip();

        PageVisit::create([
            'visited_at' => now(),
            'visit_details' => $details + [
                'ip' => $ip,
                'country' => $this->cloudflareCountry($request) ?? ($ip ? $countries->country($ip) : null),
                'user_agent' => $request->userAgent(),
                'language' => $this->firstLanguage($request->header('Accept-Language')),
            ],
        ]);

        return response()->noContent();
    }

    /**
     * The country Cloudflare found for the visitor. Believed only when the TCP peer is a trusted (Cloudflare) proxy,
     * otherwise anyone could send the header. "XX" (unknown) and "T1" (Tor) are not countries.
     */
    private function cloudflareCountry(Request $request): ?string
    {
        $code = strtoupper(trim((string) $request->header('CF-IPCountry')));

        if (! $request->isFromTrustedProxy() || ! preg_match('/^[A-Z]{2}$/', $code) || $code === 'XX') {
            return null;
        }

        return $code;
    }

    /** "de-CH,de;q=0.9,en;q=0.8" -> "de-CH". */
    private function firstLanguage(?string $header): ?string
    {
        $first = trim(explode(';', explode(',', (string) $header)[0])[0]);

        return $first === '' ? null : $first;
    }
}
