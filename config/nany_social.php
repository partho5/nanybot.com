<?php

/*
| Nany Social, as the public site describes and prices it (/nany-social/). The dashboard charges from its own pricing
| file: a price changed here must be changed there too (and the other way round).
*/

$app = rtrim((string) env('NANY_SOCIAL_APP_URL', 'https://social.nanybot.com'), '/');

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
    'app_url' => $app,
    // Face Branding, the mobile app that records and edits.
    'phone_app_url' => 'https://play.google.com/store/apps/details?id=com.jovoc.facecampresentationrecorder',

    // Plan keys are the dashboard's: a card's button opens its billing page on that plan.
    'video_plans' => [
        ['key' => 'PLAN_4', 'name' => 'Once a week', 'big' => '4', 'unit' => 'videos a month', 'price' => '$39', 'lines' => $video],
        ['key' => 'PLAN_5', 'name' => 'Twice a week', 'big' => '8', 'unit' => 'videos a month', 'price' => '$69', 'lines' => $video],
        ['key' => 'PLAN_6', 'name' => '3 times a week', 'big' => '15', 'unit' => 'videos a month', 'price' => '$120', 'lines' => $video, 'recommended' => true],
        ['key' => 'PLAN_7', 'name' => 'Every day', 'big' => '30', 'unit' => 'videos a month', 'price' => '$210', 'lines' => $video],
    ],

    // Plans that post. Free is not listed: it does not post (its 3 edited videos are offered by the page's buttons).
    'posting_plans' => [
        ['key' => 'PLAN_1', 'name' => 'Once a day', 'big' => '30', 'unit' => 'posts per month', 'sub' => '(1 per day)', 'price' => '$5', 'lines' => ['5 platforms', ...$posting]],
        ['key' => 'PLAN_2', 'name' => 'Twice a day', 'big' => '60', 'unit' => 'posts per month', 'sub' => '(2 per day)', 'price' => '$10', 'lines' => ['10 platforms', ...$posting, ...$more]],
        ['key' => 'PLAN_3', 'name' => '5 times a day', 'big' => '150', 'unit' => 'posts per month', 'sub' => '(5 per day)', 'price' => '$15', 'lines' => ['All platforms', ...$posting, ...$more, $team]],
    ],

    'teams' => ['key' => 'PLAN_8', 'name' => 'Teams', 'videos' => '100 videos a month', 'price' => '$500'],

    'single_video_price' => '$10',
];
