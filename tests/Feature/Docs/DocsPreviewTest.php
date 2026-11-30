<?php

namespace Tests\Feature\Docs;

use App\Models\DocCategory;
use App\Models\DocPage;
use App\Models\DocProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ParsesHtml;
use Tests\TestCase;

class DocsPreviewTest extends TestCase
{
    use ParsesHtml, RefreshDatabase;

    private const UNSAVED = '/admin/docs/pages/preview';

    private DocProduct $product;

    private DocCategory $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        // Hidden product and a draft: previews must still render them.
        $this->product = DocProduct::factory()->create(['name' => 'Nany Social', 'slug' => 'nany-social', 'is_visible' => false]);
        $this->category = DocCategory::factory()->for($this->product, 'product')->create(['name' => 'Billing', 'slug' => 'billing']);
    }

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Unsaved Guide',
            'slug' => '',
            'doc_category_id' => $this->category->id,
            'lead' => '',
            'meta_description' => '',
            'body' => '<h2>Setup</h2><p>This paragraph is long enough to be the opening paragraph of the draft page.</p>',
            'status' => 'draft',
        ], $overrides);
    }

    private function savedDraft(): DocPage
    {
        return DocPage::factory()->for($this->category, 'category')->create([
            'title' => 'Saved Draft',
            'slug' => 'saved-draft',
            'body_html' => '<p>Saved body.</p>',
        ]);
    }

    public function test_saved_preview_renders_a_draft_of_a_hidden_product_for_admins(): void
    {
        $page = $this->savedDraft();

        $response = $this->actingAs(User::factory()->admin()->create())
            ->get("/admin/docs/pages/{$page->id}/preview")
            ->assertOk()
            ->assertSee('Saved Draft')
            ->assertSee('Only you can see this.');

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', (string) $response->headers->get('Cache-Control'));
        $this->assertSame('noindex, nofollow', $response->headers->get('X-Robots-Tag'));
        $this->assertSame('noindex, follow', $this->meta($response->getContent(), 'robots'));
    }

    public function test_saved_preview_links_back_to_the_editor_by_id(): void
    {
        $page = $this->savedDraft();

        $this->actingAs(User::factory()->admin()->create())
            ->get("/admin/docs/pages/{$page->id}/preview")
            ->assertOk()
            ->assertSee('href="'.route('admin.docs.pages.edit', $page).'"', false)
            ->assertSee('Back to editor');
    }

    public function test_saved_preview_binds_by_id_so_duplicate_slugs_resolve_correctly(): void
    {
        $other = DocProduct::factory()->visible()->create(['slug' => 'ai-laptop-solver']);
        $otherCategory = DocCategory::factory()->for($other, 'product')->create(['slug' => 'cat']);
        $twin = DocPage::factory()->for($otherCategory, 'category')->create(['title' => 'Twin', 'slug' => 'saved-draft']);
        $page = $this->savedDraft();

        $this->actingAs(User::factory()->admin()->create())
            ->get("/admin/docs/pages/{$twin->id}/preview")
            ->assertOk()
            ->assertSee('Twin');

        $this->assertSame('Saved Draft', $page->fresh()->title);
    }

    public function test_unsaved_preview_renders_the_form_data_for_admins_without_persisting(): void
    {
        $pagesBefore = DocPage::count();
        $categoriesBefore = DocCategory::count();

        $response = $this->actingAs(User::factory()->admin()->create())
            ->post(self::UNSAVED, $this->payload())
            ->assertOk()
            ->assertSee('Unsaved Guide')
            ->assertSee('Unsaved preview')
            ->assertSee('Setup');

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertSame('noindex, nofollow', $response->headers->get('X-Robots-Tag'));
        $this->assertSame('noindex, follow', $this->meta($response->getContent(), 'robots'));
        $response->assertSee('<h2 id="setup">', false);

        $this->assertSame($pagesBefore, DocPage::count());
        $this->assertSame($categoriesBefore, DocCategory::count());
        $this->assertFalse(DocPage::where('title', 'Unsaved Guide')->exists());
    }

    public function test_unsaved_preview_of_a_saved_page_shows_edits_and_leaves_the_row_alone(): void
    {
        $page = $this->savedDraft();

        $this->actingAs(User::factory()->admin()->create())
            ->post(self::UNSAVED, $this->payload(['page_id' => $page->id, 'title' => 'Edited Title']))
            ->assertOk()
            ->assertSee('Edited Title')
            ->assertSee('Preview')
            ->assertDontSee('Unsaved preview');

        $this->assertSame('Saved Draft', $page->fresh()->title);
    }

    public function test_unsaved_preview_validates_the_category(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(self::UNSAVED, $this->payload(['doc_category_id' => null]))
            ->assertStatus(422);
    }

    public function test_unsaved_preview_uses_the_same_slug_rules_as_a_save(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(self::UNSAVED, $this->payload(['title' => 'Search']))
            ->assertOk()
            ->assertSee('/docs/nany-social/search-2', false);
    }

    public function test_author_is_forbidden_from_both_previews(): void
    {
        $page = $this->savedDraft();
        $author = User::factory()->author()->create();

        $this->actingAs($author)->get("/admin/docs/pages/{$page->id}/preview")->assertForbidden();
        $this->actingAs($author)->post(self::UNSAVED, $this->payload())->assertForbidden();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $page = $this->savedDraft();

        $this->get("/admin/docs/pages/{$page->id}/preview")->assertRedirect('/login');
        $this->post(self::UNSAVED, $this->payload())->assertRedirect('/login');
    }
}
