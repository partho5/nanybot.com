<?php

namespace App\Http\Controllers\Docs;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Docs\PreviewDocPageRequest;
use App\Models\DocCategory;
use App\Models\DocPage;
use App\Models\DocProduct;
use App\Services\Docs\DocMarkdown;
use App\Services\Docs\DocPageWriter;
use App\Support\Schema;
use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Public docs (/docs) plus the admin previews of a page. Previews render the same
 * page view in preview mode, so what the editor sees is what readers get.
 */
class DocsController extends Controller
{
    public function __construct(private DocPageWriter $writer, private DocMarkdown $markdown) {}

    public function hub(): View
    {
        $products = $this->visibleProducts();
        $url = route('docs.index');

        $seo = Seo::make('Docs', 'Documentation for every nanybot product.', $url)
            ->addSchema([
                '@type' => 'CollectionPage',
                '@id' => $url.'#webpage',
                'name' => 'Docs',
                'url' => $url,
                'isPartOf' => ['@id' => Schema::base().'/#website'],
                'mainEntity' => [
                    '@type' => 'ItemList',
                    'itemListElement' => $products->values()->map(fn (DocProduct $p, int $i) => [
                        '@type' => 'ListItem',
                        'position' => $i + 1,
                        'url' => $p->url(),
                        'name' => $p->name,
                    ])->all(),
                ],
            ])
            ->addSchema(Schema::breadcrumbs([['Home', route('home')], ['Docs', $url]]));

        return view('docs.hub', [
            'seo' => $seo,
            'products' => $products,
            'product' => null,
            'otherProducts' => $products,
        ]);
    }

    public function product(DocProduct $product): View
    {
        abort_unless($product->is_visible, 404);

        $sidebar = $this->sidebar($product);
        $pages = $sidebar->flatMap(fn ($category) => $category->pages);

        $startHere = $pages->filter(fn (DocPage $p) => $p->show_on_home)->take(4)->values();
        $recent = $pages->sortByDesc(fn (DocPage $p) => $p->updated_at?->getTimestamp())->take(5)->values();

        $url = $product->url();
        $seo = Seo::make($product->name.' Docs', $this->limit($product->description ?: $product->intro ?: "Documentation for {$product->name}."), $url)
            ->addSchema([
                '@type' => 'CollectionPage',
                '@id' => $url.'#webpage',
                'name' => $product->name.' Docs',
                'url' => $url,
                'isPartOf' => ['@id' => Schema::base().'/#website'],
                'about' => ['@id' => $url.'#software'],
                'mainEntity' => [
                    '@type' => 'ItemList',
                    'itemListElement' => $pages->values()->map(fn (DocPage $p, int $i) => [
                        '@type' => 'ListItem',
                        'position' => $i + 1,
                        'name' => $p->title,
                        'url' => route('docs.page', [$product, $p]),
                    ])->all(),
                ],
            ])
            ->addSchema(Schema::softwareApplication($product))
            ->addSchema(Schema::breadcrumbs([['Home', route('home')], ['Docs', route('docs.index')], [$product->name, $url]]));

        return view('docs.product', [
            'seo' => $seo,
            'product' => $product,
            'sidebar' => $sidebar,
            'startHere' => $startHere,
            'recent' => $recent,
            'otherProducts' => $this->visibleProducts($product),
        ]);
    }

    public function show(DocProduct $product, DocPage $page): View|Response
    {
        abort_unless($product->is_visible && $page->isPublished(), 404);

        $page->setRelation('product', $product)->load('category');
        $sidebar = $this->sidebar($product);
        [$prev, $next] = $this->neighbours($sidebar, $page);

        return $this->renderPage($product, $page, $sidebar, $prev, $next);
    }

    /** Plain Markdown copy of a page, for LLMs. Same rules as the page itself: published, visible product. */
    public function markdown(DocProduct $product, DocPage $page): Response
    {
        abort_unless($product->is_visible && $page->isPublished(), 404);

        return response($this->markdown->page($product, $page), 200, [
            'Content-Type' => 'text/markdown; charset=utf-8',
            'X-Robots-Tag' => 'noindex',
        ]);
    }

