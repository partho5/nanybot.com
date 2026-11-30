<?php

namespace Tests\Feature\Docs;

use App\Models\DocCategory;
use App\Models\DocPage;
use App\Models\DocProduct;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ParsesHtml;
use Tests\TestCase;

class DocsSearchTest extends TestCase
{
    use ParsesHtml, RefreshDatabase;

    private DocProduct $product;

    private DocCategory $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->product = DocProduct::factory()->visible()->create(['name' => 'Nany Social', 'slug' => 'nany-social']);
        $this->category = DocCategory::factory()->for($this->product, 'product')->create(['slug' => 'billing']);
    }

    /** Titles of the results, i.e. the links inside <main>. The sidebar lives outside <main>. */
    private function resultTitles(string $html): array
    {
        $titles = [];
        foreach ($this->dom($html)->query('//main//li/a') as $a) {
            $titles[] = trim($a->textContent);
        }

        return $titles;
    }

    public function test_returns_only_published_pages_of_this_product(): void
    {
        DocPage::factory()->published()->for($this->category, 'category')->create([
            'title' => 'Invoices guide',
            'slug' => 'invoices-guide',
            'body_html' => '<p>How to send invoices to clients.</p>',
        ]);
        DocPage::factory()->for($this->category, 'category')->create([
            'title' => 'Draft invoices',
            'slug' => 'draft-invoices',
            'body_html' => '<p>Unfinished invoices text.</p>',
        ]);
        $other = DocProduct::factory()->visible()->create(['slug' => 'ai-laptop-solver']);
        $otherCategory = DocCategory::factory()->for($other, 'product')->create(['slug' => 'cat']);
        DocPage::factory()->published()->for($otherCategory, 'category')->create([
            'title' => 'Other product invoices',
            'slug' => 'other-invoices',
            'body_html' => '<p>Invoices in another product.</p>',
        ]);

        $html = $this->get('/docs/nany-social/search?q=invoices')->assertOk()->getContent();

        $this->assertSame(['Invoices guide'], $this->resultTitles($html));
        $this->assertStringContainsString('1 result', $html);
    }

    public function test_snippet_is_escaped_and_highlighted(): void
    {
        DocPage::factory()->published()->for($this->category, 'category')->create([
            'title' => 'Refunds',
            'slug' => 'refunds',
            'body_html' => '<p>Invoice refunds <script>alert(1)</script> &lt;img src=x onerror=alert(2)&gt; are simple.</p>',
        ]);

        $html = $this->get('/docs/nany-social/search?q=invoice')->assertOk()->getContent();

        $this->assertSame(1, $this->dom($html)->query("//main//mark[contains(., 'Invoice')]")->length);
        $this->assertStringNotContainsString('<script>alert(1)', $html);
        $this->assertStringNotContainsString('<img src=x', $html);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(2)&gt;', $html);
    }

    public function test_query_shorter_than_two_characters_returns_nothing(): void
    {
        DocPage::factory()->published()->for($this->category, 'category')->create(['title' => 'Invoices', 'slug' => 'invoices']);

        $html = $this->get('/docs/nany-social/search?q=i')->assertOk()->getContent();

        $this->assertSame([], $this->resultTitles($html));
        $this->assertStringContainsString('Type at least two characters', $html);
    }

    public function test_no_matches_shows_a_message(): void
    {
        $this->get('/docs/nany-social/search?q=zebra')->assertOk()->assertSee('No pages in Nany Social docs match');
    }

    public function test_search_on_a_hidden_product_is_not_found(): void
    {
        DocProduct::factory()->create(['slug' => 'hidden-search', 'is_visible' => false]);

        $this->get('/docs/hidden-search/search?q=anything')->assertNotFound();
    }

    public function test_search_is_throttled(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->get('/docs/nany-social/search?q=ok');
        }

        $this->get('/docs/nany-social/search?q=ok')->assertStatus(429);
    }
}
