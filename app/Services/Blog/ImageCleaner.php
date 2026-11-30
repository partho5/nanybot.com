<?php

namespace App\Services\Blog;

use App\Models\Article;
use App\Models\DocPage;
use App\Models\Media;
use App\Models\User;
use App\Services\CloudinaryService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Removes images from Cloudinary once nothing on the site uses them any more.
 *
 * Callers pass candidate URLs after the new state is saved; an image is only
 * deleted when no article body, featured image or avatar still points at it,
 * so a URL reused elsewhere (or submitted by a client) can never take down
 * a live image. Only images in our own Cloudinary cloud are ever touched, and
 * never one in the Files library: those stay until someone deletes them there.
 */
class ImageCleaner
{
    public function __construct(private CloudinaryService $cloudinary) {}

    /**
     * Our Cloudinary image URLs found anywhere in a body (HTML or Markdown).
     *
     * @return list<string>
     */
    public function urlsIn(?string $content): array
    {
        if (! $content || ! preg_match_all('#https://res\.cloudinary\.com/[^\s"\'<>()\\\\]+#i', $content, $m)) {
            return [];
        }

        return array_values(array_unique(array_filter(
            array_map(fn ($u) => html_entity_decode($u), $m[0]),
            fn ($u) => $this->owns($u),
        )));
    }

    /**
     * Delete each candidate that is no longer referenced anywhere.
     *
     * @param  iterable<string>  $urls
     */
    public function purgeUnused(iterable $urls): void
    {
        $done = [];

        foreach ($urls as $url) {
            $id = is_string($url) && $this->owns($url) ? $this->cloudinary->extractPublicId($url) : null;

            if ($id === null || isset($done[$id])) {
                continue;
            }
            $done[$id] = true;

            if (! Media::where('public_id', $id)->exists() && ! $this->isReferenced($id)) {
                $this->cloudinary->delete($url);
            }
        }
    }

    private function owns(string $url): bool
    {
        $cloud = config('services.cloudinary.cloud_name');

        return $cloud && str_contains($url, "res.cloudinary.com/{$cloud}/image/upload/");
    }

    public function isReferenced(string $publicId): bool
    {
        return $this->articlesUsingQuery($publicId)->exists()
            || $this->docPagesUsingQuery($publicId)->exists()
            || $this->avatarsUsing($publicId) > 0;
    }

    /**
     * Articles whose body or featured image points at this asset.
     *
     * @return Collection<int, Article>
     */
    public function articlesUsing(string $publicId): Collection
    {
        return $this->articlesUsingQuery($publicId)->orderBy('title')->get(['id', 'title', 'slug', 'status', 'author_id']);
    }

    /**
     * Docs pages whose body or body_html points at this asset.
     *
     * @return Collection<int, DocPage>
     */
    public function docPagesUsing(string $publicId): Collection
    {
        return $this->docPagesUsingQuery($publicId)
            ->with('product:id,name')
            ->orderBy('title')
            ->get(['id', 'title', 'slug', 'doc_product_id', 'status']);
    }

    public function avatarsUsing(string $publicId): int
    {
        return User::query()->where('avatar', 'like', $this->like($publicId))->count();
    }

    /** @return Builder<Article> */
    private function articlesUsingQuery(string $publicId)
    {
        $needle = $this->like($publicId);

        return Article::query()
            ->where(fn ($q) => $q->where('body', 'like', $needle)
                ->orWhere('body_html', 'like', $needle)
                ->orWhere('featured_image', 'like', $needle));
    }

    /** @return Builder<DocPage> */
    private function docPagesUsingQuery(string $publicId)
    {
        $needle = $this->like($publicId);

        return DocPage::query()
            ->where(fn ($q) => $q->where('body', 'like', $needle)
                ->orWhere('body_html', 'like', $needle));
    }

    private function like(string $publicId): string
    {
        return '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $publicId).'%';
    }
}
