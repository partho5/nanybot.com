<?php

namespace Tests\Feature\Docs;

use App\Enums\DocPageStatus;
use App\Models\DocCategory;
use App\Models\DocPage;
use App\Models\DocProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocPageAutosaveTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private DocCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = User::factory()->admin()->create();
        $product = DocProduct::factory()->create();
        $this->category = DocCategory::factory()->create(['doc_product_id' => $product->id]);
    }

    /** @return array<string, mixed> */
    private function draft(array $overrides = []): array
    {
        return [
            'title' => 'Autosaved page',
            'doc_category_id' => $this->category->id,
            'body' => '<p>Work in progress.</p>',
            'status' => 'draft',
            ...$overrides,
        ];
    }

    public function test_first_autosave_creates_a_draft_and_returns_json(): void
    {
        $res = $this->actingAs($this->admin)
            ->postJson('/admin/docs/pages/autosave', $this->draft())
            ->assertOk()
            ->assertJsonStructure(['id', 'slug', 'updated_at', 'edit_url', 'autosave_url', 'preview_url']);

        $page = DocPage::sole();
        $this->assertSame(DocPageStatus::Draft, $page->status);
        $this->assertSame($this->category->doc_product_id, $page->doc_product_id);
        $this->assertSame($page->id, $res->json('id'));
        $this->assertSame(route('admin.docs.pages.edit', $page), $res->json('edit_url'));
        $this->assertSame(route('admin.docs.pages.autosave.update', $page), $res->json('autosave_url'));
    }

    public function test_later_autosaves_update_the_same_draft(): void
    {
        $page = DocPage::factory()->for($this->category, 'category')->create([
            'doc_product_id' => $this->category->doc_product_id,
        ]);

        $this->actingAs($this->admin)
            ->putJson("/admin/docs/pages/{$page->id}/autosave", $this->draft(['body' => '<p>Second pass.</p>']))
            ->assertOk()
            ->assertJsonPath('id', $page->id);

        $this->assertSame(1, DocPage::count());
        $this->assertStringContainsString('Second pass.', $page->fresh()->body);
    }

    public function test_autosave_never_publishes_a_new_page(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/admin/docs/pages/autosave', $this->draft(['status' => 'published']))
            ->assertStatus(409);

        $this->assertSame(0, DocPage::count());
    }

    public function test_autosave_never_publishes_a_draft_either(): void
    {
        $page = DocPage::factory()->for($this->category, 'category')->create([
            'doc_product_id' => $this->category->doc_product_id,
        ]);

        $this->actingAs($this->admin)
            ->putJson("/admin/docs/pages/{$page->id}/autosave", $this->draft(['status' => 'published']))
            ->assertStatus(409);

        $this->assertSame(DocPageStatus::Draft, $page->fresh()->status);
    }

    public function test_published_pages_are_not_autosaved(): void
    {
        $page = DocPage::factory()->published()->for($this->category, 'category')->create([
            'doc_product_id' => $this->category->doc_product_id,
            'body' => '<p>Live text.</p>',
            'body_html' => '<p>Live text.</p>',
        ]);

        $this->actingAs($this->admin)
            ->putJson("/admin/docs/pages/{$page->id}/autosave", $this->draft(['body' => '<p>Half done.</p>']))
            ->assertStatus(409);

        $this->assertSame('<p>Live text.</p>', $page->fresh()->body);
        $this->assertSame(DocPageStatus::Published, $page->fresh()->status);
    }
}
