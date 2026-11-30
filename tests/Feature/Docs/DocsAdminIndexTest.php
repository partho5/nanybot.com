<?php

namespace Tests\Feature\Docs;

use App\Enums\DocPageStatus;
use App\Models\DocCategory;
use App\Models\DocPage;
use App\Models\DocProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DocsAdminIndexTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_the_first_product_by_position_is_selected_by_default(): void
    {
        $second = DocProduct::factory()->create(['name' => 'Alpha', 'position' => 1]);
        $first = DocProduct::factory()->visible()->create(['name' => 'Zeta', 'position' => 0]);

        $this->actingAs($this->admin)->get('/admin/docs')
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/docs/index', false)
                ->where('selectedProductId', $first->id)
                ->where('products.0.id', $first->id)
                ->where('products.0.public_url', route('docs.product', $first))
                ->where('products.1.id', $second->id)
                ->where('products.1.public_url', null)
                ->has('categories', 0));
    }

    public function test_the_product_query_parameter_selects_a_product(): void
    {
        DocProduct::factory()->create(['position' => 0]);
        $chosen = DocProduct::factory()->create(['position' => 1]);

        $this->actingAs($this->admin)->get("/admin/docs?product={$chosen->id}")
            ->assertInertia(fn (Assert $page) => $page->where('selectedProductId', $chosen->id));
    }

    public function test_categories_and_pages_are_listed_in_order_with_their_links(): void
    {
        $product = DocProduct::factory()->visible()->create();
        $category = DocCategory::factory()->create(['doc_product_id' => $product->id, 'name' => 'Basics', 'position' => 0]);
        $live = DocPage::factory()->published()->for($category, 'category')->create([
            'doc_product_id' => $product->id, 'title' => 'Live', 'slug' => 'live', 'position' => 1,
        ]);
        $draft = DocPage::factory()->for($category, 'category')->create([
            'doc_product_id' => $product->id, 'title' => 'Draft', 'slug' => 'draft', 'position' => 0,
        ]);

        $this->actingAs($this->admin)->get("/admin/docs?product={$product->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('categories.0.name', 'Basics')
                ->where('categories.0.pages.0.id', $draft->id)
                ->where('categories.0.pages.0.status', DocPageStatus::Draft->value)
                ->where('categories.0.pages.0.public_url', null)
                ->where('categories.0.pages.0.preview_url', route('admin.docs.pages.preview', $draft))
                ->where('categories.0.pages.0.edit_url', route('admin.docs.pages.edit', $draft))
                ->where('categories.0.pages.1.id', $live->id)
                ->where('categories.0.pages.1.status', DocPageStatus::Published->value)
                ->where('categories.0.pages.1.public_url', route('docs.page', [$product, $live]))
                ->has('categories.0.pages.1.updated_at'));
    }

    public function test_a_published_page_of_a_hidden_product_has_no_public_url(): void
    {
        $product = DocProduct::factory()->create();
        $category = DocCategory::factory()->create(['doc_product_id' => $product->id]);
        DocPage::factory()->published()->for($category, 'category')->create(['doc_product_id' => $product->id]);

        $this->actingAs($this->admin)->get("/admin/docs?product={$product->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('categories.0.pages.0.public_url', null)
                ->where('products.0.public_url', null));
    }

    public function test_without_products_the_screen_is_empty(): void
    {
        $this->actingAs($this->admin)->get('/admin/docs')
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/docs/index', false)
                ->where('selectedProductId', null)
                ->has('products', 0)
                ->has('categories', 0));
    }
}
