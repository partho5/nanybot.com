<?php

namespace App\Http\Controllers\Admin\Docs;

use App\Enums\DocPageStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Docs\ReorderDocPagesRequest;
use App\Http\Requests\Admin\Docs\SaveDocPageRequest;
use App\Models\DocCategory;
use App\Models\DocPage;
use App\Models\DocProduct;
use App\Services\Docs\DocOrder;
use App\Services\Docs\DocPageWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pages are saved through DocPageWriter only (content processing, slugs, images, cache).
 * Autosave writes drafts only, mirroring ArticleController.
 */
class DocPageController extends Controller
{
    public function __construct(private DocPageWriter $writer, private DocOrder $order) {}

    /** `?category=` preselects that category; `?product=` alone picks the product's first category. */
    public function create(Request $request): Response
    {
        $preselect = null;

        if ($category = DocCategory::query()->find((int) $request->query('category'))) {
            $preselect = $category->id;
        } elseif ($product = DocProduct::query()->find((int) $request->query('product'))) {
            $preselect = $product->categories()->value('id');
        }

        return Inertia::render('admin/docs/pages/create', [
            'page' => null,
            'categoryOptions' => $this->categoryOptions(),
            'preselectCategoryId' => $preselect,
        ]);
    }

    public function store(SaveDocPageRequest $request): RedirectResponse
    {
        $data = $this->prepare(new DocPage, $request->validated());

        $page = $this->writer->save(new DocPage, $data, $request->user());

        Inertia::flash('success', $this->message($page, 'created'));

        return redirect()->route('admin.docs.pages.edit', $page);
    }

    public function edit(DocPage $page): Response
    {
        $page->load('product:id,name,slug,is_visible');

        return Inertia::render('admin/docs/pages/edit', [
            'page' => [
                'id' => $page->id,
                'title' => $page->title,
                'slug' => $page->slug,
                'doc_product_id' => $page->doc_product_id,
                'doc_category_id' => $page->doc_category_id,
                'lead' => $page->lead,
                'meta_description' => $page->meta_description,
                'body' => $page->body,
                'status' => $page->status->value,
                'show_on_home' => $page->show_on_home,
                'updated_at' => $page->updated_at?->toIso8601String(),
                'public_url' => $page->publicUrl(),
                'preview_url' => route('admin.docs.pages.preview', $page),
                'autosave_url' => route('admin.docs.pages.autosave.update', $page),
            ],
            'categoryOptions' => $this->categoryOptions(),
            'preselectCategoryId' => $page->doc_category_id,
        ]);
    }

    public function update(SaveDocPageRequest $request, DocPage $page): RedirectResponse
    {
        $data = $this->prepare($page, $request->validated());

        $page = $this->writer->save($page, $data, $request->user());

        Inertia::flash('success', $this->message($page, 'updated'));

        // Back to the editor, as for articles (the edit route is by id, so a slug change is harmless).
        return redirect()->route('admin.docs.pages.edit', $page);
    }

    public function destroy(DocPage $page): RedirectResponse
    {
        $productId = $page->doc_product_id;

        $page->delete();

        Inertia::flash('success', 'Page deleted.');

        return redirect()->route('admin.docs.index', ['product' => $productId]);
    }

    public function reorder(ReorderDocPagesRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $this->order->apply(
            DocPage::query()->where('doc_category_id', $data['doc_category_id']),
            DocPage::class,
            $data['ids'],
        );

        return back();
    }

    /**
     * Background autosave of a new draft. JSON, no redirect, so the editor keeps its state.
     */
    public function autosaveStore(SaveDocPageRequest $request): JsonResponse
    {
        $data = $this->prepare(new DocPage, $this->autosaveData($request));

        return $this->autosaved($this->writer->save(new DocPage, $data, $request->user()));
    }

    /** Background autosave of an existing draft. Published pages never autosave. */
    public function autosaveUpdate(SaveDocPageRequest $request, DocPage $page): JsonResponse
    {
        abort_unless($page->status === DocPageStatus::Draft, 409, 'Only drafts are autosaved.');

        $data = $this->prepare($page, $this->autosaveData($request));

        return $this->autosaved($this->writer->save($page, $data, $request->user()));
    }

    /**
     * Autosave only ever writes drafts. Images uploaded this session are left alone: one may be
     * uploaded but not yet inserted when an autosave fires.
     *
     * @return array<string, mixed>
     */
    private function autosaveData(SaveDocPageRequest $request): array
    {
        $data = $request->validated();

        abort_unless(($data['status'] ?? null) === DocPageStatus::Draft->value, 409, 'Only drafts are autosaved.');

        unset($data['uploaded_images']);

        return $data;
    }

    private function autosaved(DocPage $page): JsonResponse
    {
        return response()->json([
            'id' => $page->id,
            'slug' => $page->slug,
            'updated_at' => $page->updated_at?->toIso8601String(),
            'edit_url' => route('admin.docs.pages.edit', $page),
            'autosave_url' => route('admin.docs.pages.autosave.update', $page),
            'preview_url' => route('admin.docs.pages.preview', $page),
        ]);
    }

    /**
     * Shared by save, update and autosave. An empty slug is left to the writer (new page: derived
     * from the title; existing page: kept). A page moved to another category goes last there.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function prepare(DocPage $page, array $data): array
    {
        if (empty($data['slug'])) {
            unset($data['slug']);
        }

        $categoryId = (int) $data['doc_category_id'];

        if (! $page->exists || $categoryId !== (int) $page->doc_category_id) {
            $data['position'] = $this->order->nextPosition(DocPage::query()->where('doc_category_id', $categoryId));
        }

        return $data;
    }

    private function message(DocPage $page, string $verb): string
    {
        return $page->isPublished() ? "Page {$verb} and published." : 'Draft saved.';
    }

    /**
     * Product groups for the category picker. A page's product always follows its category.
     *
     * @return list<array{product: array{id: int, name: string}, categories: list<array{id: int, name: string}>}>
     */
    private function categoryOptions(): array
    {
        return DocProduct::query()
            ->with('categories:id,doc_product_id,name')
            ->orderBy('position')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (DocProduct $product) => [
                'product' => ['id' => $product->id, 'name' => $product->name],
                'categories' => $product->categories
                    ->map(fn (DocCategory $category) => ['id' => $category->id, 'name' => $category->name])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }
}