    /** Every published page of one product as a single plain-text file, for LLMs. */
    public function llmsFull(DocProduct $product): Response
    {
        abort_unless($product->is_visible, 404);

        return response($this->markdown->product($product), 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
        ]);
    }

    public function search(Request $request, DocProduct $product): View
    {
        abort_unless($product->is_visible, 404);

        $q = trim(Str::limit((string) $request->query('q', ''), 200, ''));
        $results = collect();

        if (mb_strlen($q) >= 2) {
            $results = DocPage::query()
                ->select('doc_pages.*')
                ->selectRaw(
                    "ts_headline('english', regexp_replace(body_html, '<[^>]+>', ' ', 'g'), websearch_to_tsquery('english', ?), 'StartSel=[[[, StopSel=]]], MaxFragments=1, MaxWords=30, MinWords=12') AS snippet",
                    [$q],
                )
                ->published()
                ->where('doc_product_id', $product->id)
                ->whereRaw("search_vector @@ websearch_to_tsquery('english', ?)", [$q])
                ->orderByRaw("ts_rank(search_vector, websearch_to_tsquery('english', ?)) DESC", [$q])
                ->with('category:id,name')
                ->limit(30)
                ->get();

            $results->each(fn (DocPage $page) => $page->setAttribute('snippet_html', $this->highlight((string) $page->getAttribute('snippet'))));
        }

        $seo = Seo::make(
            $q !== '' ? "Search: {$q}" : 'Search',
            "Search the {$product->name} documentation.",
            route('docs.search', $product),
        )->noindex();

        return view('docs.search', [
            'seo' => $seo,
            'product' => $product,
            'sidebar' => $this->sidebar($product),
            'otherProducts' => $this->visibleProducts($product),
            'q' => $q,
            'results' => $results,
        ]);
    }

    /** Admin preview of a saved page: any product, any status. Never cached, never indexed. */
    public function preview(DocPage $page): View|Response
    {
        $page->load(['product', 'category']);
        $product = $page->product;
        $sidebar = $this->sidebar($product);
        [$prev, $next] = $this->neighbours($sidebar, $page);

        $editUrl = Route::has('admin.docs.pages.edit') ? route('admin.docs.pages.edit', $page) : null;

        return $this->renderPage($product, $page, $sidebar, $prev, $next, preview: true, editUrl: $editUrl);
    }

    /**
     * Unsaved preview: the editor's form data run through DocPageWriter::preview(), entirely in memory.
     * Nothing is persisted, cached or indexable.
     */
    public function previewUnsaved(PreviewDocPageRequest $request): View|Response
    {
        $data = $request->validated();
        $saved = isset($data['page_id']) ? DocPage::query()->find($data['page_id']) : null;
        $page = $saved ?? new DocPage;

        $title = trim((string) ($data['title'] ?? '')) ?: 'Untitled';
        $categoryId = (int) $data['doc_category_id'];
        $productId = DocCategory::query()->whereKey($categoryId)->value('doc_product_id');

        $this->writer->preview($page, [
            'doc_category_id' => $categoryId,
            'title' => $title,
            // Same slug rules as a save (unique within the product, reserved words skipped).
            'slug' => $this->writer->uniqueSlug((string) ($data['slug'] ?? '') ?: $title, (int) $productId, $saved?->id),
            'lead' => ($data['lead'] ?? null) ?: null,
            'meta_description' => ($data['meta_description'] ?? null) ?: null,
            'body' => (string) ($data['body'] ?? ''),
            'status' => $data['status'] ?? 'draft',
        ]);
        $page->updated_at = $saved?->updated_at ?? now();

        $product = $page->product;
        $sidebar = $this->sidebar($product);
        [$prev, $next] = $this->neighbours($sidebar, $page);

        $editUrl = $saved && Route::has('admin.docs.pages.edit') ? route('admin.docs.pages.edit', $saved) : null;

        return $this->renderPage(
            $product,
            $page,
            $sidebar,
            $prev,
            $next,
            preview: true,
            editUrl: $editUrl,
            previewLabel: $saved ? 'Preview' : 'Unsaved preview',
        );
    }

    /**
     * The one page template: SEO, breadcrumbs, TOC and prev/next. Previews send no-store + noindex.
     *
     * @param  Collection<int, DocCategory>  $sidebar
     */
    private function renderPage(
        DocProduct $product,
        DocPage $page,
        Collection $sidebar,
        ?DocPage $prev,
        ?DocPage $next,
        bool $preview = false,
        ?string $editUrl = null,
        string $previewLabel = 'Preview',
    ): View|Response {
        $url = route('docs.page', [$product, $page]);
        $description = $this->pageDescription($page);

        $seo = Seo::make($page->title.' · '.$product->name.' Docs', $description, $url)
            ->addSchema($this->techArticle($product, $page, $url, $description))
            ->addSchema(Schema::breadcrumbs([
                ['Home', route('home')],
                ['Docs', route('docs.index')],
                [$product->name, $product->url()],
                [$page->title, $url],
            ]));

        if ($preview) {
            $seo->noindex();
        } else {
            $seo->links[] = ['rel' => 'alternate', 'type' => 'text/markdown', 'href' => route('docs.page.markdown', [$product, $page]), 'title' => 'Markdown'];
        }

        $view = view('docs.page', [
            'seo' => $seo,
            'product' => $product,
            'page' => $page,
            'category' => $page->category,
            'sidebar' => $sidebar,
            'prev' => $prev,
            'next' => $next,
            'otherProducts' => $this->visibleProducts($product),
            'toc' => collect($page->toc ?? [])->filter(fn ($item) => in_array($item['level'] ?? 0, [2, 3], true))->values(),
            'preview' => $preview,
            'previewLabel' => $previewLabel,
            'editUrl' => $editUrl,
        ]);

        if (! $preview) {
            return $view;
        }

        // Admin-only and never stored anywhere: not by browsers, proxies or crawlers.
        return response($view)->withHeaders([
            'Cache-Control' => 'no-store, private',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    /**
     * The product's sidebar in one query: categories (by position) with their published pages
     * (by position). Empty categories are dropped. Each page gets its category attached so the
     * views never lazy-load.
     *
     * @return Collection<int, DocCategory>
     */
    private function sidebar(DocProduct $product): Collection
    {
        return $product->categories()
            ->with(['pages' => fn ($q) => $q->published()
                ->orderBy('position')
                ->orderBy('id')
                ->select(['id', 'doc_category_id', 'title', 'slug', 'lead', 'show_on_home', 'position', 'updated_at'])])
            ->get(['id', 'name', 'slug', 'description', 'position'])
            ->each(fn (DocCategory $category) => $category->pages->each->setRelation('category', $category))
            ->filter(fn (DocCategory $category) => $category->pages->isNotEmpty())
            ->values();
    }

    /**
     * Previous and next published page across the flattened sidebar. A draft has no neighbours.
     *
     * @param  Collection<int, DocCategory>  $sidebar
     * @return array{0: ?DocPage, 1: ?DocPage}
     */
    private function neighbours(Collection $sidebar, DocPage $page): array
    {
        if (! $page->exists || ! $page->isPublished()) {
            return [null, null];
        }

        $flat = $sidebar->flatMap(fn (DocCategory $category) => $category->pages)->values();
        $index = $flat->search(fn (DocPage $p) => $p->id === $page->id);

        if ($index === false) {
            return [null, null];
        }

        return [$flat->get($index - 1), $flat->get($index + 1)];
    }

    /** @return Collection<int, DocProduct> */
    private function visibleProducts(?DocProduct $except = null): Collection
    {
        return DocProduct::query()
            ->visible()
            ->when($except, fn ($q) => $q->whereKeyNot($except->id))
            ->orderBy('position')
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'description', 'position']);
    }

    /** meta_description, then lead, then the start of the body text. */
    private function pageDescription(DocPage $page): string
    {
        if ($page->meta_description) {
            return $this->limit($page->meta_description);
        }

        if ($page->lead) {
            return $this->limit($page->lead);
        }

        $text = html_entity_decode(strip_tags((string) $page->body_html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return $this->limit(trim((string) preg_replace('/\s+/u', ' ', $text)));
    }

    /** @return array<string, mixed> */
    private function techArticle(DocProduct $product, DocPage $page, string $url, string $description): array
    {
        return array_filter([
            '@type' => 'TechArticle',
            '@id' => $url.'#article',
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
            'headline' => Str::limit($page->title, 110, ''),
            'description' => $description,
            'url' => $url,
            'datePublished' => $page->published_at?->toAtomString(),
            'dateModified' => $page->updated_at?->toAtomString(),
            'articleSection' => $page->category?->name,
            'isPartOf' => ['@id' => Schema::base().'/#website'],
            'publisher' => ['@id' => Schema::base().'/#organization'],
            'inLanguage' => 'en',
            'about' => [
                '@type' => 'SoftwareApplication',
                '@id' => $product->url().'#software',
                'name' => $product->name,
            ],
            'wordCount' => $page->word_count ?: null,
        ]);
    }

    /**
     * Escapes database text before any markup is added. ts_headline's [[[ ]]] markers become <mark>.
     * Entities are decoded first so that stored text is escaped exactly once.
     */
    private function highlight(string $raw): HtmlString
    {
        $escaped = e(html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        return new HtmlString(str_replace(['[[[', ']]]'], ['<mark>', '</mark>'], $escaped));
    }

    /** Descriptions stay within 160 characters and are cut at a word boundary. */
    private function limit(string $text): string
    {
        if (mb_strlen($text) <= 159) {
            return $text;
        }

        $cut = mb_substr($text, 0, 159);

        // Landed mid-word: back up to the last space (unless the text is one long word).
        if (! preg_match('/\s/u', mb_substr($text, 159, 1)) && ($space = mb_strrpos($cut, ' ')) !== false) {
            $cut = mb_substr($cut, 0, $space);
        }

        return rtrim($cut, " \t\n,;:.-–—").'…';
    }
}
