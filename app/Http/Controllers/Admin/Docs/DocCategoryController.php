<?php

namespace App\Http\Controllers\Admin\Docs;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Docs\ReorderDocCategoriesRequest;
use App\Http\Requests\Admin\Docs\SaveDocCategoryRequest;
use App\Models\DocCategory;
use App\Models\DocProduct;
use App\Services\Docs\DocOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;

class DocCategoryController extends Controller
{
    public function __construct(private DocOrder $order) {}

    public function store(SaveDocCategoryRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $product = DocProduct::query()->findOrFail($data['doc_product_id']);

        $data['slug'] = $data['slug'] ?? $this->uniqueSlug($product, $data['name']);
        $data['position'] = $this->order->nextPosition(DocCategory::query()->where('doc_product_id', $product->id));

        $category = DocCategory::create($data);

        Inertia::flash('success', 'Category created.');

        return redirect()->route('admin.docs.index', ['product' => $category->doc_product_id]);
    }

    public function update(SaveDocCategoryRequest $request, DocCategory $category): RedirectResponse
    {
        $data = $request->validated();

        if (empty($data['slug'])) {
            unset($data['slug']);
        }

        $category->update($data);

        Inertia::flash('success', 'Category updated.');

        return redirect()->route('admin.docs.index', ['product' => $category->doc_product_id]);
    }

    public function destroy(DocCategory $category): RedirectResponse
    {
        $productId = $category->doc_product_id;

        if ($category->pages()->exists()) {
            Inertia::flash('error', 'Delete or move its pages first.');

            return redirect()->route('admin.docs.index', ['product' => $productId]);
        }

        $category->delete();

        Inertia::flash('success', 'Category deleted.');

        return redirect()->route('admin.docs.index', ['product' => $productId]);
    }

    public function reorder(ReorderDocCategoriesRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $this->order->apply(
            DocCategory::query()->where('doc_product_id', $data['doc_product_id']),
            DocCategory::class,
            $data['ids'],
        );

        return back();
    }

    private function uniqueSlug(DocProduct $product, string $name): string
    {
        $base = Str::limit(Str::slug($name) ?: 'category', 110, '');
        $slug = $base;
        $i = 2;

        while (DocCategory::query()->where('doc_product_id', $product->id)->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
