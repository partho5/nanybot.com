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
    'Draw on slides, change your background',
    'Recording, video editor, all sizes',
];
$more = ['Miss a day? We post for you', 'AI assistant for your posts'];
$all = [...$posting, ...$more, 'Your team and your other tools'];
$video = ['All of AI editing', 'Subtitles in every edited video', 'Posting included', '150 posts per month (5 per day)', ...$all];

return [
    'app_url' => $app,

    // Plan keys are the dashboard's: a card's button opens its billing page on that plan.
    'video_plans' => [
        ['key' => 'PLAN_4', 'name' => 'Once a week', 'big' => '4', 'unit' => 'videos a month', 'price' => '$39', 'lines' => $video],
        ['key' => 'PLAN_5', 'name' => 'Twice a week', 'big' => '8', 'unit' => 'videos a month', 'price' => '$69', 'lines' => $video],
        ['key' => 'PLAN_6', 'name' => '3 times a week', 'big' => '15', 'unit' => 'videos a month', 'price' => '$120', 'lines' => $video, 'recommended' => true],
        ['key' => 'PLAN_7', 'name' => 'Every day', 'big' => '30', 'unit' => 'videos a month', 'price' => '$210', 'lines' => $video],
    ],

    // The big number is what grows with the price (posts), so Free never looks larger than a paid plan.
    'posting_plans' => [
        ['key' => null, 'name' => 'Free', 'big' => '3', 'unit' => 'edited videos, once', 'price' => '$0', 'lines' => [
            'Unlimited recording',
            'Video editor, all sizes',
            'Draw on slides, change your background (3 recordings each)',
        ]],
        ['key' => 'PLAN_1', 'name' => 'Once a day', 'big' => '30', 'unit' => 'posts per month', 'sub' => '(1 per day)', 'price' => '$10', 'lines' => ['5 platforms', ...$posting]],
        ['key' => 'PLAN_2', 'name' => 'Twice a day', 'big' => '60', 'unit' => 'posts per month', 'sub' => '(2 per day)', 'price' => '$20', 'lines' => ['10 platforms', ...$posting, ...$more]],
        ['key' => 'PLAN_3', 'name' => '5 times a day', 'big' => '150', 'unit' => 'posts per month', 'sub' => '(5 per day)', 'price' => '$30', 'lines' => ['All platforms', ...$all]],
    ],

    'teams' => ['key' => 'PLAN_8', 'name' => 'Teams', 'videos' => '100 videos a month', 'price' => '$500'],

    'single_video_price' => '$10',
];
