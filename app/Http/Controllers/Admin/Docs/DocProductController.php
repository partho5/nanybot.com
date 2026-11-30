<?php

namespace App\Http\Controllers\Admin\Docs;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Docs\ReorderDocProductsRequest;
use App\Http\Requests\Admin\Docs\SaveDocProductRequest;
use App\Models\DocProduct;
use App\Services\Docs\DocOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;

class DocProductController extends Controller
{
    public function __construct(private DocOrder $order) {}

    public function store(SaveDocProductRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = $data['slug'] ?? $this->uniqueSlug($data['name']);
        $data['is_visible'] = $data['is_visible'] ?? false;
        $data['position'] = $this->order->nextPosition(DocProduct::query());

        $product = DocProduct::create($data);

        Inertia::flash('success', 'Product created.');

        return redirect()->route('admin.docs.index', ['product' => $product->id]);
    }

    public function update(SaveDocProductRequest $request, DocProduct $product): RedirectResponse
    {
        $data = $request->validated();

        // Keep the existing slug (public URLs) unless one is given explicitly.
        if (empty($data['slug'])) {
            unset($data['slug']);
        }

        $product->update($data);

        Inertia::flash('success', 'Product updated.');

        return redirect()->route('admin.docs.index', ['product' => $product->id]);
    }

    public function destroy(DocProduct $product): RedirectResponse
    {
        if ($product->categories()->exists()) {
            Inertia::flash('error', 'Delete its categories first.');

            return redirect()->route('admin.docs.index', ['product' => $product->id]);
        }

        $product->delete();

        Inertia::flash('success', 'Product deleted.');

        return redirect()->route('admin.docs.index');
    }

    public function reorder(ReorderDocProductsRequest $request): RedirectResponse
    {
        $this->order->apply(DocProduct::query(), DocProduct::class, $request->validated('ids'));

        return back();
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name) ?: 'product', 110, '');
        $slug = $base;
        $i = 2;

        while (DocProduct::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
