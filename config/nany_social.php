<?php

/*
| Nany Social, as the public site describes and prices it (/nany-social/): posting plans and the dashboard address.
| The dashboard charges from its own pricing file: a price changed here must be changed there too (and the other
| way round). Face Branding, the mobile app, has its own block in config/face_branding.php; both use one account.
*/

$app = rtrim((string) env('NANY_SOCIAL_APP_URL', 'https://social.nanybot.com'), '/');

$posting = [
    'Post text written for you',
    'A weekly plan of what to say',
    'Calendar and results in one place',
];
$more = ['Miss a day? We post for you', 'AI assistant for your posts'];
$team = 'Your team and your other tools';

return [
    'app_url' => $app,

    // Header, footer and meta data of this app's pages (resources/views/components/app-site/layout.blade.php).
    'page' => [
        'name' => 'Nany Social',
        'tagline' => null,
        'path' => '/nany-social/',
        'pricing_route' => 'nany-social.pricing',
        'docs' => '/docs/nany-social',
        'sign_in' => $app.'/auth',
        'button' => ['label' => 'Start free', 'href' => $app.'/auth'],
    ],

    // Plans that post. Free is not listed: it does not post (its 3 edited videos are offered by the page's buttons).
    'posting_plans' => [
        ['key' => 'PLAN_1', 'name' => 'Once a day', 'big' => '30', 'unit' => 'posts per month', 'sub' => '(1 per day)', 'price' => '$5', 'lines' => ['5 platforms', ...$posting]],
        ['key' => 'PLAN_2', 'name' => 'Twice a day', 'big' => '60', 'unit' => 'posts per month', 'sub' => '(2 per day)', 'price' => '$10', 'lines' => ['10 platforms', ...$posting, ...$more]],
        ['key' => 'PLAN_3', 'name' => '5 times a day', 'big' => '150', 'unit' => 'posts per month', 'sub' => '(5 per day)', 'price' => '$15', 'lines' => ['All platforms', ...$posting, ...$more, $team]],
    ],
];
