<?php

namespace Database\Seeders;

use App\Enums\DocPageStatus;
use App\Models\DocCategory;
use App\Models\DocPage;
use App\Models\DocProduct;
use App\Services\Docs\DocPageWriter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * The first Nany Social docs (/docs/nany-social). Run once: `php artisan db:seed --class=NanySocialDocsSeeder --force`.
 * A product that already has pages is left alone: from then on the pages are edited in /admin/docs.
 */
class NanySocialDocsSeeder extends Seeder
{
    public function run(): void
    {
        $writer = app(DocPageWriter::class);

        $product = DocProduct::firstOrCreate(['slug' => 'nany-social'], [
            'name' => 'Nany Social',
            'description' => 'Get your videos edited, subtitled and posted to your social accounts.',
            'intro' => 'How to set up Nany Social, connect your accounts, publish, and how videos are counted.',
            'version' => '1.0',
            'website_url' => '/nany-social/',
            'is_visible' => true,
            'position' => ((int) DocProduct::query()->max('position')) + 1,
        ]);

        if ($product->pages()->exists()) {
            $this->command?->line('Nany Social already has docs, skipped.');

            return;
        }

        DB::transaction(function () use ($writer, $product): void {
            foreach ($this->categories() as $categoryIndex => [$name, $slug, $description, $pages]) {
                $category = DocCategory::query()->firstOrCreate(
                    ['doc_product_id' => $product->id, 'slug' => $slug],
                    ['name' => $name, 'description' => $description, 'position' => $categoryIndex + 1],
                );

                foreach ($pages as $pageIndex => [$title, $pageSlug, $body]) {
                    $writer->save(new DocPage, [
                        'doc_product_id' => $product->id,
                        'doc_category_id' => $category->id,
                        'title' => $title,
                        'slug' => $pageSlug,
                        'body' => $body,
                        'status' => DocPageStatus::Published,
                        'show_on_home' => $categoryIndex === 0 || $pageSlug === 'how-videos-are-counted',
                        'position' => $pageIndex + 1,
                    ]);
                }
            }
        });

        $this->command?->info('Nany Social docs created.');
    }

    /** @return list<array{0: string, 1: string, 2: string, 3: list<array{0: string, 1: string, 2: string}>}> */
    private function categories(): array
    {
        return [
            ['Getting started', 'getting-started', 'Sign up, connect your accounts and publish.', [
                ['Sign up', 'sign-up', <<<'HTML'
                    <p>Nany Social runs in your browser at <a href="https://social.nanybot.com/auth">social.nanybot.com</a>. There is nothing to install for posting.</p>
                    <h2>Create your account</h2>
                    <ol>
                    <li>Open <a href="https://social.nanybot.com/auth">the sign-in page</a> and create an account.</li>
                    <li>You start on the Free plan, with 3 AI-edited videos you can use once. They never expire.</li>
                    <li>To record and AI edit videos, install <a href="https://play.google.com/store/apps/details?id=com.jovoc.facecampresentationrecorder">Face Branding</a>, the Nany Social mobile app, and sign in with the same account. See <a href="https://nanybot.com/docs/face-branding">its docs</a>.</li>
                    </ol>
                    HTML],
                ['Connect your accounts', 'connect-accounts', <<<'HTML'
                    <p>Nany Social publishes through your own developer app on each platform. You add that app's keys once per workspace.</p>
                    <h2>Add the keys</h2>
                    <ol>
                    <li>Open <strong>Settings</strong>, then <strong>App credentials</strong>.</li>
                    <li>Open the platform and copy the callback URL shown there into your app on the platform.</li>
                    <li>Paste your app's keys and save.</li>
                    </ol>
                    <h2>Connect the account</h2>
                    <p>Open the calendar, choose to add a channel and pick the platform. You sign in on the platform's own page.</p>
                    <h2>Help with the keys</h2>
                    <p>The <a href="https://social.nanybot.com/extension/social-connector">Nany Social browser extension</a> guides you through creating the developer app on the platform.</p>
                    HTML],
                ['Publish your first post', 'first-post', <<<'HTML'
                    <ol>
                    <li>Open the calendar and click the time you want.</li>
                    <li>Choose the accounts, write the text and add your video or picture.</li>
                    <li>Choose to publish now or to schedule it.</li>
                    </ol>
                    <p>The calendar shows what is scheduled and what has been published.</p>
                    HTML],
            ]],
            ['Plans and videos', 'plans-and-videos', 'How videos are counted, kept and priced.', [
                ['How videos are counted', 'how-videos-are-counted', <<<'HTML'
                    <p>Every plan and every balance counts in videos. See <a href="https://nanybot.com/nany-social/pricing">the plans and prices</a>.</p>
                    <h2>Levels</h2>
                    <p>How much one edit uses depends on the level you choose. Advanced uses 1 video, Standard uses 0.8 and Basic uses 0.7.</p>
                    <h2>One video</h2>
                    <p>One video is up to 3 minutes of recording. A longer recording counts once for every started 3 minutes. You see how many videos a recording counts as before the edit starts.</p>
                    <h2>Keeping your videos</h2>
                    <p>Videos you do not use carry over for 1 month. The videos that expire soonest are used first. A video you buy on its own stays usable for 90 days.</p>
                    <h2>When an edit fails</h2>
                    <p>An edit that fails or that you cancel gives its videos back. Running the same level again on the same recording is free. Choosing another level counts as a new edit.</p>
                    <h2>Cancelling</h2>
                    <p>You can cancel any time. Your plan runs to the end of the paid month, and every video you have stays usable until its own date.</p>
                    <h2>When prices change</h2>
                    <p>You pay the lower of the price you signed up at and the price today. A lower price reaches everyone. A higher price reaches only new sign-ups. The same goes for the number of videos: you get the higher of the number you signed up for and the number today.</p>
                    <h2>Free</h2>
                    <p>Recording, the face camera, slides, the video editor and every size are free, always. The pen, the drawing board, website slides, YouTube slides and background replace are free for 3 recordings each. You get 3 AI-edited videos free, once. They never expire.</p>
                    HTML],
            ]],
        ];
    }
}
