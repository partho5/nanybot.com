<?php

namespace Tests\Feature\Docs;

use App\Models\DocCategory;
use App\Models\DocPage;
use App\Models\DocProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DocsAdminAccessTest extends TestCase
{
    use RefreshDatabase;

    private DocProduct $product;

    private DocCategory $category;

    private DocPage $page;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->product = DocProduct::factory()->visible()->create();
        $this->category = DocCategory::factory()->create(['doc_product_id' => $this->product->id]);
        $this->page = DocPage::factory()->published()->create([
            'doc_product_id' => $this->product->id,
            'doc_category_id' => $this->category->id,
        ]);
    }

    /**
     * Every docs admin route. Placeholders are filled with real ids in uri().
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public static function docsRoutes(): array
    {
        return [
            'index' => ['get', '/admin/docs'],
            'create page' => ['get', '/admin/docs/pages/create'],
            'store product' => ['post', '/admin/docs/products'],
            'update product' => ['patch', '/admin/docs/products/{product}'],
            'destroy product' => ['delete', '/admin/docs/products/{product}'],
            'reorder products' => ['post', '/admin/docs/products/reorder'],
            'store category' => ['post', '/admin/docs/categories'],
            'update category' => ['patch', '/admin/docs/categories/{category}'],
            'destroy category' => ['delete', '/admin/docs/categories/{category}'],
            'reorder categories' => ['post', '/admin/docs/categories/reorder'],
            'store page' => ['post', '/admin/docs/pages'],
            'edit page' => ['get', '/admin/docs/pages/{page}/edit'],
            'update page' => ['put', '/admin/docs/pages/{page}'],
            'destroy page' => ['delete', '/admin/docs/pages/{page}'],
            'reorder pages' => ['post', '/admin/docs/pages/reorder'],
            'autosave store' => ['post', '/admin/docs/pages/autosave'],
            'autosave update' => ['put', '/admin/docs/pages/{page}/autosave'],
            'saved preview' => ['get', '/admin/docs/pages/{page}/preview'],
            'unsaved preview' => ['post', '/admin/docs/pages/preview'],
        ];
    }

    private function uri(string $template): string
    {
        return strtr($template, [
            '{product}' => (string) $this->product->id,
            '{category}' => (string) $this->category->id,
            '{page}' => (string) $this->page->id,
        ]);
    }

    #[DataProvider('docsRoutes')]
    public function test_authors_get_403_on_every_docs_admin_route(string $method, string $template): void
    {
        $author = User::factory()->author()->create();

        $this->actingAs($author)->json($method, $this->uri($template))->assertForbidden();
        $this->assertSame(1, DocPage::count());
        $this->assertSame(1, DocProduct::count());
    }

    #[DataProvider('docsRoutes')]
    public function test_guests_are_redirected_to_login_on_every_docs_admin_route(string $method, string $template): void
    {
        $this->{$method}($this->uri($template))->assertRedirect('/login');
    }

    public function test_admins_can_open_the_index_and_the_create_form(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin/docs')->assertOk();
        $this->actingAs($admin)->get('/admin/docs/pages/create')->assertOk();
    }
}
