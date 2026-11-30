<?php

namespace Tests\Feature\Docs;

use App\Models\DocCategory;
use App\Models\DocPage;
use App\Models\DocProduct;
use App\Services\Docs\DocPageWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ParsesHtml;
use Tests\TestCase;

class DocsPublicTest extends TestCase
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
            'intro' => 'Everything about scheduling.',
            'version' => '1.2.0',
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

    /** Text of a node, whitespace collapsed. */
    private function text(string $html, string $query): string
    {
        $node = $this->dom($html)->query($query)->item(0);

        return $node ? trim(preg_replace('/\s+/', ' ', $node->textContent)) : '';
    }

    public function test_hub_lists_only_visible_products(): void
    {
        DocProduct::factory()->create(['name' => 'Hidden Helper', 'slug' => 'hidden-helper', 'is_visible' => false]);

        $html = $this->get('/docs')->assertOk()->getContent();

        $this->assertStringContainsString('Nany Social', $html);
        $this->assertStringNotContainsString('Hidden Helper', $html);
        $this->assertStringContainsString(route('docs.product', $this->product), $html);
    }

    public function test_hub_shows_an_empty_state_without_products(): void
    {
        DocProduct::query()->update(['is_visible' => false]);

        $this->get('/docs')->assertOk()->assertSee('No documentation yet');
    }

    public function test_product_home_renders_its_sections(): void
    {
        $this->page($this->first, 'Install', 1, extra: ['show_on_home' => true, 'lead' => 'Set it up.']);
        $this->page($this->second, 'Members', 1);

        $html = $this->get('/docs/nany-social')->assertOk()->getContent();

        $this->assertStringContainsString('Start here', $html);
        $this->assertStringContainsString('Recently updated', $html);
        $this->assertStringContainsString('Still need help?', $html);
        $this->assertStringContainsString(route('contact'), $html);
        $this->assertStringContainsString('Set it up.', $html);
        $this->assertStringContainsString('Everything about scheduling.', $html);
    }

    public function test_product_home_collapses_long_categories(): void
    {
        foreach (range(1, 7) as $i) {
            $this->page($this->first, "Long page {$i}", $i);
        }

        $html = $this->get('/docs/nany-social')->assertOk()->getContent();

        $this->assertStringContainsString('View all 7', $html);
        $this->assertSame(1, $this->dom($html)->query("//main//details[.//a[contains(., 'Long page 7')]]")->length);
    }

    public function test_hidden_product_is_not_found_on_any_docs_url(): void
    {
        $hidden = DocProduct::factory()->create(['slug' => 'hidden-one', 'is_visible' => false]);
        $category = DocCategory::factory()->for($hidden, 'product')->create(['slug' => 'cat']);
        $this->page($category, 'Secret', 1);

        $this->get('/docs/hidden-one')->assertNotFound();
        $this->get('/docs/hidden-one/search?q=secret')->assertNotFound();
        $this->get('/docs/hidden-one/secret')->assertNotFound();
    }

    public function test_unknown_product_is_not_found(): void
    {
        $this->get('/docs/no-such-product')->assertNotFound();
    }

    public function test_draft_page_is_not_found(): void
    {
        $this->page($this->first, 'Draft guide', 1, published: false);

        $this->get('/docs/nany-social/draft-guide')->assertNotFound();
    }

    public function test_page_from_another_product_is_not_found(): void
    {
        $other = DocProduct::factory()->visible()->create(['slug' => 'ai-laptop-solver']);
        $otherCategory = DocCategory::factory()->for($other, 'product')->create(['slug' => 'cat']);
        $this->page($otherCategory, 'Installation', 1);

        // Same slug exists in both products; the scoped binding must stay inside the URL's product.
        $this->get('/docs/nany-social/installation')->assertNotFound();
        $this->get('/docs/ai-laptop-solver/installation')->assertOk();
    }

    public function test_page_renders_breadcrumbs_sidebar_order_and_active_link(): void
    {
        $this->page($this->first, 'Install', 1);
        $configure = $this->page($this->first, 'Configure', 2);
        $this->page($this->first, 'Secret draft', 3, published: false);
        $this->page($this->second, 'Projects', 1);
        $this->page($this->second, 'Members', 2);

        $html = $this->get("/docs/nany-social/{$configure->slug}")->assertOk()->getContent();
        $xpath = $this->dom($html);

        $this->assertSame('Docs / Nany Social / First / Configure', $this->text($html, "//nav[@aria-label='Breadcrumb']"));

        // Categories by position, then pages by position; drafts are left out.
        $links = [];
        foreach ($xpath->query('//div[@data-group]//a') as $a) {
            $links[] = trim($a->textContent);
        }
        $this->assertSame(['Install', 'Configure', 'Projects', 'Members'], $links);
        $this->assertSame(['First', 'Second'], array_map('trim', array_map(
            fn ($b) => $b->textContent,
            iterator_to_array($xpath->query('//div[@data-group]/button'))
        )));

        // The current page is the only active link, and its group is the only open one.
        $current = $xpath->query("//div[@data-group]//a[@aria-current='page']");
        $this->assertSame(1, $current->length);
        $this->assertSame(route('docs.page', [$this->product, $configure]), $current->item(0)->getAttribute('href'));
        $this->assertStringContainsString('active', $current->item(0)->getAttribute('class'));
        // Lists sit in an animated panel; a closed list is inert (not focusable, not read out) rather than hidden.
        $this->assertSame(1, $xpath->query("//div[@data-group][@data-open='true']//ul[contains(@class,'group-list')][not(@inert)]")->length);
        $this->assertSame(1, $xpath->query("//div[@data-group][@data-open='false']//ul[contains(@class,'group-list')][@inert]")->length);
    }

    public function test_previous_and_next_follow_the_sidebar_order(): void
    {
        $this->page($this->first, 'Install', 1);
        $configure = $this->page($this->first, 'Configure', 2);
        $this->page($this->second, 'Projects', 1);

        $html = $this->get("/docs/nany-social/{$configure->slug}")->assertOk()->getContent();

        $this->assertSame('← Install', $this->text($html, "//nav[@aria-label='Previous and next pages']/a[1]"));
    }

    public function test_first_and_last_pages_have_one_neighbour(): void
    {
        $install = $this->page($this->first, 'Install', 1);
        $this->page($this->second, 'Projects', 1);

        $html = $this->get("/docs/nany-social/{$install->slug}")->assertOk()->getContent();

        $this->assertStringNotContainsString('&larr;', $html);
        $this->assertStringContainsString('Projects &rarr;', $html);
    }

    public function test_page_shows_lead_last_updated_and_version(): void
    {
        $page = $this->page($this->first, 'Install', 1, extra: ['lead' => 'Set it up in minutes.']);

        $html = $this->get("/docs/nany-social/{$page->slug}")->assertOk()->getContent();

        $this->assertStringContainsString('Set it up in minutes.', $html);
        $this->assertStringContainsString('Last updated', $html);
        $this->assertStringContainsString('Version 1.2.0', $html);
    }

    public function test_version_label_is_hidden_when_null(): void
    {
        $this->product->update(['version' => null]);
        $page = $this->page($this->first, 'Install', 1);

        $html = $this->get("/docs/nany-social/{$page->slug}")->assertOk()->getContent();

        $this->assertStringNotContainsString('Version ', $html);
    }

    public function test_product_switcher_lists_other_visible_products_only(): void
    {
        DocProduct::factory()->visible()->create(['name' => 'AI Laptop Solver', 'slug' => 'ai-laptop-solver']);
        DocProduct::factory()->create(['name' => 'Secret Tool', 'slug' => 'secret-tool']);
        $page = $this->page($this->first, 'Install', 1);

        $html = $this->get("/docs/nany-social/{$page->slug}")->assertOk()->getContent();
        $switcher = $this->dom($html)->query('//details[.//summary]')->item(0)?->textContent ?? '';

        $this->assertStringContainsString('AI Laptop Solver', $switcher);
        $this->assertStringContainsString('All docs', $switcher);
        $this->assertStringNotContainsString('Secret Tool', $switcher);
        $this->assertStringNotContainsString('Nany Social', $switcher);
    }

    public function test_long_page_gets_a_table_of_contents(): void
    {
        $page = app(DocPageWriter::class)->save(new DocPage, [
            'doc_category_id' => $this->first->id,
            'title' => 'Scheduling',
            'body' => '<h2>Overview</h2><p>First.</p><h2>Limits</h2><p>Second.</p><h3>Daily</h3><p>Third.</p>',
            'status' => 'published',
        ]);

        $html = $this->get("/docs/nany-social/{$page->slug}")->assertOk()->getContent();
        $xpath = $this->dom($html);

        $this->assertSame(1, $xpath->query("//aside[.//p[contains(., 'On this page')]]")->length);
        $this->assertSame(1, $xpath->query("//details[.//summary[contains(., 'On this page')]]")->length);
        $this->assertSame(1, $xpath->query("//h2[@id='overview']")->length);
    }

    public function test_page_has_seo_title_canonical_and_schema(): void
    {
        $page = $this->page($this->first, 'Install', 1, extra: ['meta_description' => 'How to install it.']);
        $url = route('docs.page', [$this->product, $page]);

        $html = $this->get("/docs/nany-social/{$page->slug}")->assertOk()->getContent();

        $this->assertSame('Install · Nany Social Docs | '.config('blog.name'), $this->text($html, '//title'));
        $this->assertSame('How to install it.', $this->meta($html, 'description'));
        $this->assertSame('index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1', $this->meta($html, 'robots'));
        $this->assertSame($url, $this->attr($html, "//link[@rel='canonical']", 'href'));

        $types = [];
        $crumbs = [];
        foreach ($this->jsonLdBlocks($html) as $block) {
            foreach ($block['@graph'] as $node) {
                $types[] = $node['@type'];
                if ($node['@type'] === 'BreadcrumbList') {
                    $crumbs = array_column($node['itemListElement'], 'name');
                }
            }
        }

        $this->assertContains('TechArticle', $types);
        $this->assertSame(['Home', 'Docs', 'Nany Social', 'Install'], $crumbs);
    }

    public function test_description_falls_back_to_the_body_text(): void
    {
        $page = $this->page($this->first, 'Install', 1, extra: ['body_html' => '<p>Plain body text &amp; more.</p>']);

        $html = $this->get("/docs/nany-social/{$page->slug}")->assertOk()->getContent();

        $this->assertSame('Plain body text & more.', $this->meta($html, 'description'));
    }

    public function test_search_page_is_noindex(): void
    {
        $this->get('/docs/nany-social/search?q=install')->assertOk();
        $html = $this->get('/docs/nany-social/search?q=install')->getContent();

        $this->assertSame('noindex, follow', $this->meta($html, 'robots'));
    }

    public function test_hub_and_product_home_are_indexable(): void
    {
        $this->assertSame('index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1', $this->meta($this->get('/docs')->getContent(), 'robots'));
        $this->assertSame('index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1', $this->meta($this->get('/docs/nany-social')->getContent(), 'robots'));
    }
}
