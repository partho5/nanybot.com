<?php

/*
| nanybot.com is served through Cloudflare, so the TCP peer of every real request is a Cloudflare address.
| Only a request whose peer is in this list may tell us the visitor's IP (X-Forwarded-For) and country
| (CF-IPCountry); the same headers from any other peer are ignored (see bootstrap/app.php and VisitController).
|
| Source, copied on 2026-12-11:
|   https://www.cloudflare.com/ips-v4
|   https://www.cloudflare.com/ips-v6
| The list changes rarely. To refresh it, fetch both URLs and replace the lines below; tests/Feature/CloudflareProxyTest.php
| checks that every entry is a valid range.
|
| bootstrap/app.php reads this file directly, because the config repository is not loaded yet at that point.
*/

return [
    'proxies' => [
        // IPv4
        '173.245.48.0/20',
        '103.21.244.0/22',
        '103.22.200.0/22',
        '103.31.4.0/22',
        '141.101.64.0/18',
        '108.162.192.0/18',
        '190.93.240.0/20',
        '188.114.96.0/20',
        '197.234.240.0/22',
        '198.41.128.0/17',
        '162.158.0.0/15',
        '104.16.0.0/13',
        '104.24.0.0/14',
        '172.64.0.0/13',
        '131.0.72.0/22',
        // IPv6
        '2400:cb00::/32',
        '2606:4700::/32',
        '2803:f800::/32',
        '2405:b500::/32',
        '2405:8100::/32',
        '2a06:98c0::/29',
        '2c0f:f248::/32',
    ],
];
