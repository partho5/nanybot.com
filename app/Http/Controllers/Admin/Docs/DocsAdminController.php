<?php

namespace App\Http\Controllers\Admin\Docs;

use App\Enums\SoftwareCategory;
use App\Http\Controllers\Controller;
use App\Models\DocCategory;
use App\Models\DocPage;
use App\Models\DocProduct;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** The Docs admin screen: products, the selected product's categories and their pages. */
class DocsAdminController extends Controller
{
    public function index(Request $request): Response
    {
        $products = DocProduct::query()->orderBy('position')->orderBy('name')->get();
        $selected = $products->firstWhere('id', (int) $request->query('product')) ?? $products->first();

        $categories = $selected
            ? $selected->categories()->with(['pages' => fn ($q) => $q->orderBy('position')->orderBy('id')])->get()
            : collect();

        return Inertia::render('admin/docs/index', [
            'products' => $products->map(fn (DocProduct $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'slug' => $p->slug,
                'description' => $p->description,
                'intro' => $p->intro,
                'version' => $p->version,
                'website_url' => $p->website_url,
                'application_category' => $p->application_category,
                'operating_system' => $p->operating_system,
                'is_visible' => $p->is_visible,
                'position' => $p->position,
                'public_url' => $p->is_visible ? $p->url() : null,
            ])->values()->all(),
            'softwareCategories' => SoftwareCategory::options(),
            'selectedProductId' => $selected?->id,
            'categories' => $categories->map(fn (DocCategory $category) => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'description' => $category->description,
                'position' => $category->position,
                'pages' => $category->pages
                    ->each(fn (DocPage $page) => $page->setRelation('product', $selected))
                    ->map(fn (DocPage $page) => [
                        'id' => $page->id,
                        'title' => $page->title,
                        'slug' => $page->slug,
                        'status' => $page->status->value,
                        'show_on_home' => $page->show_on_home,
                        'position' => $page->position,
                        'updated_at' => $page->updated_at?->toIso8601String(),
                        'public_url' => $page->publicUrl(),
                        'preview_url' => route('admin.docs.pages.preview', $page),
                        'edit_url' => route('admin.docs.pages.edit', $page),
                    ])->values()->all(),
            ])->values()->all(),
        ]);
    }
}
