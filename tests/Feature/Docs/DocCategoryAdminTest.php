<?php

namespace Tests\Feature\Docs;

use App\Models\DocCategory;
use App\Models\DocPage;
use App\Models\DocProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocCategoryAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private DocProduct $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = User::factory()->admin()->create();
        $this->product = DocProduct::factory()->create(['slug' => 'nany-social']);
    }

    public function test_store_adds_a_category_to_the_product_at_the_end(): void
    {
        DocCategory::factory()->create(['doc_product_id' => $this->product->id, 'position' => 2]);

        $this->actingAs($this->admin)->post('/admin/docs/categories', [
            'doc_product_id' => $this->product->id,
            'name' => 'Getting Started',
            'description' => 'Begin here',
        ])->assertRedirect(route('admin.docs.index', ['product' => $this->product->id]));

        $category = DocCategory::query()->where('name', 'Getting Started')->sole();

        $this->assertSame($this->product->id, $category->doc_product_id);
        $this->assertSame('getting-started', $category->slug);
        $this->assertSame(3, $category->position);
    }

    public function test_the_same_slug_is_fine_in_another_product_but_not_in_the_same_one(): void
    {
        $other = DocProduct::factory()->create(['slug' => 'ai-laptop-solver']);
        DocCategory::factory()->create(['doc_product_id' => $this->product->id, 'slug' => 'billing']);

        $this->actingAs($this->admin)->post('/admin/docs/categories', [
            'doc_product_id' => $other->id,
            'name' => 'Billing',
            'slug' => 'billing',
        ])->assertRedirect();

        $this->assertTrue(DocCategory::where('doc_product_id', $other->id)->where('slug', 'billing')->exists());

        $this->actingAs($this->admin)->postJson('/admin/docs/categories', [
            'doc_product_id' => $this->product->id,
            'name' => 'Billing again',
            'slug' => 'billing',
        ])->assertUnprocessable()->assertJsonValidationErrors('slug');
    }

    public function test_store_requires_an_existing_product(): void
    {
        $this->actingAs($this->admin)->postJson('/admin/docs/categories', [
            'doc_product_id' => 999999,
            'name' => 'Orphan',
        ])->assertUnprocessable()->assertJsonValidationErrors('doc_product_id');
    }

    public function test_update_renames_and_ignores_a_product_change(): void
    {
        $other = DocProduct::factory()->create();
        $category = DocCategory::factory()->create(['doc_product_id' => $this->product->id, 'slug' => 'billing']);

        $this->actingAs($this->admin)->patch("/admin/docs/categories/{$category->id}", [
            'name' => 'Payments',
            'slug' => '',
            'doc_product_id' => $other->id,
        ])->assertRedirect();

        $category->refresh();
        $this->assertSame('Payments', $category->name);
        $this->assertSame('billing', $category->slug);
        $this->assertSame($this->product->id, $category->doc_product_id);
    }

    public function test_a_category_with_pages_cannot_be_deleted(): void
    {
        $category = DocCategory::factory()->create(['doc_product_id' => $this->product->id]);
        DocPage::factory()->create(['doc_product_id' => $this->product->id, 'doc_category_id' => $category->id]);

        $this->actingAs($this->admin)->delete("/admin/docs/categories/{$category->id}")
            ->assertRedirect(route('admin.docs.index', ['product' => $this->product->id]))
            ->assertSessionHas('inertia.flash_data', ['error' => 'Delete or move its pages first.']);

        $this->assertTrue(DocCategory::whereKey($category->id)->exists());
    }

    public function test_an_empty_category_is_deleted(): void
    {
        $category = DocCategory::factory()->create(['doc_product_id' => $this->product->id]);

        $this->actingAs($this->admin)->delete("/admin/docs/categories/{$category->id}")->assertRedirect();

        $this->assertFalse(DocCategory::whereKey($category->id)->exists());
    }

    public function test_reorder_rewrites_positions_within_the_product(): void
    {
        $a = DocCategory::factory()->create(['doc_product_id' => $this->product->id, 'position' => 0]);
        $b = DocCategory::factory()->create(['doc_product_id' => $this->product->id, 'position' => 1]);

        $this->actingAs($this->admin)->post('/admin/docs/categories/reorder', [
            'doc_product_id' => $this->product->id,
            'ids' => [$b->id, $a->id],
        ])->assertRedirect();

        $this->assertSame(0, $b->fresh()->position);
        $this->assertSame(1, $a->fresh()->position);
    }

    public function test_reorder_rejects_a_category_from_another_product(): void
    {
        $other = DocProduct::factory()->create();
        $mine = DocCategory::factory()->create(['doc_product_id' => $this->product->id, 'position' => 0]);
        $foreign = DocCategory::factory()->create(['doc_product_id' => $other->id, 'position' => 0]);

        $this->actingAs($this->admin)->post('/admin/docs/categories/reorder', [
            'doc_product_id' => $this->product->id,
            'ids' => [$mine->id, $foreign->id],
        ])->assertSessionHasErrors('ids');

        $this->assertSame(0, $mine->fresh()->position);
        $this->assertSame(0, $foreign->fresh()->position);
    }
}
