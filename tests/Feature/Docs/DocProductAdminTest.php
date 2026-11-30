<?php

namespace Tests\Feature\Docs;

use App\Models\DocCategory;
use App\Models\DocProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocProductAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_store_derives_the_slug_and_appends_the_position(): void
    {
        DocProduct::factory()->create(['position' => 4]);

        $this->actingAs($this->admin)->post('/admin/docs/products', [
            'name' => 'Nany Social',
            'description' => 'Short line',
            'version' => '2.1',
            'is_visible' => true,
        ]);

        $product = DocProduct::query()->where('name', 'Nany Social')->sole();

        $this->assertSame('nany-social', $product->slug);
        $this->assertSame(5, $product->position);
        $this->assertTrue($product->is_visible);
        $this->assertSame('2.1', $product->version);
    }

    public function test_a_derived_slug_gets_a_suffix_when_taken(): void
    {
        DocProduct::factory()->create(['name' => 'Nany Social', 'slug' => 'nany-social']);

        $this->actingAs($this->admin)->post('/admin/docs/products', ['name' => 'Nany Social']);

        $this->assertTrue(DocProduct::where('slug', 'nany-social-2')->exists());
    }

    public function test_an_explicit_slug_must_be_well_formed_and_unique(): void
    {
        DocProduct::factory()->create(['slug' => 'taken']);

        $this->actingAs($this->admin)->postJson('/admin/docs/products', ['name' => 'X', 'slug' => 'Bad Slug'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('slug');

        $this->actingAs($this->admin)->postJson('/admin/docs/products', ['name' => 'X', 'slug' => 'taken'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('slug');
    }

    public function test_update_keeps_the_slug_when_blank_and_accepts_its_own_slug(): void
    {
        $product = DocProduct::factory()->create(['name' => 'Nany Social', 'slug' => 'nany-social']);

        $this->actingAs($this->admin)->patch("/admin/docs/products/{$product->id}", [
            'name' => 'Nany Social Pro',
            'slug' => '',
            'is_visible' => true,
        ])->assertRedirect(route('admin.docs.index', ['product' => $product->id]));

        $product->refresh();
        $this->assertSame('Nany Social Pro', $product->name);
        $this->assertSame('nany-social', $product->slug);
        $this->assertTrue($product->is_visible);

        $this->actingAs($this->admin)->patch("/admin/docs/products/{$product->id}", [
            'name' => 'Nany Social Pro',
            'slug' => 'nany-social',
        ])->assertRedirect();
    }

    public function test_a_product_with_categories_cannot_be_deleted(): void
    {
        $product = DocProduct::factory()->create();
        DocCategory::factory()->create(['doc_product_id' => $product->id]);

        $this->actingAs($this->admin)->delete("/admin/docs/products/{$product->id}")
            ->assertRedirect(route('admin.docs.index', ['product' => $product->id]))
            ->assertSessionHas('inertia.flash_data', ['error' => 'Delete its categories first.']);

        $this->assertTrue(DocProduct::whereKey($product->id)->exists());
    }

    public function test_an_empty_product_is_deleted(): void
    {
        $product = DocProduct::factory()->create();

        $this->actingAs($this->admin)->delete("/admin/docs/products/{$product->id}")
            ->assertRedirect(route('admin.docs.index'));

        $this->assertFalse(DocProduct::whereKey($product->id)->exists());
    }

    public function test_reorder_rewrites_positions_from_zero(): void
    {
        $a = DocProduct::factory()->create(['position' => 0]);
        $b = DocProduct::factory()->create(['position' => 1]);
        $c = DocProduct::factory()->create(['position' => 2]);

        $this->actingAs($this->admin)->post('/admin/docs/products/reorder', [
            'ids' => [$c->id, $a->id, $b->id],
        ])->assertRedirect();

        $this->assertSame(1, $a->fresh()->position);
        $this->assertSame(2, $b->fresh()->position);
        $this->assertSame(0, $c->fresh()->position);
    }

    public function test_reorder_rejects_foreign_and_incomplete_lists(): void
    {
        $a = DocProduct::factory()->create(['position' => 0]);
        $b = DocProduct::factory()->create(['position' => 1]);

        $this->actingAs($this->admin)->post('/admin/docs/products/reorder', [
            'ids' => [$b->id, 999999],
        ])->assertSessionHasErrors('ids');

        $this->actingAs($this->admin)->post('/admin/docs/products/reorder', [
            'ids' => [$b->id],
        ])->assertSessionHasErrors('ids');

        $this->assertSame(0, $a->fresh()->position);
        $this->assertSame(1, $b->fresh()->position);
    }
}
