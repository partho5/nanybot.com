<?php

/*
| Face Branding, the mobile app that records and edits (landing pages: /face-branding/). Its plans are charged by the
| dashboard from its own pricing file: a price changed here must be changed there too (and the other way round).
| Posting plans and the dashboard address are in config/nany_social.php (both apps use one account).
*/

$play = 'https://play.google.com/store/apps/details?id=com.jovoc.facecampresentationrecorder';

$posting = [
    'Post text written for you',
    'A weekly plan of what to say',
    'Calendar and results in one place',
];
$more = ['Miss a day? We post for you', 'AI assistant for your posts'];
$team = 'Your team and your other tools';
// The video plans also list what the mobile app does; the posting plans are used on the website alone.
$video = [
    'Made in our mobile app, Face Branding', 'All of AI editing', 'Subtitles in every edited video', 'Posting included', '150 posts per month (5 per day)',
    ...$posting, 'Draw on slides, change your background', 'Recording, video editor, all sizes', ...$more, $team,
];

return [
    // Header, footer and meta data of this app's pages (resources/views/components/app-site/layout.blade.php).
    'page' => [
        'name' => 'Face Branding',
        'tagline' => 'The Nany Social mobile app',
        'path' => '/face-branding/',
        'pricing_route' => 'face-branding.pricing',
        'docs' => '/docs/face-branding',
        'sign_in' => null,
        'button' => ['label' => 'Install the app', 'href' => $play],
    ],

    'play_url' => $play,

    // Plan keys are the dashboard's: a card's button opens its billing page on that plan.
    'video_plans' => [
        ['key' => 'PLAN_4', 'name' => 'Once a week', 'big' => '4', 'unit' => 'videos a month', 'price' => '$39', 'lines' => $video],
        ['key' => 'PLAN_5', 'name' => 'Twice a week', 'big' => '8', 'unit' => 'videos a month', 'price' => '$69', 'lines' => $video],
        ['key' => 'PLAN_6', 'name' => '3 times a week', 'big' => '15', 'unit' => 'videos a month', 'price' => '$120', 'lines' => $video, 'recommended' => true],
        ['key' => 'PLAN_7', 'name' => 'Every day', 'big' => '30', 'unit' => 'videos a month', 'price' => '$210', 'lines' => $video],
    ],

    'teams' => ['key' => 'PLAN_8', 'name' => 'Teams', 'videos' => '100 videos a month', 'price' => '$500'],

    'single_video_price' => '$10',
];
