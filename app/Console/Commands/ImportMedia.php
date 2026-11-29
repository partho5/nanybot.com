<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Services\Blog\ImageCleaner;
use App\Services\Blog\MediaLibrary;
use Illuminate\Console\Command;

/**
 * One-off (safe to re-run): adds every image already used in articles to the
 * Files library, so it is not empty on day one. Avatars are left out.
 */
class ImportMedia extends Command
{
    protected $signature = 'media:import';

    protected $description = 'Add images already used in articles to the Files library';

    public function handle(ImageCleaner $images, MediaLibrary $library): int
    {
        $added = 0;

        Article::query()->select(['id', 'body', 'featured_image', 'author_id'])->lazyById()
            ->each(function (Article $article) use ($images, $library, &$added) {
                $urls = $images->urlsIn($article->body);

                if ($article->featured_image) {
                    $urls[] = $article->featured_image;
                }

                foreach (array_unique($urls) as $url) {
                    $media = $library->recordUrl($url, $article->author_id);
                    $added += $media?->wasRecentlyCreated ? 1 : 0;
                }
            });

        $this->info("Added {$added} file(s) to the Files library.");

        return self::SUCCESS;
    }
}
