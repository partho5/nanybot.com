<?php

namespace App\Observers;

use App\Models\Article;
use App\Services\Blog\ImageCleaner;
use App\Services\Blog\PageCache;

class ArticleObserver
{
    public function __construct(private PageCache $pageCache, private ImageCleaner $images) {}

    public function saved(Article $article): void
    {
        // A replaced featured image goes only if nothing else uses it and it is
        // not in the Files library (it may be reused by another article).
        if ($article->wasChanged('featured_image') && $article->getOriginal('featured_image')) {
            $this->images->purgeUnused([$article->getOriginal('featured_image')]);
        }

        $this->pageCache->flush();
    }

    public function deleted(Article $article): void
    {
        // Featured and body images, unless another article, an avatar or the Files library keeps them.
        $this->images->purgeUnused([
            ...($article->featured_image ? [$article->featured_image] : []),
            ...$this->images->urlsIn($article->body),
        ]);

        $this->pageCache->flush();
    }
}
