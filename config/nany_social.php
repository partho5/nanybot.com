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
$video = ['All of AI editing', 'Subtitles in every edited video', 'Posting included', '150 posts per month', ...$all];

return [
    'app_url' => $app,

    // Plan keys are the dashboard's: a card's button opens its billing page on that plan.
    'video_plans' => [
        ['key' => 'PLAN_4', 'name' => 'Once a week', 'big' => '4', 'unit' => 'videos a month', 'price' => '$39', 'lines' => $video],
        ['key' => 'PLAN_5', 'name' => 'Twice a week', 'big' => '8', 'unit' => 'videos a month', 'price' => '$69', 'lines' => $video],
        ['key' => 'PLAN_6', 'name' => '3 times a week', 'big' => '15', 'unit' => 'videos a month', 'price' => '$120', 'lines' => $video, 'recommended' => true],
        ['key' => 'PLAN_7', 'name' => 'Every day', 'big' => '30', 'unit' => 'videos a month', 'price' => '$210', 'lines' => $video],
    ],

    'posting_plans' => [
        ['key' => null, 'name' => 'Free', 'big' => 'Unlimited', 'unit' => 'recording', 'price' => '$0', 'lines' => [
            'Recording, video editor, all sizes',
            'Draw on slides, change your background (3 recordings each)',
            '3 edited videos, once',
        ]],
        ['key' => 'PLAN_1', 'name' => 'Once a day', 'big' => '5', 'unit' => 'platforms', 'price' => '$10', 'lines' => ['30 posts per month', ...$posting]],
        ['key' => 'PLAN_2', 'name' => 'Twice a day', 'big' => '10', 'unit' => 'platforms', 'price' => '$20', 'lines' => ['60 posts per month', ...$posting, ...$more]],
        ['key' => 'PLAN_3', 'name' => '5 times a day', 'big' => 'All', 'unit' => 'platforms', 'price' => '$30', 'lines' => ['150 posts per month', ...$all]],
    ],

    'teams' => ['key' => 'PLAN_8', 'name' => 'Teams', 'videos' => '100 videos a month', 'price' => '$500'],

    'single_video_price' => '$10',
];
