<?php

namespace Tests\Feature\Docs;

use App\Enums\SoftwareCategory;
use App\Models\DocCategory;
use App\Models\DocPage;
use App\Models\DocProduct;
use App\Models\User;
use App\Services\Docs\DocPageWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ParsesHtml;
use Tests\TestCase;

class DocsSeoTest extends TestCase
{
    use ParsesHtml, RefreshDatabase;

    private DocProduct $product;

    private DocCategory $first;

    private DocCategory $second;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->product = DocProduct::factory()->visible()->create([
            'name' => 'Nany Social',
            'slug' => 'nany-social',
            'description' => 'Schedule posts for every network.',
            'position' => 1,
        ]);
        $this->second = DocCategory::factory()->for($this->product, 'product')->create(['name' => 'Second', 'slug' => 'second', 'position' => 2]);
        $this->first = DocCategory::factory()->for($this->product, 'product')->create(['name' => 'First', 'slug' => 'first', 'position' => 1]);
    }

    private function page(DocCategory $category, string $title, int $position, bool $published = true, array $extra = []): DocPage
    {
        $factory = DocPage::factory()->for($category, 'category');

        return ($published ? $factory->published() : $factory)->create([
            'title' => $title,
            'slug' => str($title)->slug()->toString(),
            'position' => $position,
            ...$extra,
        ]);
    }

    // ---- Markdown ---------------------------------------------------------------------------

    public function test_markdown_copy_has_title_product_line_lead_and_body(): void
    {
        $page = $this->page($this->first, 'Install', 1, extra: [
            'lead' => 'Set up Nany Social.',
            'body_html' => '<h2 id="steps">Steps</h2><p>Run the <strong>installer</strong>.</p>',
        ]);

        $response = $this->get("/docs/nany-social/{$page->slug}.md")->assertOk();

        $this->assertStringStartsWith('text/markdown', $response->headers->get('Content-Type'));
        $md = $response->getContent();
        $this->assertStringStartsWith("# Install\n\nProduct: Nany Social · ".$this->product->url()."\n\nSet up Nany Social.\n\n", $md);
        $this->assertStringContainsString('## Steps', $md);
        $this->assertStringContainsString('Run the **installer**.', $md);
    }

    // ---- Lead shown only when it adds something ---------------------------------------------

    private function savedPage(array $data): DocPage
    {
        return app(DocPageWriter::class)->save(new DocPage, [
            'doc_category_id' => $this->first->id,
            'title' => 'Install',
            'status' => 'published',
            ...$data,
        ]);
    }

    public function test_auto_filled_lead_appears_once_on_the_page_and_in_the_markdown(): void
    {
        $text = 'Nany Social installs in a minute: download the installer, run it, and sign in with your account.';
        // A heading before the paragraph: the auto-filled lead is the first paragraph, not the first text.
        $page = $this->savedPage(['body' => "<h2>Before you start</h2><p>{$text}</p><p>Second paragraph here.</p>"]);

        $this->assertSame($text, $page->lead);
        $this->assertFalse($page->leadIsSeparate());

        $html = $this->get("/docs/nany-social/{$page->slug}")->assertOk()->getContent();
        // Visible text only: the meta description and JSON-LD legitimately repeat it.
        $this->assertSame(1, substr_count($html, ">{$text}</p>"));
        $this->assertSame(0, substr_count($html, 'text-lg text-zinc-500'));

        $md = $this->get("/docs/nany-social/{$page->slug}.md")->assertOk()->getContent();
        $this->assertSame(1, substr_count($md, $text));
    }

    public function test_long_auto_filled_lead_cut_with_an_ellipsis_is_still_a_duplicate(): void
    {
        $text = str_repeat('Install the app and sign in. ', 12);
        $page = $this->savedPage(['body' => "<p>{$text}</p>"]);

        $this->assertStringEndsWith('…', $page->lead);
        $this->assertFalse($page->leadIsSeparate());

        $html = $this->get("/docs/nany-social/{$page->slug}")->assertOk()->getContent();
        $this->assertSame(0, substr_count($html, 'text-lg text-zinc-500'));
    }

    public function test_hand_written_lead_appears_on_the_page_and_in_the_markdown(): void
    {
        $page = $this->savedPage([
            'lead' => 'Get Nany Social running on your PC.',
            'body' => '<p>Download the installer, run it, and sign in with your account to begin.</p>',
        ]);

        $this->assertTrue($page->leadIsSeparate());

        $html = $this->get("/docs/nany-social/{$page->slug}")->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, '>Get Nany Social running on your PC.</p>'));
        $this->assertSame(1, substr_count($html, 'text-lg text-zinc-500'));

        $md = $this->get("/docs/nany-social/{$page->slug}.md")->assertOk()->getContent();
        $this->assertSame(1, substr_count($md, 'Get Nany Social running on your PC.'));
    }

    public function test_llms_full_prints_an_auto_filled_lead_once_and_a_written_one(): void
    {
        $text = 'Nany Social installs in a minute: download the installer, run it, and sign in with your account.';
        $this->savedPage(['title' => 'Auto', 'body' => "<p>{$text}</p>"]);
        $this->savedPage(['title' => 'Written', 'lead' => 'A written lead.', 'body' => '<p>Something quite different in the body of this page.</p>']);

        $full = $this->get('/docs/nany-social/llms-full.txt')->assertOk()->getContent();

        $this->assertSame(1, substr_count($full, $text));
        $this->assertSame(1, substr_count($full, 'A written lead.'));
    }

    public function test_markdown_is_not_found_for_drafts_hidden_products_and_other_products(): void
    {
        $draft = $this->page($this->first, 'Secret', 1, published: false);
        $live = $this->page($this->first, 'Live', 2);

        $this->get("/docs/nany-social/{$draft->slug}.md")->assertNotFound();

        $other = DocProduct::factory()->visible()->create(['slug' => 'other']);
        $this->get("/docs/other/{$live->slug}.md")->assertNotFound();

        $this->product->update(['is_visible' => false]);
        $this->get("/docs/nany-social/{$live->slug}.md")->assertNotFound();
        $this->assertNotNull($other);
    }

    public function test_page_head_links_the_markdown_copy_and_loads_no_google_fonts(): void
    {
        $page = $this->page($this->first, 'Install', 1);

        $html = $this->get("/docs/nany-social/{$page->slug}")->assertOk()->getContent();

        $this->assertSame(
            route('docs.page.markdown', [$this->product, $page]),
            $this->attr($html, "//link[@rel='alternate'][@type='text/markdown']", 'href'),
        );
        $this->assertStringNotContainsString('fonts.googleapis.com', $html);
        $this->assertStringNotContainsString('fonts.gstatic.com', $html);
    }

    public function test_every_docs_page_type_is_free_of_google_fonts(): void
    {
        $this->page($this->first, 'Install', 1);

        foreach (['/docs', '/docs/nany-social', '/docs/nany-social/search?q=install'] as $path) {
            $this->assertStringNotContainsString('googleapis', $this->get($path)->assertOk()->getContent());
        }
    }

    public function test_admin_preview_has_no_markdown_alternate(): void
    {
        $draft = $this->page($this->first, 'Draft', 1, published: false);

        $html = $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.docs.pages.preview', $draft))->assertOk()->getContent();

        $this->assertNull($this->attr($html, "//link[@rel='alternate'][@type='text/markdown']", 'href'));
    }

    // ---- llms-full.txt ----------------------------------------------------------------------

    public function test_llms_full_lists_published_pages_in_sidebar_order(): void
    {
        $this->page($this->second, 'Later Page', 1, extra: ['body_html' => '<p>Later body.</p>']);
        $this->page($this->first, 'Second In First', 2, extra: ['body_html' => '<p>Two body.</p>']);
        $this->page($this->first, 'First In First', 1, extra: ['lead' => 'Lead line.', 'body_html' => '<p>One body.</p>']);
        $this->page($this->first, 'Draft One', 3, published: false, extra: ['body_html' => '<p>Never shown.</p>']);

        $response = $this->get('/docs/nany-social/llms-full.txt')->assertOk();

        $this->assertStringStartsWith('text/plain; charset=utf-8', $response->headers->get('Content-Type'));
        $txt = $response->getContent();

        $this->assertStringStartsWith("# Nany Social Docs\n\nSchedule posts for every network.\n", $txt);
        $this->assertStringContainsString("## First In First\n\nSource: ".route('docs.page', [$this->product, 'first-in-first'])."\n\nLead line.\n\nOne body.", $txt);

        $positions = array_map(fn (string $t) => strpos($txt, "## {$t}"), ['First In First', 'Second In First', 'Later Page']);
        $this->assertSame($positions, collect($positions)->sort()->values()->all());
        $this->assertStringNotContainsString('Draft One', $txt);
        $this->assertStringNotContainsString('Never shown', $txt);
    }

    public function test_llms_full_is_not_found_for_hidden_or_unknown_products(): void
    {
        $this->product->update(['is_visible' => false]);

        $this->get('/docs/nany-social/llms-full.txt')->assertNotFound();
        $this->get('/docs/nope/llms-full.txt')->assertNotFound();
    }

    public function test_llms_txt_links_markdown_urls_and_the_full_file(): void
    {
        $page = $this->page($this->first, 'Install', 1);

        $llms = $this->get('/llms.txt')->assertOk()->getContent();

        $this->assertStringContainsString('('.route('docs.page.markdown', [$this->product, $page]).')', $llms);
        $this->assertStringNotContainsString('('.$page->url().')', $llms);
        $this->assertStringContainsString(route('docs.llms-full', $this->product), $llms);
    }

    // ---- JSON-LD ----------------------------------------------------------------------------

    public function test_product_home_has_software_application_with_set_facts_only(): void
    {
        $this->product->update([
            'website_url' => '/nany-social/',
            'application_category' => 'SocialNetworkingApplication',
            'operating_system' => null,
        ]);
        $install = $this->page($this->first, 'Install', 1);
        $this->page($this->first, 'Draft', 2, published: false);

        $html = $this->get('/docs/nany-social')->assertOk()->getContent();
        $app = $this->jsonLdOfType($html, 'SoftwareApplication')[0];

        $this->assertSame($this->product->url().'#software', $app['@id']);
        $this->assertSame('Nany Social', $app['name']);
        $this->assertSame('Schedule posts for every network.', $app['description']);
        $this->assertSame(url('/nany-social/'), $app['url']);
        $this->assertSame('SocialNetworkingApplication', $app['applicationCategory']);
        $this->assertArrayNotHasKey('operatingSystem', $app);
        $this->assertSame(['@id' => rtrim(config('app.url'), '/').'/#organization'], $app['publisher']);

        $collection = $this->jsonLdOfType($html, 'CollectionPage')[0];
        $this->assertSame(['@id' => $this->product->url().'#software'], $collection['about']);
        $this->assertSame(
            [['@type' => 'ListItem', 'position' => 1, 'name' => 'Install', 'url' => $install->url()]],
            $collection['mainEntity']['itemListElement'],
        );
    }

    public function test_product_home_software_application_omits_all_empty_optional_facts(): void
    {
        $html = $this->get('/docs/nany-social')->assertOk()->getContent();
        $app = $this->jsonLdOfType($html, 'SoftwareApplication')[0];

        foreach (['url', 'applicationCategory', 'operatingSystem'] as $key) {
            $this->assertArrayNotHasKey($key, $app);
        }
    }

    public function test_absolute_website_url_is_kept_as_given_and_operating_system_is_included(): void
    {
        $this->product->update(['website_url' => 'https://example.com/app', 'operating_system' => 'Windows 10, Windows 11']);

        $app = $this->jsonLdOfType($this->get('/docs/nany-social')->getContent(), 'SoftwareApplication')[0];

        $this->assertSame('https://example.com/app', $app['url']);
        $this->assertSame('Windows 10, Windows 11', $app['operatingSystem']);
    }

    public function test_tech_article_points_at_the_product_and_has_a_word_count(): void
    {
        $page = $this->page($this->first, 'Install', 1, extra: ['word_count' => 321]);

        $article = $this->jsonLdOfType($this->get("/docs/nany-social/{$page->slug}")->getContent(), 'TechArticle')[0];

        $this->assertSame(
            ['@type' => 'SoftwareApplication', '@id' => $this->product->url().'#software', 'name' => 'Nany Social'],
            $article['about'],
        );
        $this->assertSame(321, $article['wordCount']);
    }

    // ---- Description ------------------------------------------------------------------------

    public function test_long_description_is_cut_at_a_word_boundary(): void
    {
        $lead = str_repeat('wordy ', 40);
        $page = $this->page($this->first, 'Install', 1, extra: ['lead' => $lead.'end']);

        $description = $this->meta($this->get("/docs/nany-social/{$page->slug}")->getContent(), 'description');

        $this->assertLessThanOrEqual(160, mb_strlen($description));
        $this->assertStringEndsWith('wordy…', $description);
        $this->assertSame('', trim(str_replace('wordy', '', rtrim($description, '…')), " \n"));
    }

    public function test_short_description_is_untouched_and_one_long_word_is_hard_cut(): void
    {
        $short = $this->page($this->first, 'Short', 1, extra: ['lead' => 'A short lead.']);
        $long = $this->page($this->first, 'Long', 2, extra: ['lead' => str_repeat('a', 300)]);

        $this->assertSame('A short lead.', $this->meta($this->get("/docs/nany-social/{$short->slug}")->getContent(), 'description'));
        $this->assertSame(str_repeat('a', 159).'…', $this->meta($this->get("/docs/nany-social/{$long->slug}")->getContent(), 'description'));
    }

    // ---- Validation -------------------------------------------------------------------------

    /** @param  array<string, mixed>  $extra */
    private function storeProduct(array $extra)
    {
        return $this->actingAs(User::factory()->admin()->create())
            ->postJson('/admin/docs/products', ['name' => 'Facts Product', ...$extra]);
    }

    public function test_product_facts_are_optional(): void
    {
        $this->storeProduct([])->assertRedirect();

        $product = DocProduct::query()->where('name', 'Facts Product')->sole();
        $this->assertNull($product->website_url);
        $this->assertNull($product->application_category);
        $this->assertNull($product->operating_system);
    }

    public function test_product_facts_are_saved(): void
    {
        $this->storeProduct([
            'website_url' => '/ai-laptop-solver/',
            'application_category' => SoftwareCategory::Utilities->value,
            'operating_system' => 'Windows 10, Windows 11',
        ])->assertRedirect();

        $product = DocProduct::query()->where('name', 'Facts Product')->sole();
        $this->assertSame('/ai-laptop-solver/', $product->website_url);
        $this->assertSame('UtilitiesApplication', $product->application_category);
        $this->assertSame('Windows 10, Windows 11', $product->operating_system);
    }

    public function test_bad_website_url_is_rejected(): void
    {
        foreach (['ftp://example.com', 'example.com', '//evil.com', 'javascript:alert(1)', '/has space'] as $bad) {
            $this->storeProduct(['website_url' => $bad])->assertJsonValidationErrors('website_url');
        }

        $this->storeProduct(['website_url' => 'https://example.com/x'])->assertRedirect();
    }

    public function test_unknown_category_and_long_operating_system_are_rejected(): void
    {
        $this->storeProduct(['application_category' => 'NotACategory'])->assertJsonValidationErrors('application_category');
        $this->storeProduct(['operating_system' => str_repeat('x', 121)])->assertJsonValidationErrors('operating_system');
    }

    public function test_admin_index_exposes_the_facts_and_the_category_options(): void
    {
        $this->product->update(['website_url' => '/x/', 'application_category' => 'UtilitiesApplication', 'operating_system' => 'Windows 11']);

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/docs')
            ->assertInertia(fn ($page) => $page
                ->where('products.0.website_url', '/x/')
                ->where('products.0.application_category', 'UtilitiesApplication')
                ->where('products.0.operating_system', 'Windows 11')
                ->has('softwareCategories', count(SoftwareCategory::cases()))
                ->where('softwareCategories.0', ['value' => 'BusinessApplication', 'label' => 'Business']));
    }
}
