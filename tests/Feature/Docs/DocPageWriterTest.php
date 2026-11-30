<?php

namespace Tests\Feature\Docs;

use App\Enums\DocPageStatus;
use App\Models\DocCategory;
use App\Models\DocPage;
use App\Models\DocProduct;
use App\Models\User;
use App\Services\Docs\DocPageWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocPageWriterTest extends TestCase
{
    use RefreshDatabase;

    private DocProduct $product;

    private DocCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->product = DocProduct::factory()->create(['slug' => 'nany-social']);
        $this->category = DocCategory::factory()->create(['doc_product_id' => $this->product->id]);
    }

    private function write(?DocPage $page, array $data, ?User $editor = null): DocPage
    {
        return app(DocPageWriter::class)->save($page ?? new DocPage, [
            'doc_category_id' => $this->category->id,
            'title' => 'Installation',
            'body' => '<p>Install it.</p>',
            ...$data,
        ], $editor);
    }

    public function test_slug_is_unique_within_a_product(): void
    {
        $first = $this->write(null, []);
        $second = $this->write(null, []);

        $this->assertSame('installation', $first->slug);
        $this->assertSame('installation-2', $second->slug);
    }

    public function test_the_same_slug_is_allowed_in_another_product(): void
    {
        $this->write(null, []);

        $otherProduct = DocProduct::factory()->create(['slug' => 'ai-laptop-solver']);
        $otherCategory = DocCategory::factory()->create(['doc_product_id' => $otherProduct->id]);
        $other = $this->write(null, ['doc_category_id' => $otherCategory->id]);

        $this->assertSame('installation', $other->slug);
        $this->assertSame($otherProduct->id, $other->doc_product_id);
    }

    public function test_the_reserved_search_slug_is_never_used(): void
    {
        $byTitle = $this->write(null, ['title' => 'Search']);
        $byInput = $this->write(null, ['title' => 'Other', 'slug' => 'search']);

        $this->assertSame('search-2', $byTitle->slug);
        $this->assertSame('search-3', $byInput->slug, 'The reserved slug is skipped and so is the taken search-2');
    }

    public function test_renaming_the_slug_keeps_it_unique_within_the_product(): void
    {
        $this->write(null, ['title' => 'Taken']);
        $page = $this->write(null, ['title' => 'Other']);

        $page = $this->write($page, ['slug' => 'taken']);

        $this->assertSame('taken-2', $page->slug);
    }

    public function test_the_product_follows_the_category_and_input_cannot_override_it(): void
    {
        $otherProduct = DocProduct::factory()->create(['slug' => 'ai-laptop-solver']);
        $otherCategory = DocCategory::factory()->create(['doc_product_id' => $otherProduct->id]);

        $page = $this->write(null, ['doc_product_id' => $otherProduct->id]);
        $this->assertSame($this->product->id, $page->doc_product_id);

        $page = $this->write($page, ['doc_category_id' => $otherCategory->id]);
        $this->assertSame($otherProduct->id, $page->fresh()->doc_product_id);
    }

    public function test_published_at_is_stamped_on_first_publish_and_kept_on_later_saves(): void
    {
        $this->travelTo('2026-11-01 10:00:00');
        $page = $this->write(null, ['status' => 'published']);
        $firstPublish = $page->published_at;
        $this->assertNotNull($firstPublish);

        $this->travelTo('2026-11-02 10:00:00');
        $page = $this->write($page, ['body' => '<p>Changed.</p>', 'status' => 'published']);
        $this->assertTrue($page->published_at->equalTo($firstPublish), 'Editing a published page must not restamp it');

        $this->write($page, ['status' => 'draft']);
        $this->assertNull($page->fresh()->published_at);

        $this->travelTo('2026-11-03 10:00:00');
        $page = $this->write($page, ['status' => 'published']);
        $this->assertTrue($page->published_at->equalTo('2026-11-03 10:00:00'), 'Republishing stamps again');
    }

    public function test_draft_pages_have_no_published_at(): void
    {
        $page = $this->write(null, ['status' => 'draft']);

        $this->assertSame(DocPageStatus::Draft, $page->status);
        $this->assertNull($page->published_at);
    }

    public function test_the_editor_is_recorded_when_given(): void
    {
        $editor = User::factory()->admin()->create();

        $page = $this->write(null, [], $editor);

        $this->assertSame($editor->id, $page->updated_by);
        $this->assertSame($editor->id, $page->editor->id);
    }

    public function test_body_is_processed_into_html_toc_and_word_count(): void
    {
        $page = $this->write(null, ['body' => "<h1>Set up</h1>\n<p>One two three four.</p>"]);

        $this->assertStringContainsString('<h2 id="set-up">Set up</h2>', $page->body_html);
        $this->assertSame([['level' => 2, 'id' => 'set-up', 'text' => 'Set up']], $page->toc);
        $this->assertSame(6, $page->word_count);
    }

    public function test_lead_is_filled_from_the_first_paragraph_only_when_empty(): void
    {
        $long = '<p>'.str_repeat('Configure the sync settings before you start. ', 8).'</p>';

        $page = $this->write(null, ['body' => $long]);
        $this->assertNotNull($page->lead);
        $this->assertLessThanOrEqual(201, mb_strlen($page->lead));

        $page = $this->write(null, ['title' => 'Other', 'body' => $long, 'lead' => 'Mine']);
        $this->assertSame('Mine', $page->lead);
    }

    public function test_a_new_page_without_a_body_is_saved_complete(): void
    {
        $page = app(DocPageWriter::class)->save(new DocPage, [
            'doc_category_id' => $this->category->id,
            'title' => 'Empty',
        ]);

        $this->assertSame('', $page->body);
        $this->assertSame([], $page->toc);
    }

    public function test_a_null_body_from_an_empty_form_field_is_saved_as_empty(): void
    {
        $page = app(DocPageWriter::class)->save(new DocPage, [
            'doc_category_id' => $this->category->id,
            'title' => 'Null body',
            'body' => null,
        ]);

        $this->assertSame('', $page->body);
        $this->assertNotNull($page->body_html);
    }

    public function test_preview_fills_the_model_without_saving(): void
    {
        $before = DocPage::count();

        $page = app(DocPageWriter::class)->preview(new DocPage, [
            'doc_category_id' => $this->category->id,
            'title' => 'Preview me',
            'body' => '<h2>Intro</h2><p>Hello.</p>',
        ]);

        $this->assertSame($before, DocPage::count());
        $this->assertSame($this->product->id, $page->doc_product_id);
        $this->assertSame($this->product->id, $page->product->id);
        $this->assertStringContainsString('id="intro"', $page->body_html);
    }
}
