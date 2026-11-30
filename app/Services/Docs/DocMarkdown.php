<?php

namespace App\Services\Docs;

use App\Models\DocCategory;
use App\Models\DocPage;
use App\Models\DocProduct;
use App\Support\Markdown;
use Illuminate\Support\Collection;

/** Markdown copies of docs, for the per-page `.md` route and the per-product `llms-full.txt`. */
class DocMarkdown
{
    /** One page: title, product line, lead, body. */
    public function page(DocProduct $product, DocPage $page): string
    {
        return $this->join([
            "# {$page->title}",
            "Product: {$product->name} · {$product->url()}",
            $this->lead($page),
            Markdown::fromHtml($page->body_html),
        ]);
    }

    /** Every published page of the product in sidebar order, under one heading each. */
    public function product(DocProduct $product): string
    {
        $parts = ["# {$product->name} Docs"];

        foreach ([$product->description, $product->intro] as $text) {
            $text = trim((string) $text);
            if ($text !== '') {
                $parts[] = $text;
            }
        }

        foreach ($this->pages($product) as $page) {
            $parts[] = $this->join([
                "## {$page->title}",
                'Source: '.route('docs.page', [$product, $page]),
                $this->lead($page),
                Markdown::fromHtml($page->body_html),
            ]);
        }

        return $this->join($parts);
    }

    /** @return Collection<int, DocPage> published pages by category position, then page position */
    private function pages(DocProduct $product): Collection
    {
        return $product->categories()
            ->with(['pages' => fn ($q) => $q->published()->orderBy('position')->orderBy('id')])
            ->get()
            ->flatMap(fn (DocCategory $category) => $category->pages)
            ->values();
    }

    private function lead(DocPage $page): ?string
    {
        // Skipped when the lead is only the body's own first paragraph (auto-filled), so it is not printed twice.
        return $page->leadIsSeparate() ? trim((string) $page->lead) : null;
    }

    /** @param  array<int, ?string>  $blocks */
    private function join(array $blocks): string
    {
        $blocks = array_filter(array_map(fn (?string $b) => $b === null ? '' : trim($b), $blocks), fn (string $b) => $b !== '');

        return implode("\n\n", $blocks)."\n";
    }
}
