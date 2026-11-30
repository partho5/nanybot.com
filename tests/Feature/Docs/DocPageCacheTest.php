<?php

namespace Tests\Feature\Docs;

use App\Models\Article;
use App\Models\DocCategory;
use App\Models\DocPage;
use App\Models\DocProduct;
use App\Services\Docs\DocPageWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocPageCacheTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['blog.page_cache' => true]);
        Article::factory()->published()->create();
    }

    private function cached(string $relative): string
    {
        return $this->pageCachePath().'/'.$relative;
    }

    /** Warm a page so there is something in the cache to flush. */
    private function warm(): void
    {
        $this->get('/blog')->assertOk();
        $this->assertFileExists($this->cached('blog.html'));
    }

    private function product(): DocProduct
    {
        return DocProduct::factory()->create();
    }

    private function category(DocProduct $product): DocCategory
    {
        return DocCategory::factory()->create(['doc_product_id' => $product->id]);
    }

    public function test_publishing_a_doc_page_through_the_writer_flushes_the_cache(): void
    {
        $category = $this->category($this->product());
        $this->warm();

        app(DocPageWriter::class)->save(new DocPage, [
            'doc_category_id' => $category->id,
            'title' => 'Guide',
            'body' => '<p>Hello.</p>',
            'status' => 'published',
        ]);

        $this->assertFileDoesNotExist($this->cached('blog.html'));
    }

    public function test_draft_only_saves_do_not_flush_the_cache(): void
    {
        $category = $this->category($this->product());
        $this->warm();

        // Autosave creates, then keeps saving, a draft: none of it is public, so the site cache stays.
        $writer = app(DocPageWriter::class);
        $page = $writer->save(new DocPage, [
            'doc_category_id' => $category->id,
            'title' => 'Draft',
            'body' => '<p>Hello.</p>',
            'status' => 'draft',
        ]);
        $this->assertFileExists($this->cached('blog.html'));

        $writer->save($page, ['title' => 'Draft again', 'body' => '<p>Still a draft.</p>', 'status' => 'draft']);
        $this->assertFileExists($this->cached('blog.html'));

        $page->delete();
        $this->assertFileExists($this->cached('blog.html'));
    }

    public function test_unpublishing_a_doc_page_flushes_the_cache(): void
    {
        $page = DocPage::factory()->published()->create();
        $this->warm();

        app(DocPageWriter::class)->save($page, ['title' => $page->title, 'body' => '<p>Hidden now.</p>', 'status' => 'draft']);

        $this->assertFileDoesNotExist($this->cached('blog.html'));
    }

    public function test_editing_and_deleting_a_doc_page_flush_the_cache(): void
    {
        $page = DocPage::factory()->published()->create();
        $this->warm();

        $page->update(['lead' => 'Changed']);
        $this->assertFileDoesNotExist($this->cached('blog.html'));

        $this->warm();
        $page->delete();
        $this->assertFileDoesNotExist($this->cached('blog.html'));
    }

    public function test_editing_a_doc_product_flushes_the_cache(): void
    {
        $product = $this->product();
        $this->warm();

        $product->update(['is_visible' => true]);

        $this->assertFileDoesNotExist($this->cached('blog.html'));
    }

    public function test_editing_a_doc_category_flushes_the_cache(): void
    {
        $category = $this->category($this->product());
        $this->warm();

        $category->update(['name' => 'Renamed']);

        $this->assertFileDoesNotExist($this->cached('blog.html'));
    }

    public function test_markdown_and_llms_full_responses_are_cached_and_flushed_with_the_rest(): void
    {
        $product = DocProduct::factory()->visible()->create(['slug' => 'cached-product']);
        $page = DocPage::factory()->published()->for($this->category($product), 'category')->create(['slug' => 'cached-page']);

        $this->get('/docs/cached-product/cached-page.md')->assertOk();
        $this->get('/docs/cached-product/llms-full.txt')->assertOk();
        $this->assertFileExists($this->cached('docs/cached-product/cached-page.md'));
        $this->assertFileExists($this->cached('docs/cached-product/llms-full.txt'));

        $page->update(['lead' => 'Changed']);

        $this->assertFileDoesNotExist($this->cached('docs/cached-product/cached-page.md'));
        $this->assertFileDoesNotExist($this->cached('docs/cached-product/llms-full.txt'));
    }
}
