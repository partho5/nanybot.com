<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Models\DocPage;
use App\Models\DocProduct;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

/** llms.txt: a plain-text index of the site for LLM crawlers. */
class LlmsTxtController extends Controller
{
    private const MAX_DOC_PAGES = 500;

    public function __invoke(): Response
    {
        $name = config('blog.name');

        $lines = [
            "# {$name}",
            '',
            '> '.config('blog.tagline'),
            '',
            '## Key Pages',
            '- Homepage: '.url('/'),
            '- Face Branding (an online presence framework for service providers: talk for 2 minutes a day, and it makes your potential customers choose you over your competitors): '.url('face-branding').'/',
            '- Face Branding prices (every plan, in US dollars per month): '.url('face-branding/pricing'),
            '- Nany Social (post content you already have to your social media, on schedule, from one calendar): '.url('nany-social').'/',
            '- Nany Social prices (every plan, in US dollars per month): '.url('nany-social/pricing'),
            '- Blog: '.route('blog.index'),
            '- RSS feed: '.route('blog.feed'),
            '- Sitemap: '.route('sitemap'),
        ];

        $products = DocProduct::query()
            ->visible()
            ->orderBy('position')
            ->get(['id', 'name', 'slug', 'description']);

        if ($products->isNotEmpty()) {
            $lines[] = '- Docs: '.route('docs.index');
            array_push($lines, ...$this->documentation($products));
        }

        $categories = Category::query()
            ->whereHas('articles', fn ($q) => $q->published())
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        if ($categories->isNotEmpty()) {
            $lines[] = '';
            $lines[] = '## Categories';
            foreach ($categories as $category) {
                $lines[] = "- {$category->name}: ".$category->url();
            }
        }

        $articles = Article::query()
            ->published()
            ->with(['author:id,name', 'category:id,name', 'tags:id,name'])
            ->select(['id', 'author_id', 'category_id', 'title', 'slug', 'excerpt', 'meta_description', 'read_time_minutes', 'published_at'])
            ->orderByDesc('published_at')
            ->limit(500)
            ->get();

        if ($articles->isNotEmpty()) {
            $lines[] = '';
            $lines[] = '## Articles';

            foreach ($articles as $article) {
                $desc = preg_replace('/\s+/', ' ', trim(strip_tags($article->excerpt ?: $article->meta_description ?: '')));
                $desc = $desc !== '' ? str($desc)->limit(200)->toString() : "A {$article->read_time_minutes}-minute read.";

                $lines[] = '';
                $lines[] = "### {$article->title}";
                $lines[] = '- URL: '.$article->url();
                $lines[] = '- Markdown: '.route('blog.markdown', $article);
                if ($article->author) {
                    $lines[] = "- Author: {$article->author->name}";
                }
                if ($article->category) {
                    $lines[] = "- Category: {$article->category->name}";
                }
                if ($article->tags->isNotEmpty()) {
                    $lines[] = '- Keywords: '.$article->tags->pluck('name')->implode(', ');
                }
                $lines[] = "- {$desc}";
            }
        }

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
        ]);
    }

    /**
     * One block per visible product (by position), then its published pages in category and page order.
     * Pages are capped at MAX_DOC_PAGES across all products, like articles.
     *
     * @param  Collection<int, DocProduct>  $products
     * @return list<string>
     */
    private function documentation(Collection $products): array
    {
        $pagesByProduct = DocPage::query()
            ->published()
            ->whereIn('doc_product_id', $products->modelKeys())
            ->with('category:id,position')
            ->select(['id', 'doc_product_id', 'doc_category_id', 'title', 'slug', 'lead', 'position'])
            ->get()
            ->groupBy('doc_product_id');

        $lines = ['', '## Documentation'];
        $budget = self::MAX_DOC_PAGES;

        foreach ($products as $product) {
            $lines[] = '';
            $lines[] = "### {$product->name}";
            $lines[] = '- URL: '.$product->url();

            $description = $this->oneLine($product->description);
            if ($description !== '') {
                $lines[] = $description;
            }

            $lines[] = '- All pages in one file: '.route('docs.llms-full', $product);

            $pages = $pagesByProduct->get($product->id, collect())
                ->sortBy([['category.position', 'asc'], ['position', 'asc']])
                ->take($budget);
            $budget -= $pages->count();

            foreach ($pages as $page) {
                $lead = str($this->oneLine($page->lead))->limit(200, '')->toString();

                $lines[] = "- [{$page->title}](".route('docs.page.markdown', [$product, $page]).')'.($lead !== '' ? ": {$lead}" : '');
            }
        }

        return $lines;
    }

    private function oneLine(?string $text): string
    {
        return trim(preg_replace('/\s+/', ' ', (string) $text));
    }
}
