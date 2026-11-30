<?php

namespace Tests\Feature\Docs;

use App\Models\DocCategory;
use App\Models\DocPage;
use App\Models\DocProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DocPageAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private DocProduct $product;

    private DocCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = User::factory()->admin()->create();
        $this->product = DocProduct::factory()->visible()->create(['position' => 0]);
        $this->category = DocCategory::factory()->create(['doc_product_id' => $this->product->id, 'position' => 0]);
    }

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Installation',
            'slug' => '',
            'doc_category_id' => $this->category->id,
            'lead' => '',
            'meta_description' => '',
            'body' => '<h2>Setup</h2><p>This paragraph is long enough to be the opening paragraph of the page.</p>',
            'status' => 'draft',
            'show_on_home' => false,
        ], $overrides);
    }

    private function page(DocCategory $category, array $attributes = []): DocPage
    {
        return DocPage::factory()->for($category, 'category')->create([
            'doc_product_id' => $category->doc_product_id,
            ...$attributes,
        ]);
    }

    public function test_create_form_preselects_the_category_in_the_query(): void
    {
        $other = DocProduct::factory()->create(['position' => 1]);
        $otherCategory = DocCategory::factory()->create(['doc_product_id' => $other->id]);

        $this->actingAs($this->admin)->get("/admin/docs/pages/create?category={$otherCategory->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/docs/pages/create', false)
                ->where('preselectCategoryId', $otherCategory->id)
                ->where('page', null)
                ->where('categoryOptions.0.product.id', $this->product->id)
                ->where('categoryOptions.0.categories.0.id', $this->category->id)
                ->where('categoryOptions.1.product.id', $other->id)
                ->where('categoryOptions.1.categories.0.id', $otherCategory->id));
    }

    public function test_create_form_preselects_the_first_category_of_a_product(): void
    {
        $this->actingAs($this->admin)->get("/admin/docs/pages/create?product={$this->product->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/docs/pages/create', false)
                ->where('preselectCategoryId', $this->category->id));
    }

    public function test_store_creates_a_draft_in_the_category_product_at_the_end(): void
    {
        $this->page($this->category, ['position' => 3]);

        $this->actingAs($this->admin)->post('/admin/docs/pages', $this->payload(['title' => 'Installation guide']))
            ->assertRedirect();

        $page = DocPage::query()->where('title', 'Installation guide')->sole();

        $this->assertSame('installation-guide', $page->slug);
        $this->assertSame($this->product->id, $page->doc_product_id);
        $this->assertSame($this->category->id, $page->doc_category_id);
        $this->assertSame(4, $page->position);
        $this->assertSame($this->admin->id, $page->updated_by);
        $this->assertNull($page->published_at);
        $this->assertStringContainsString('<h2 id="setup">', $page->body_html);
        $this->actingAs($this->admin)->get("/admin/docs/pages/{$page->id}/edit")->assertOk();
    }

    public function test_store_redirects_to_the_edit_screen_by_id(): void
    {
        $this->actingAs($this->admin)->post('/admin/docs/pages', $this->payload())
            ->assertRedirect(route('admin.docs.pages.edit', DocPage::sole()));
    }

    public function test_search_is_rejected_as_a_slug_with_a_message(): void
    {
        $this->actingAs($this->admin)->postJson('/admin/docs/pages', $this->payload(['slug' => 'search']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['slug' => 'The slug must not be one of these reserved words: search. That slug is the product search page.']);

        $page = $this->page($this->category, ['slug' => 'setup']);

        $this->actingAs($this->admin)->putJson("/admin/docs/pages/{$page->id}", $this->payload(['slug' => 'search']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('slug');

        $this->assertSame('setup', $page->fresh()->slug);
    }

    public function test_a_title_that_derives_search_is_renamed_by_the_writer(): void
    {
        $this->actingAs($this->admin)->post('/admin/docs/pages', $this->payload(['title' => 'Search']))
            ->assertRedirect();

        $this->assertSame('search-2', DocPage::sole()->slug);
    }

    public function test_slugs_are_unique_per_product_not_globally(): void
    {
        $other = DocProduct::factory()->visible()->create(['slug' => 'ai-laptop-solver', 'position' => 1]);
        $otherCategory = DocCategory::factory()->create(['doc_product_id' => $other->id]);
        $this->page($this->category, ['slug' => 'installation']);

        $this->actingAs($this->admin)->post('/admin/docs/pages', $this->payload([
            'slug' => 'installation',
            'doc_category_id' => $otherCategory->id,
        ]))->assertRedirect();

        $this->assertTrue(DocPage::where('doc_product_id', $other->id)->where('slug', 'installation')->exists());

        $this->actingAs($this->admin)->postJson('/admin/docs/pages', $this->payload(['slug' => 'installation']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('slug');
    }

    public function test_a_slug_must_be_well_formed(): void
    {
        $this->actingAs($this->admin)->postJson('/admin/docs/pages', $this->payload(['slug' => 'Bad Slug']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('slug');
    }

    public function test_an_unknown_category_is_rejected(): void
    {
        $this->actingAs($this->admin)->postJson('/admin/docs/pages', $this->payload(['doc_category_id' => 999999]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('doc_category_id');
    }

    public function test_update_with_a_blank_slug_keeps_the_slug(): void
    {
        $page = $this->page($this->category, ['slug' => 'setup', 'status' => 'published', 'published_at' => now()]);

        $this->actingAs($this->admin)->put("/admin/docs/pages/{$page->id}", $this->payload([
            'title' => 'Setup, revised',
            'slug' => '',
            'status' => 'published',
        ]))->assertRedirect(route('admin.docs.pages.edit', $page));

        $this->assertSame('setup', $page->fresh()->slug);
        $this->assertSame('Setup, revised', $page->fresh()->title);
    }

    public function test_moving_a_page_to_another_category_follows_its_product_and_goes_last(): void
    {
        $other = DocProduct::factory()->visible()->create(['position' => 1]);
        $otherCategory = DocCategory::factory()->create(['doc_product_id' => $other->id]);
        $this->page($otherCategory, ['position' => 0]);
        $page = $this->page($this->category, ['slug' => 'setup', 'position' => 0]);

        $this->actingAs($this->admin)->put("/admin/docs/pages/{$page->id}", $this->payload([
            'doc_category_id' => $otherCategory->id,
            'slug' => 'setup',
        ]))->assertRedirect();

        $page->refresh();
        $this->assertSame($other->id, $page->doc_product_id);
        $this->assertSame($otherCategory->id, $page->doc_category_id);
        $this->assertSame(1, $page->position);
        $this->assertSame('setup', $page->slug);
    }

    public function test_the_edit_route_uses_the_id_and_shows_that_page(): void
    {
        $twin = $this->page($this->category, ['slug' => 'setup', 'title' => 'Twin', 'status' => 'published', 'published_at' => now()]);
        $otherProduct = DocProduct::factory()->create(['position' => 1]);
        $otherCategory = DocCategory::factory()->create(['doc_product_id' => $otherProduct->id]);
        $page = $this->page($otherCategory, ['slug' => 'setup', 'title' => 'Hidden one']);

        $this->assertSame(url("/admin/docs/pages/{$page->id}/edit"), route('admin.docs.pages.edit', $page));

        $this->actingAs($this->admin)->get("/admin/docs/pages/{$page->id}/edit")
            ->assertInertia(fn (Assert $inertia) => $inertia
                ->component('admin/docs/pages/edit', false)
                ->where('page.id', $page->id)
                ->where('page.title', 'Hidden one')
                ->where('page.doc_product_id', $otherProduct->id)
                ->where('page.public_url', null)
                ->where('preselectCategoryId', $otherCategory->id));

        $this->actingAs($this->admin)->get("/admin/docs/pages/{$twin->id}/edit")
            ->assertInertia(fn (Assert $inertia) => $inertia
                ->where('page.id', $twin->id)
                ->where('page.title', 'Twin')
                ->where('page.public_url', route('docs.page', [$this->product, $twin])));
    }

    public function test_destroy_deletes_the_page_and_returns_to_its_product(): void
    {
        $page = $this->page($this->category);

        $this->actingAs($this->admin)->delete("/admin/docs/pages/{$page->id}")
            ->assertRedirect(route('admin.docs.index', ['product' => $this->product->id]));

        $this->assertFalse(DocPage::whereKey($page->id)->exists());
    }

    public function test_reorder_rewrites_positions_within_the_category(): void
    {
        $a = $this->page($this->category, ['position' => 0]);
        $b = $this->page($this->category, ['position' => 1]);
        $c = $this->page($this->category, ['position' => 2]);

        $this->actingAs($this->admin)->post('/admin/docs/pages/reorder', [
            'doc_category_id' => $this->category->id,
            'ids' => [$c->id, $a->id, $b->id],
        ])->assertRedirect();

        $this->assertSame(1, $a->fresh()->position);
        $this->assertSame(2, $b->fresh()->position);
        $this->assertSame(0, $c->fresh()->position);
    }

    public function test_reorder_rejects_pages_from_another_category(): void
    {
        $other = DocCategory::factory()->create(['doc_product_id' => $this->product->id]);
        $mine = $this->page($this->category, ['position' => 0]);
        $foreign = $this->page($other, ['position' => 0]);
        $missing = $this->page($this->category, ['position' => 1]);

        $this->actingAs($this->admin)->post('/admin/docs/pages/reorder', [
            'doc_category_id' => $this->category->id,
            'ids' => [$mine->id, $foreign->id],
        ])->assertSessionHasErrors('ids');

        $this->actingAs($this->admin)->post('/admin/docs/pages/reorder', [
            'doc_category_id' => $this->category->id,
            'ids' => [$mine->id],
        ])->assertSessionHasErrors('ids');

        $this->assertSame(0, $mine->fresh()->position);
        $this->assertSame(0, $foreign->fresh()->position);
        $this->assertSame(1, $missing->fresh()->position);
    }
}
