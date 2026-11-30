<?php

namespace Tests\Feature\Docs;

use App\Models\DocCategory;
use App\Models\DocPage;
use App\Models\DocProduct;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocsDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    private DocProduct $product;

    private DocPage $install;

    protected function setUp(): void
    {
        parent::setUp();

        $this->product = DocProduct::factory()->visible()->create([
            'name' => 'Nany Social',
            'slug' => 'nany-social',
            'description' => 'Schedule posts for every network.',
            'position' => 1,
        ]);

        $category = DocCategory::factory()->for($this->product, 'product')->create(['name' => 'Start', 'slug' => 'start', 'position' => 1]);

        $this->install = DocPage::factory()->published()->for($category, 'category')->create([
            'title' => 'Install',
            'slug' => 'install',
            'lead' => "Set it up\n   quickly.",
            'position' => 1,
        ]);

        DocPage::factory()->for($category, 'category')->create(['title' => 'Secret Draft', 'slug' => 'secret-draft', 'position' => 2]);

        $hidden = DocProduct::factory()->create(['name' => 'Hidden Helper', 'slug' => 'hidden-helper']);
        $hiddenCategory = DocCategory::factory()->for($hidden, 'product')->create(['name' => 'Hidden', 'slug' => 'hidden']);
        DocPage::factory()->published()->for($hiddenCategory, 'category')->create(['title' => 'Hidden Page', 'slug' => 'hidden-page']);
    }

    private function markdownUrl(DocPage $page): string
    {
        return route('docs.page.markdown', [$this->product, $page]);
    }

    /** @return array<string, array{lastmod: ?string, changefreq: string, priority: string}> keyed by loc */
    private function sitemapEntries(): array
    {
        $xml = simplexml_load_string($this->get('/sitemap.xml')->assertOk()->getContent());

        $entries = [];
        foreach ($xml->url as $url) {
            $lastmod = (string) $url->lastmod;
            $entries[(string) $url->loc] = [
                'lastmod' => $lastmod !== '' ? $lastmod : null,
                'changefreq' => (string) $url->changefreq,
                'priority' => (string) $url->priority,
            ];
        }

        return $entries;
    }

    public function test_sitemap_lists_the_hub_visible_product_home_and_published_pages(): void
    {
        $entries = $this->sitemapEntries();

        $this->assertArrayHasKey(route('docs.index'), $entries);
        $this->assertSame('0.6', $entries[route('docs.index')]['priority']);
        $this->assertSame('weekly', $entries[route('docs.index')]['changefreq']);

        $this->assertSame('0.6', $entries[$this->product->url()]['priority']);
        $this->assertSame('weekly', $entries[$this->product->url()]['changefreq']);

        $this->assertSame('0.7', $entries[$this->install->url()]['priority']);
        $this->assertSame('weekly', $entries[$this->install->url()]['changefreq']);
    }

    public function test_sitemap_lastmod_uses_the_latest_published_page_for_hub_and_product(): void
    {
        $this->install->forceFill(['updated_at' => '2026-11-10 08:00:00'])->saveQuietly();

        $entries = $this->sitemapEntries();

        $this->assertStringStartsWith('2026-11-10T08:00:00', $entries[$this->install->url()]['lastmod']);
        $this->assertStringStartsWith('2026-11-10T08:00:00', $entries[$this->product->url()]['lastmod']);
        $this->assertStringStartsWith('2026-11-10T08:00:00', $entries[route('docs.index')]['lastmod']);
    }

    public function test_sitemap_excludes_hidden_products_and_draft_pages(): void
    {
        $entries = $this->sitemapEntries();

        $hidden = DocProduct::query()->where('slug', 'hidden-helper')->firstOrFail();
        $this->assertArrayNotHasKey($hidden->url(), $entries);
        $this->assertArrayNotHasKey(route('docs.page', [$hidden, 'hidden-page']), $entries);
        $this->assertArrayNotHasKey(route('docs.page', [$this->product, 'secret-draft']), $entries);
    }

    public function test_sitemap_has_no_docs_entries_without_a_visible_product(): void
    {
        $this->product->update(['is_visible' => false]);

        $entries = $this->sitemapEntries();

        $this->assertArrayNotHasKey(route('docs.index'), $entries);
        $this->assertSame([], array_values(array_filter(array_keys($entries), fn (string $loc) => str_contains($loc, '/docs'))));
    }

    public function test_llms_txt_links_the_docs_hub_and_lists_products_with_their_pages(): void
    {
        $llms = $this->get('/llms.txt')->assertOk()->getContent();

        $this->assertStringContainsString('- Docs: '.route('docs.index')."\n", $llms);
        $this->assertStringContainsString(
            "## Documentation\n\n### Nany Social\n- URL: {$this->product->url()}\nSchedule posts for every network.\n"
            .'- All pages in one file: '.route('docs.llms-full', $this->product)."\n"
            ."- [Install]({$this->markdownUrl($this->install)}): Set it up quickly.\n",
            $llms,
        );
        $this->assertStringNotContainsString('Hidden Helper', $llms);
        $this->assertStringNotContainsString('Hidden Page', $llms);
        $this->assertStringNotContainsString('Secret Draft', $llms);
    }

    public function test_llms_txt_lists_pages_by_category_then_page_position(): void
    {
        $earlier = DocCategory::factory()->for($this->product, 'product')->create(['name' => 'Reference', 'slug' => 'reference', 'position' => 0]);
        DocPage::factory()->published()->for($earlier, 'category')->create(['title' => 'Api Reference', 'slug' => 'api-reference', 'position' => 5]);

        $llms = $this->get('/llms.txt')->assertOk()->getContent();

        $this->assertLessThan(strpos($llms, '- [Install]'), strpos($llms, '- [Api Reference]'));
    }

    public function test_llms_txt_page_line_omits_the_colon_when_there_is_no_lead(): void
    {
        $this->install->update(['lead' => null]);

        $this->get('/llms.txt')->assertOk()
            ->assertSee("- [Install]({$this->markdownUrl($this->install)})\n", false);
    }

    public function test_llms_txt_truncates_the_lead_to_200_characters(): void
    {
        $this->install->update(['lead' => str_repeat('a', 250)]);

        $llms = $this->get('/llms.txt')->assertOk()->getContent();

        $this->assertStringContainsString("]({$this->markdownUrl($this->install)}): ".str_repeat('a', 200)."\n", $llms);
        $this->assertStringNotContainsString(str_repeat('a', 201), $llms);
    }

    public function test_llms_txt_caps_documentation_pages_at_500(): void
    {
        $category = DocCategory::factory()->for($this->product, 'product')->create(['name' => 'Bulk', 'slug' => 'bulk', 'position' => 2]);
        DocPage::factory()->published()->count(501)->for($category, 'category')->create();

        $llms = $this->get('/llms.txt')->assertOk()->getContent();

        $this->assertSame(500, preg_match_all('/^- \[/m', $llms));
    }

    public function test_llms_txt_has_no_documentation_section_without_a_visible_product(): void
    {
        $this->product->update(['is_visible' => false]);

        $llms = $this->get('/llms.txt')->assertOk()->getContent();

        $this->assertStringNotContainsString('## Documentation', $llms);
        $this->assertStringNotContainsString('- Docs:', $llms);
    }
}
