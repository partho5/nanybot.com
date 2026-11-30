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
 * Local-only sample docs for checking the public UI. Not in DatabaseSeeder:
 * run it by hand with `php artisan db:seed --class=DocsDemoSeeder`.
 * Pages are written through DocPageWriter, so bodies, TOCs and the page cache are built the normal way.
 */
class DocsDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            $this->command?->warn('DocsDemoSeeder runs only in the local environment. Skipped.');

            return;
        }

        $writer = app(DocPageWriter::class);

        foreach ($this->products() as $spec) {
            $product = DocProduct::firstOrCreate(
                ['slug' => $spec['slug']],
                [
                    'name' => $spec['name'],
                    'description' => $spec['description'],
                    'intro' => $spec['intro'],
                    'version' => $spec['version'],
                    'is_visible' => true,
                    'position' => ((int) DocProduct::query()->max('position')) + 1,
                ],
            );

            if ($product->categories()->exists() || $product->pages()->exists()) {
                $this->command?->line("{$product->name}: already has docs, skipped.");

                continue;
            }

            DB::transaction(function () use ($writer, $product, $spec): void {
                foreach ($spec['categories'] as $categoryIndex => $categorySpec) {
                    $category = DocCategory::query()->create([
                        'doc_product_id' => $product->id,
                        'name' => $categorySpec['name'],
                        'slug' => $categorySpec['slug'],
                        'description' => $categorySpec['description'],
                        'position' => $categoryIndex + 1,
                    ]);

                    foreach ($categorySpec['pages'] as $pageIndex => $page) {
                        $writer->save(new DocPage, [
                            'doc_category_id' => $category->id,
                            'title' => $page['title'],
                            'slug' => $page['slug'],
                            'body' => $page['body'],
                            'status' => ($page['draft'] ?? false) ? DocPageStatus::Draft : DocPageStatus::Published,
                            'show_on_home' => (bool) ($page['home'] ?? false),
                            'position' => $pageIndex + 1,
                        ]);
                    }
                }
            });

            $this->command?->info(sprintf(
                '%s: %d categories, %d pages created.',
                $product->name,
                $product->categories()->count(),
                $product->pages()->count(),
            ));
        }
    }

    /** @return list<array<string, mixed>> */
    private function products(): array
    {
        return [
            [
                'name' => 'Nany Social',
                'slug' => 'nany-social',
                'description' => 'Plan, schedule and publish posts across your social accounts from one place.',
                'intro' => 'Connect your accounts, plan a week of posts and see how each one performs. These guides cover setup, daily use and the details behind the calendar.',
                'version' => '1.0.0',
                'categories' => [
                    [
                        'name' => 'Getting Started',
                        'slug' => 'getting-started',
                        'description' => 'Set up your workspace and publish your first post.',
                        'pages' => [
                            [
                                'title' => 'Sign up and set up',
                                'slug' => 'sign-up-and-setup',
                                'home' => true,
                                'body' => <<<'HTML'
                                    <p>Nany Social runs in your browser, so there is nothing to download. Create an account, confirm your email address and open the dashboard.</p>
                                    <h2>Set up your workspace</h2>
                                    <p>Your workspace holds your accounts, posts and team. Give it a name your team will recognise, then choose the time zone your calendar should use.</p>
                                    <ol>
                                    <li>Open <strong>Settings</strong> and choose <strong>Workspace</strong>.</li>
                                    <li>Enter a name and a time zone.</li>
                                    <li>Save. The change applies to every account in the workspace.</li>
                                    </ol>
                                    <p>You can change these settings at any time. Scheduled posts keep their local times.</p>
                                    HTML,
                            ],
                            [
                                'title' => 'Connect your accounts',
                                'slug' => 'connect-accounts',
                                'home' => true,
                                'body' => <<<'HTML'
                                    <p>Connect each social account once. Nany Social asks the network for permission to publish on your behalf and never sees your password.</p>
                                    <h2>Adding an account</h2>
                                    <p>Open <strong>Accounts</strong> and choose the network. You will be sent to its sign-in page. After you approve access, the account appears in the list with its avatar.</p>
                                    <h2>Removing an account</h2>
                                    <p>Disconnecting an account stops new posts from going to it. Posts already published stay where they are. Scheduled posts for that account move to drafts so you can reassign them.</p>
                                    <blockquote><p>If an account shows a warning, reconnect it. This usually happens after a password change on the network.</p></blockquote>
                                    HTML,
                            ],
                            [
                                'title' => 'Publish your first post',
                                'slug' => 'first-post',
                                'body' => <<<'HTML'
                                    <p>Open the composer from the calendar or press <strong>N</strong>. Write your post, pick one or more accounts, then choose <strong>Publish now</strong> or a time.</p>
                                    <h2>Check the preview</h2>
                                    <p>The preview shows how the post will look on each network. Long text and oversized images are flagged before you schedule.</p>
                                    <h2>Watch it go out</h2>
                                    <p>Once published, the post shows a green status on the calendar and its link is available in the post details.</p>
                                    HTML,
                            ],
                        ],
                    ],
                    [
                        'name' => 'Guides',
                        'slug' => 'guides',
                        'description' => 'Longer walkthroughs for scheduling, reporting and team work.',
                        'pages' => [
                            [
                                'title' => 'Scheduling and the calendar',
                                'slug' => 'scheduling-calendar',
                                'body' => <<<'HTML'
                                    <p>The calendar is where most of your planning happens. Every post you schedule appears on it, grouped by day, and you can drag a draft to a new date when the plan changes.</p>
                                    <p>This guide covers the calendar views, how time zones work and the settings that affect when a post goes out. Read it once before you schedule your first batch.</p>
                                    <h2>Calendar views</h2>
                                    <p>The calendar opens in week view. Switch to month view to see the whole plan at a glance, or to list view to read every post in order.</p>
                                    <p>Each post shows its account avatar, the first line of text and a status dot. Grey is a draft, blue is scheduled and green has been published.</p>
                                    <ul>
                                    <li><strong>Week</strong>: the default, with a time slot for each hour.</li>
                                    <li><strong>Month</strong>: the whole plan at a glance.</li>
                                    <li><strong>List</strong>: every post in date order, with filters for account and status.</li>
                                    </ul>
                                    <div data-type="youtube" data-video-id="aqz-KE-bpKQ"><iframe src="https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ" title="Scheduling walkthrough" loading="lazy"></iframe></div>
                                    <h2>Creating a scheduled post</h2>
                                    <p>Click an empty slot, or press <code>N</code>, to open the composer. Write the post, attach media, pick the accounts it should go to and choose a time.</p>
                                    <figure><img src="https://placehold.co/1200x700/f4f4f5/a1a1aa?text=Screenshot" alt="The post composer with two accounts selected"><figcaption>The composer: choose accounts, a time and any media.</figcaption></figure>
                                    <p>A post can target several accounts at once. Each account gets its own copy, so you can adjust the wording for each network before you schedule it.</p>
                                    <blockquote><p>A post set for a slot that is already taken is never dropped. It moves to the next free slot, and the calendar shows a warning.</p></blockquote>
                                    <h3>Choosing the right time</h3>
                                    <p>The best time depends on when your audience is online. The insights page shows the hours that worked best for each account over the last 90 days.</p>
                                    <p>Times are shown in your profile's time zone. Change it under Settings, then Time zone, and every scheduled post keeps its local time.</p>
                                    <h2>Recurring posts</h2>
                                    <p>Use a recurring post for content that repeats, such as a weekly tip or a monthly recap. Set the interval, the days and an end date, then review the first occurrence before you turn it on.</p>
                                    <ol>
                                    <li>Open a draft and choose <em>Repeat</em>.</li>
                                    <li>Pick a frequency and the days of the week.</li>
                                    <li>Set an end date or a number of occurrences.</li>
                                    <li>Save. Each occurrence appears on the calendar as its own item.</li>
                                    </ol>
                                    <h2>Time zones and daylight saving</h2>
                                    <p>Nany Social stores every scheduled time in UTC and converts it for display. A post set for 09:00 on the day the clocks change still goes out at 09:00 local time.</p>
                                    <table>
                                    <thead><tr><th>Setting</th><th>Where</th><th>Effect</th></tr></thead>
                                    <tbody>
                                    <tr><td>Profile time zone</td><td>Settings</td><td>Times shown in the calendar and composer</td></tr>
                                    <tr><td>Account time zone</td><td>Account settings</td><td>Default for posts to that account</td></tr>
                                    <tr><td>Week start</td><td>Calendar</td><td>Monday or Sunday</td></tr>
                                    </tbody>
                                    </table>
                                    <h2>Importing a batch from a spreadsheet</h2>
                                    <p>If your content lives in a spreadsheet, export it as CSV and import the file. Each row becomes one draft, and nothing is scheduled until you review it.</p>
                                    <p>The first line must be the header. Times use ISO 8601 with a Z at the end for UTC.</p>
                                    <pre><code class="language-bash">head -n 3 posts.csv
                                    account,text,publish_at
                                    main,"Our new guide is live",2026-12-01T09:00:00Z</code></pre>
                                    <h2>Troubleshooting</h2>
                                    <p>Most scheduling problems come down to an account that needs reconnecting, or a time zone that is not what you expected. Check those two things first.</p>
                                    <h3>Why a post moved</h3>
                                    <p>A post moves to the next free slot when two posts land on the same minute for the same account. The calendar shows the change in amber, and the original time is kept in the post history.</p>
                                    <h3>Missed or failed posts</h3>
                                    <p>A post can fail if the network rejects the content, usually because of a file size or a blocked link. Open the post, read the error and edit it. Failed posts stay in the calendar until you act on them.</p>
                                    HTML,
                            ],
                            [
                                'title' => 'Reporting and insights',
                                'slug' => 'reporting',
                                'body' => <<<'HTML'
                                    <p>The insights page shows how each post performed: reach, engagement and clicks. Numbers refresh once a day.</p>
                                    <h2>Reading the charts</h2>
                                    <p>Use the date range at the top to compare two periods. Each line is one account, and hovering over a point shows the exact figures.</p>
                                    <ul>
                                    <li><strong>Reach</strong>: people who saw the post.</li>
                                    <li><strong>Engagement</strong>: likes, comments and shares.</li>
                                    <li><strong>Clicks</strong>: taps on links in the post.</li>
                                    </ul>
                                    <h2>Exporting data</h2>
                                    <p>Export any view as CSV from the menu in the top right. Exports include the date range and filters you chose.</p>
                                    HTML,
                            ],
                            [
                                'title' => 'Team roles and permissions',
                                'slug' => 'team-roles',
                                'body' => <<<'HTML'
                                    <p>A workspace can have several members. Each member has one role, and the role decides what they can see and do.</p>
                                    <h2>Roles</h2>
                                    <table>
                                    <thead><tr><th>Role</th><th>Can do</th></tr></thead>
                                    <tbody>
                                    <tr><td>Owner</td><td>Everything, including billing and deleting the workspace</td></tr>
                                    <tr><td>Admin</td><td>Manage accounts and members, publish any post</td></tr>
                                    <tr><td>Editor</td><td>Write and schedule posts, but not publish without approval</td></tr>
                                    <tr><td>Viewer</td><td>Read the calendar and insights</td></tr>
                                    </tbody>
                                    </table>
                                    <h2>Inviting a member</h2>
                                    <p>Open <strong>Team</strong>, enter the email address and choose a role. The invitation expires after seven days.</p>
                                    HTML,
                            ],
                            [
                                'title' => 'Upcoming features',
                                'slug' => 'upcoming-features',
                                'draft' => true,
                                'body' => <<<'HTML'
                                    <p>This page lists features that are being built. It is a draft and is not visible to readers.</p>
                                    <h2>In progress</h2>
                                    <ul>
                                    <li>Bulk import from a spreadsheet</li>
                                    <li>Approval steps for editors</li>
                                    </ul>
                                    HTML,
                            ],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'AI Laptop Solver',
                'slug' => 'ai-laptop-solver',
                'description' => 'Describe a laptop problem or paste an error message and get step-by-step fixes.',
                'intro' => 'Diagnose slow performance, Wi-Fi drops, overheating and crashes. These guides explain how the solver works and how to get the most from it.',
                'version' => '1.0.0',
                'categories' => [
                    [
                        'name' => 'Getting Started',
                        'slug' => 'getting-started',
                        'description' => 'Run your first diagnosis and learn how to read the result.',
                        'pages' => [
                            [
                                'title' => 'Quick start',
                                'slug' => 'quick-start',
                                'home' => true,
                                'body' => <<<'HTML'
                                    <p>The solver asks a few questions about your laptop and the problem, then gives you steps to try in order. Most issues take under ten minutes to work through.</p>
                                    <h2>What you need</h2>
                                    <ul>
                                    <li>The laptop's make and model</li>
                                    <li>The operating system and its version</li>
                                    <li>A short description of the problem, or the error message</li>
                                    </ul>
                                    <h2>Run your first diagnosis</h2>
                                    <ol>
                                    <li>Open the solver and choose <strong>New diagnosis</strong>.</li>
                                    <li>Enter the model and operating system.</li>
                                    <li>Describe the problem in your own words.</li>
                                    <li>Follow the first step and tell the solver what happened.</li>
                                    </ol>
                                    HTML,
                            ],
                            [
                                'title' => 'Describe your problem',
                                'slug' => 'describe-problem',
                                'home' => true,
                                'body' => <<<'HTML'
                                    <p>A clear description gets a better answer. Say what you were doing, when the problem started and what changed beforehand.</p>
                                    <h2>Good examples</h2>
                                    <blockquote><p>The fan gets loud after ten minutes of video calls, and the bottom of the case is hot. It started after the last system update.</p></blockquote>
                                    <h2>Paste error messages as they are</h2>
                                    <p>Copy the exact text of an error, including any codes. The solver recognises common messages and skips the guesswork.</p>
                                    HTML,
                            ],
                            [
                                'title' => 'Understand the results',
                                'slug' => 'understand-results',
                                'body' => <<<'HTML'
                                    <p>Each diagnosis ends with a summary: the likely cause, how confident the solver is and the steps it recommends.</p>
                                    <h2>Confidence levels</h2>
                                    <ul>
                                    <li><strong>High</strong>: the symptoms match one known cause.</li>
                                    <li><strong>Medium</strong>: several causes are possible. Work through the steps in order.</li>
                                    <li><strong>Low</strong>: more information is needed. Add details and run it again.</li>
                                    </ul>
                                    <h2>Saving a result</h2>
                                    <p>Results are saved to your history. Open a past diagnosis to continue from where you stopped.</p>
                                    HTML,
                            ],
                        ],
                    ],
                    [
                        'name' => 'Guides',
                        'slug' => 'guides',
                        'description' => 'Step-by-step fixes for the most common laptop problems.',
                        'pages' => [
                            [
                                'title' => 'Diagnosing slow performance',
                                'slug' => 'slow-performance',
                                'body' => <<<'HTML'
                                    <p>A laptop that has become slow rarely fails all at once. The cause is usually one of a few things: too many programs starting at boot, a nearly full drive, heat that makes the processor slow itself down, or memory used up by a single app. This guide walks through each check in the order the solver runs them.</p>
                                    <p>Set aside about fifteen minutes. You do not need any special tools, and nothing here deletes files or changes system settings unless you choose to.</p>
                                    <h2>What the solver checks</h2>
                                    <p>The solver looks at four things: startup load, free disk space, temperature and memory. It asks you for the answers it cannot measure itself, such as how old the laptop is and when the slowdown started.</p>
                                    <p>Each check gives a result of ok, watch or act. You can work through the checks in any order, but the first two are the quickest to fix.</p>
                                    <h2>Before you start</h2>
                                    <ol>
                                    <li>Save your open work and close any programs you do not need.</li>
                                    <li>Connect the laptop to its charger. Some checks run slower on battery.</li>
                                    <li>Restart once, then wait five minutes before you begin. This clears temporary load from the boot.</li>
                                    </ol>
                                    <div data-type="youtube" data-video-id="aqz-KE-bpKQ"><iframe src="https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ" title="Checking a slow laptop" loading="lazy"></iframe></div>
                                    <h2>Step 1: Check startup programs</h2>
                                    <p>Many programs start with the laptop and keep running in the background. Each one takes a little memory and processor time, and together they can make the first minutes after login feel sluggish.</p>
                                    <p>On Windows, open Task Manager and choose the Startup tab. Disable anything you do not recognise or do not need at login. On Linux or macOS, the terminal shows the processes that use the most memory:</p>
                                    <pre><code class="language-bash"># Linux: the ten processes using the most memory
                                    ps aux --sort=-%mem | head -n 11</code></pre>
                                    <p>Make one change at a time, then restart. That way you will know which change made the difference.</p>
                                    <h2>Step 2: Check free disk space</h2>
                                    <p>A drive that is nearly full slows down everything, including the system's own swap and update work. Keep at least a fifth of the drive free if you can.</p>
                                    <table>
                                    <thead><tr><th>Free space</th><th>What it means</th></tr></thead>
                                    <tbody>
                                    <tr><td>Above 20%</td><td>Healthy</td></tr>
                                    <tr><td>10 to 20%</td><td>Clear downloads and caches soon</td></tr>
                                    <tr><td>Below 10%</td><td>Free space now: the system slows down when the drive is full</td></tr>
                                    </tbody>
                                    </table>
                                    <figure><img src="https://placehold.co/1200x700/f4f4f5/a1a1aa?text=Screenshot" alt="Disk usage view with a low free-space warning"><figcaption>The disk view: act when free space drops below 10%.</figcaption></figure>
                                    <p>The solver recommends clearing downloads and old installers first. They are the safest things to remove and often free the most space.</p>
                                    <h2>Step 3: Check for overheating</h2>
                                    <p>When the processor reaches its temperature limit, it reduces its speed to cool down. This is called throttling, and it feels as if the laptop has suddenly slowed.</p>
                                    <p>The solver asks how hot the base and keyboard feel after ten minutes of use. Warm is normal. Hot enough to be uncomfortable points to a cooling problem.</p>
                                    <h3>Signs of thermal throttling</h3>
                                    <ul>
                                    <li>The fan is loud even when the screen is idle.</li>
                                    <li>Video plays smoothly for a few minutes, then stutters.</li>
                                    <li>The same task is quick when the laptop is cold and slow when it is warm.</li>
                                    </ul>
                                    <p>If these signs match, follow the overheating guide before you do anything else.</p>
                                    <h2>Step 4: Review memory use</h2>
                                    <p>Memory is where the laptop keeps the programs it is actively using. When it runs out, the system moves data to the drive, which is much slower.</p>
                                    <p>Open the memory column in Task Manager or Activity Monitor and look for one app that uses far more than the rest. Browsers with many tabs open are a common cause. Closing the tabs you are not using usually fixes it.</p>
                                    <blockquote><p>If your laptop has 4 GB of memory and you use several heavy apps at once, the slowdown is often the memory, not the processor.</p></blockquote>
                                    <h2>When to get it repaired</h2>
                                    <p>Some problems need a technician. The solver says so if it finds a failing drive, a swollen battery or a fan that has stopped.</p>
                                    <p>Back up your files before you visit a shop. Most repairs do not touch the data, but a backup protects you if something goes wrong.</p>
                                    <h2>Reading the solver's report</h2>
                                    <p>At the end of the diagnosis, the report lists each check with its result and the steps you can try next.</p>
                                    <ul>
                                    <li><strong>Ok</strong>: nothing to do for this check.</li>
                                    <li><strong>Watch</strong>: a change you can make now, with no risk.</li>
                                    <li><strong>Act</strong>: the fix is likely to help. Try it first.</li>
                                    </ul>
                                    <p>Run the diagnosis again after your changes. A new report shows whether the results improved.</p>
                                    HTML,
                            ],
                            [
                                'title' => 'Wi-Fi and network issues',
                                'slug' => 'wifi-network',
                                'body' => <<<'HTML'
                                    <p>Dropped connections and slow Wi-Fi often have a simple cause. Start with the router, then check the laptop.</p>
                                    <h2>Check the basics</h2>
                                    <ol>
                                    <li>Restart the router and wait two minutes.</li>
                                    <li>Move closer to the router, or check for walls and metal objects in the way.</li>
                                    <li>Forget the network on the laptop and reconnect.</li>
                                    </ol>
                                    <h2>Update the Wi-Fi driver</h2>
                                    <p>Open Device Manager, expand Network adapters and update the wireless driver. Use the laptop maker's support site if the system copy is out of date.</p>
                                    <h2>When it is not the Wi-Fi</h2>
                                    <p>If a wired Ethernet connection also fails, the problem is probably the cable, the port or the network itself.</p>
                                    HTML,
                            ],
                            [
                                'title' => 'Overheating and fans',
                                'slug' => 'overheating',
                                'body' => <<<'HTML'
                                    <p>A fan that runs constantly is usually cooling a laptop that is working hard or has blocked vents.</p>
                                    <h2>Clear the vents</h2>
                                    <p>Dust builds up around the intake grille. Use a can of compressed air in short bursts, and keep the laptop on a hard surface.</p>
                                    <h2>Check what is using the processor</h2>
                                    <p>Background tasks can keep the processor busy. Open Task Manager (Windows) or Activity Monitor (macOS) and sort by CPU.</p>
                                    <blockquote><p>Stop and power off if the laptop smells of burning, or if the case is too hot to hold for more than a few seconds.</p></blockquote>
                                    HTML,
                            ],
                            [
                                'title' => 'Battery health',
                                'slug' => 'battery-health',
                                'draft' => true,
                                'body' => <<<'HTML'
                                    <p>Battery health guidance is being written. This draft is not published.</p>
                                    HTML,
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }
}
