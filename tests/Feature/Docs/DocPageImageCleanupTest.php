<?php

namespace Tests\Feature\Docs;

use App\Models\Article;
use App\Models\DocCategory;
use App\Models\DocPage;
use App\Models\DocProduct;
use App\Models\User;
use App\Services\Blog\ArticleWriter;
use App\Services\Blog\ImageCleaner;
use App\Services\Docs\DocPageWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DocPageImageCleanupTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = 'https://res.cloudinary.com/demo/image/upload/v1/nanybot/';

    private User $author;

    private DocCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.cloudinary' => [
            'cloud_name' => 'demo', 'api_key' => 'k', 'api_secret' => 's', 'upload_preset' => 'p', 'folder' => 'nanybot',
        ]]);
        Http::fake();

        $this->author = User::factory()->author()->create();
        $product = DocProduct::factory()->create();
        $this->category = DocCategory::factory()->create(['doc_product_id' => $product->id]);
    }

    private function img(string $name): string
    {
        return '<img src="'.self::BASE.$name.'.jpg" alt="x" width="10" height="10">';
    }

    private function writePage(?DocPage $page, string $body, array $extra = []): DocPage
    {
        return app(DocPageWriter::class)->save($page ?? new DocPage, [
            'doc_category_id' => $this->category->id,
            'title' => 'Guide',
            'body' => $body,
            ...$extra,
        ]);
    }

    private function writeArticle(?Article $article, string $body): Article
    {
        return app(ArticleWriter::class)->save($article ?? new Article, [
            'author_id' => $this->author->id,
            'title' => 'Article',
            'body' => $body,
            'status' => 'draft',
        ]);
    }

    /** @return list<string> public ids sent to Cloudinary's destroy endpoint */
    private function destroyed(): array
    {
        return Http::recorded()
            ->filter(fn (array $pair) => str_contains($pair[0]->url(), '/image/destroy'))
            ->map(fn (array $pair) => $pair[0]->data()['public_id'])
            ->values()
            ->all();
    }

    public function test_an_image_used_only_by_a_doc_page_is_not_purged_when_an_article_drops_it(): void
    {
        $article = $this->writeArticle(null, $this->img('shared'));
        $this->writePage(null, '<p>Docs</p>'.$this->img('shared'));

        $this->writeArticle($article, '<p>no image now</p>');

        $this->assertSame([], $this->destroyed());
    }

    public function test_an_image_used_by_a_doc_page_is_not_purged_when_the_article_is_deleted(): void
    {
        $article = $this->writeArticle(null, $this->img('shared'));
        $this->writePage(null, $this->img('shared'));

        $article->delete();

        $this->assertSame([], $this->destroyed());
    }

    public function test_an_image_dropped_from_a_doc_page_body_is_purged_when_nothing_else_uses_it(): void
    {
        $page = $this->writePage(null, $this->img('keep').$this->img('gone'));
        $this->assertSame([], $this->destroyed());

        $this->writePage($page, $this->img('keep'));

        $this->assertSame(['nanybot/gone'], $this->destroyed());
    }

    public function test_an_uploaded_image_is_kept_while_a_doc_page_uses_it(): void
    {
        $page = $this->writePage(null, $this->img('used'), [
            'uploaded_images' => [self::BASE.'used.jpg', self::BASE.'unused.jpg'],
        ]);
        $this->assertSame(['nanybot/unused'], $this->destroyed());

        Http::fake();
        $this->writePage($page, $this->img('used'), ['uploaded_images' => [self::BASE.'used.jpg']]);

        $this->assertSame([], $this->destroyed());
    }

    public function test_deleting_a_doc_page_purges_its_body_images_unless_they_are_used_elsewhere(): void
    {
        $this->writeArticle(null, $this->img('elsewhere'));
        $page = $this->writePage(null, $this->img('one').$this->img('elsewhere'));

        $page->delete();

        $this->assertSame(['nanybot/one'], $this->destroyed());
    }

    public function test_image_cleaner_lists_the_doc_pages_using_an_image(): void
    {
        $page = $this->writePage(null, $this->img('listed'));
        $this->writePage(null, '<p>no image</p>');

        $using = app(ImageCleaner::class)->docPagesUsing('nanybot/listed');

        $this->assertCount(1, $using);
        $this->assertSame($page->id, $using->first()->id);
        $this->assertTrue(app(ImageCleaner::class)->isReferenced('nanybot/listed'));
    }
}
