<?php

namespace Tests\Feature\Docs;

use App\Models\DocCategory;
use App\Models\DocPage;
use App\Models\DocProduct;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocPageFilesUsageTest extends TestCase
{
    use RefreshDatabase;

    private Media $media;

    private DocPage $page;

    protected function setUp(): void
    {
        parent::setUp();

        $this->media = Media::factory()->create();

        $product = DocProduct::factory()->create(['name' => 'Nany Social']);
        $category = DocCategory::factory()->create(['doc_product_id' => $product->id]);
        $this->page = DocPage::factory()->for($category, 'category')->create([
            'doc_product_id' => $product->id,
            'title' => 'Uploading files',
            'body' => '<p><img src="'.$this->media->url.'" alt="x"></p>',
            'body_html' => '<p><img src="'.$this->media->url.'" alt="x"></p>',
        ]);
    }

    public function test_usage_lists_the_doc_pages_with_product_and_edit_link_for_admins(): void
    {
        $response = $this->actingAs(User::factory()->admin()->create())
            ->getJson("/admin/files/{$this->media->id}/usage")
            ->assertOk()
            ->assertJsonPath('doc_pages.0.id', $this->page->id)
            ->assertJsonPath('doc_pages.0.title', 'Uploading files')
            ->assertJsonPath('doc_pages.0.product', 'Nany Social')
            ->assertJsonPath('doc_pages.0.edit_url', route('admin.docs.pages.edit', $this->page))
            ->assertJsonPath('articles', []);

        $this->assertArrayHasKey('avatars', $response->json());
    }

    public function test_authors_see_doc_pages_without_an_edit_link(): void
    {
        $this->actingAs(User::factory()->author()->create())
            ->getJson("/admin/files/{$this->media->id}/usage")
            ->assertOk()
            ->assertJsonPath('doc_pages.0.title', 'Uploading files')
            ->assertJsonPath('doc_pages.0.edit_url', null);
    }

    public function test_a_file_used_by_a_doc_page_cannot_be_deleted(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->deleteJson("/admin/files/{$this->media->id}")
            ->assertStatus(409)
            ->assertJsonPath('doc_pages.0.id', $this->page->id);

        $this->assertTrue(Media::whereKey($this->media->id)->exists());
    }
}
