<?php

namespace App\Observers;

use App\Enums\DocPageStatus;
use App\Models\DocPage;
use App\Services\Blog\ImageCleaner;
use App\Services\Blog\PageCache;

class DocPageObserver
{
    public function __construct(private PageCache $pageCache, private ImageCleaner $images) {}

    public function saved(DocPage $page): void
    {
        // Drafts never render publicly, so a draft-only save (autosave, every 3 s) leaves the cache alone.
        if ($page->isPublished() || $this->wasPublished($page)) {
            $this->pageCache->flush();
        }
    }

    public function deleted(DocPage $page): void
    {
        // Body images, unless an article, an avatar, another doc page or the Files library keeps them.
        $this->images->purgeUnused($this->images->urlsIn($page->body));

        if ($this->wasPublished($page)) {
            $this->pageCache->flush();
        }
    }

    /** The status as stored before this save (or, on delete, before the in-memory changes). */
    private function wasPublished(DocPage $page): bool
    {
        $original = $page->getOriginal('status');

        return ($original instanceof DocPageStatus ? $original : DocPageStatus::tryFrom((string) $original))
            === DocPageStatus::Published;
    }
}
