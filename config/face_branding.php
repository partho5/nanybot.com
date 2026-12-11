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
        'tagline' => null,
        'path' => '/face-branding/',
        'pricing_route' => 'face-branding.pricing',
        'docs' => '/docs/face-branding',
        'sign_in' => null,
        'mobile_app_link' => true,
        'button' => ['label' => 'Install the app', 'href' => $play],
    ],

    // This app's own words for the shared landing and pricing views (resources/views/app-site-*.blade.php). It sells only
    // Face Branding: the other service is named once, in the answer to "Which account do I use?".
    'copy' => [
        'seo' => [
            'title' => 'Face Branding: the face your future customers keep seeing',
            'description' => 'An online presence framework for service providers. Talk for 2 minutes a day. We write the script, edit the video with AI, add captions and schedule it on 30+ platforms.',
            'pricing_title' => 'Face Branding prices: 4 to 30 edited videos a month',
            'pricing_description' => 'Monthly plans from $39 for 4 AI-edited videos, with scheduling and posting included. One video is $10. Teams plan and agency service available.',
        ],
        'opening' => [
            'eyebrow' => 'Online presence framework for service providers',
            'headline' => 'Make your potential customers',
            'accent' => 'choose you over your competitors.',
            'text' => 'Being online is simple. Staying online with videos for years is costly, so most people stop. We cut that cost sharply, in time and in money.',
            'lead' => ['bold' => 'Your job: talk for 2 minutes. Our job: everything else,', 'rest' => ' so your customers keep seeing your face until they trust you.'],
            'buttons' => [
                'primary' => ['label' => 'Install the app: 3 edited videos free', 'href' => $play],
                'secondary' => ['label' => 'See plans', 'href' => '#prices'],
            ],
            'visual' => true,
        ],
        // Each section: heading, then paragraphs, formula, list, cards and signature, when present.
        'sections' => [
            [
                'id' => 'steps',
                'heading' => 'One app instead of many tools.',
                'paragraphs' => ['You do not need a script writer, a video editor and a posting tool. Face Branding does each step for you, in the order of a working day.'],
                'numbered' => true,
                'cards' => [
                    ['A script for every video', 'It is written for one goal: to convince one group of your audience.'],
                    ['A practice version', 'Rehearse the same script before you record.'],
                    ['A camera made for this', 'Record yourself. Slide through your points and draw on the screen while you explain your service.'],
                    ['A new background', 'Your own background replaces the room behind you.'],
                    ['AI editing', 'The most costly and slow step is done for you.'],
                    ['Every size', 'Each video is made in 9:16, 1:1 and 4:5, so it fits all social media.'],
                    ['Captions', 'A caption or description for each post, with hashtags where they fit.'],
                    ['Scheduled posting', 'Your posts publish by themselves on 30+ platforms. This last step is free.'],
                ],
            ],
            [
                'id' => 'why',
                'heading' => 'Trust comes from a face people keep seeing.',
                'paragraphs' => [
                    'People trust faces they know. They know the faces they see often. Psychologists call this the mere-exposure effect. The more often people see a face, the more they like it and trust it. It is one of the most tested findings in psychology.',
                    'Trust is what makes people buy. 81% say they must be able to trust a brand before they buy from it (Edelman Trust Barometer).',
                    'So the strategy is one word: consistency. Social media rewards it too. Post regularly, and it shows you to more people. Stop, and it forgets you.',
                    'A personal brand does not come from one great video. It comes from being seen, day after day. Consistency works best when every video does three things.',
                ],
                'cards' => [
                    ['Answers one question', 'Choose a question your customers ask. Then you are known for one thing.'],
                    ['Gives one useful tip', 'Give it for free. People buy from the person who helped them.'],
                    ['Shows the real you', 'Do not make a perfect ad. Real builds trust.'],
                ],
            ],
            [
                'id' => 'stop',
                'heading' => 'Why almost everyone stops.',
                'paragraphs' => ['The strategy does not fail. Keeping it up takes hours, every week. Face Branding removes each reason to stop.'],
                'cards' => [
                    ['I do not know what to say.', 'The content plan writes your next videos, script included.'],
                    ['I am nervous on camera.', 'The Practice screen lets you rehearse your script before you record.'],
                    ['I have no time to edit.', 'AI editing does it for you.'],
                    ['Sizes, captions and posting take too long.', 'Every size, caption and post is done for you, on 30+ platforms, on schedule.'],
                ],
            ],
            [
                'id' => 'founder',
                'panel' => true,
                'heading' => 'Why I built this.',
                'paragraphs' => [
                    'In the last 2 years, polished AI videos have stopped building trust. People now trust service providers who show their real face.',
                ],
                'formula' => 'Your real face + one clear topic, every day.',
                'paragraphs_after' => [
                    'But it only works if you keep doing it. Most of my clients could not. Editing and posting took too much time, so they stopped.',
                    'So I built this app. You talk. It does the rest, so people do not forget your face.',
                ],
                'signature' => 'Protim, founder',
            ],
        ],
        'prices' => [
            'title' => 'How many videos do you want each month?',
            'note' => 'Scheduling and posting are included. You do not need any other plan.',
        ],
        'faq_title' => 'Before you start',
        'faq' => [
            ['Is Face Branding a video tool?', 'No. It helps people see your face often, so they know you and trust you. Recording, editing and posting are the steps that make this easy.'],
            ['I am not good on camera.', 'Practise first. The app shows your lines one step at a time, and you can record again for free.'],
            ['Which account do I use?', 'You sign in with a Nany Social account. It is free to create.'],
            ['What is one video?', 'Up to 3 minutes of recording. A longer recording counts once for every started 3 minutes, and you see the count before the edit starts.'],
            ['What if I do not use all my videos?', 'Videos you do not use carry over for one month.'],
            ['What happens if an edit fails?', 'An edit that fails, or that you cancel, gives its videos back.'],
            ['How do I connect my accounts?', 'You connect each platform with the keys of your own developer app, so your channels stay under your control. Our browser extension guides you through it step by step.'],
            ['Can I leave?', 'Cancel any time. Your plan runs to the end of the paid month, and every video you have stays usable until its own date.'],
        ],
        'closing' => [
            'title' => 'Talk for 2 minutes today. We do the rest.',
            'button' => ['label' => 'Install the app: 3 edited videos free', 'href' => $play],
        ],
        'pricing_page' => [
            'title' => 'Face Branding prices',
            'text' => 'All prices are in US dollars, per month. Install the app and start with 3 edited videos free.',
            'link' => ['label' => 'How videos are counted', 'href' => '/docs/nany-social/how-videos-are-counted'],
        ],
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
