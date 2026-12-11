<?php

/*
| Nany Social, as the public site describes and prices it (/nany-social/): posting plans, the dashboard address and
| the words of its pages. The dashboard charges from its own pricing file: a price changed here must be changed there
| too (and the other way round). Face Branding, the mobile app, has its own block in config/face_branding.php; both
| use one account.
*/

$app = rtrim((string) env('NANY_SOCIAL_APP_URL', 'https://social.nanybot.com'), '/');

$posting = [
    'Post text written for you',
    'A weekly plan of what to say',
    'Calendar and results in one place',
];
$more = ['Miss a day? We post for you', 'AI assistant for your posts'];
$team = 'Your team and your other tools';

// Plans that post. Free is not listed: it does not post.
$plans = [
    ['key' => 'PLAN_1', 'name' => 'Once a day', 'big' => '30', 'unit' => 'posts per month', 'sub' => '(1 per day)', 'price' => '$5', 'lines' => ['5 platforms', ...$posting]],
    ['key' => 'PLAN_2', 'name' => 'Twice a day', 'big' => '60', 'unit' => 'posts per month', 'sub' => '(2 per day)', 'price' => '$10', 'lines' => ['10 platforms', ...$posting, ...$more]],
    ['key' => 'PLAN_3', 'name' => '5 times a day', 'big' => '150', 'unit' => 'posts per month', 'sub' => '(5 per day)', 'price' => '$15', 'lines' => ['All platforms', ...$posting, ...$more, $team]],
];

// The plans' numbers in words, for the page titles and descriptions: they follow the plans above.
$lowest = '$'.min(array_map(fn (array $plan) => (int) ltrim($plan['price'], '$'), $plans));
$counts = implode(', ', array_map(fn (array $plan) => $plan['big'].' posts for '.$plan['price'], $plans));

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
        'button' => ['label' => 'Start posting', 'href' => $app.'/auth'],
        'mobile_app_link' => false,
    ],

    'posting_plans' => $plans,

    // This app's own words for the shared landing and pricing views (resources/views/app-site-*.blade.php). It sells only
    // posting from the website: the other service is named once, in the answer to "Can you make videos for me?".
    'copy' => [
        'seo' => [
            'title' => 'Nany Social: post to all your social media, on schedule',
            'description' => 'Nany Social tells you what to post each week, writes the post text with you and schedules it to all your social media from one calendar. Plans from '.$lowest.' a month.',
            'pricing_title' => 'Nany Social prices: posting plans from '.$lowest.' a month',
            'pricing_description' => 'Monthly plans to post to your social media from the website: '.$counts.'. Cancel any time.',
        ],
        'opening' => [
            'eyebrow' => 'For content you already have',
            'headline' => 'Post to all your social media,',
            'accent' => 'on schedule, from one place.',
            'text' => 'Staying visible means posting often. Nany Social tells you what to post each week, writes the post text with you, and schedules it to all your social media from one calendar.',
            'buttons' => [
                'primary' => ['label' => 'Start posting: from '.$lowest.' a month', 'href' => $app.'/auth'],
                'secondary' => ['label' => 'See plans', 'href' => '#prices'],
            ],
            'visual' => false,
        ],
        'sections' => [
            [
                'id' => 'steps',
                'heading' => 'Posting is easy to plan and hard to keep doing.',
                'paragraphs' => ['You know you should post often. Then each post needs an idea, text, a time and an upload to each app. A busy week passes, and nothing goes out. Nany Social does the work around the post.'],
                'numbered' => true,
                'cards' => [
                    ['Know what to post', 'A weekly plan tells you what to say. You do not start from an empty page.'],
                    ['Write the post', 'The post text is written with you, with help from an AI assistant on the bigger plans.'],
                    ['Schedule and see results', 'Pick the time. Your calendar shows what goes out, and your results come back to one place.'],
                ],
            ],
            [
                'id' => 'yours',
                'panel' => true,
                'heading' => 'Use the content you already have.',
                'paragraphs' => [
                    'Add your own pictures and videos. Write the post, choose the day and time, and Nany Social posts it to your accounts.',
                    'On the Twice a day and 5 times a day plans, a day you miss is posted for you too.',
                ],
            ],
        ],
        'prices' => [
            'title' => 'How often do you want to post?',
            'note' => 'You use the website in any browser. You install nothing.',
        ],
        'faq_title' => 'Before you start',
        'faq' => [
            ['What does Nany Social do?', 'It tells you what to post each week and writes the post text with you. Then it posts to your accounts at the time you choose, and shows your results in one place.'],
            ['Do I need to install anything?', 'No. Nany Social works on the website, in any browser.'],
            ['How do I connect my accounts?', 'You connect each platform with the keys of your own developer app, so your channels stay under your control. Our browser extension guides you through it step by step.'],
            ['Can you make videos for me?', 'Yes, with Face Branding, our mobile app. It edits your videos and posts them, and scheduling is free.', ['text' => 'Face Branding', 'href' => '/face-branding/']],
            ['Can I leave?', 'Cancel any time. Your plan runs to the end of the paid month.'],
        ],
        'closing' => [
            'title' => 'Your next post could go out today.',
            'button' => ['label' => 'Start posting: from '.$lowest.' a month', 'href' => $app.'/auth'],
        ],
        'pricing_page' => [
            'title' => 'Nany Social prices',
            'text' => 'All prices are in US dollars, per month. Every plan posts from the website.',
            'link' => ['label' => 'Read the docs', 'href' => '/docs/nany-social'],
        ],
    ],
];
