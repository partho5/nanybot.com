<?php

namespace Tests\Feature\Blog;

use App\Models\Article;
use App\Models\Media;
use App\Models\User;
use App\Services\Blog\ArticleWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MediaLibraryTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = 'https://res.cloudinary.com/demo/image/upload/v1/nanybot/';

    private User $admin;

    private User $author;

    private User $otherAuthor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['services.cloudinary' => [
            'cloud_name' => 'demo', 'api_key' => 'k', 'api_secret' => 's', 'upload_preset' => 'p', 'folder' => 'nanybot',
        ]]);
        Http::fake();

        $this->admin = User::factory()->admin()->create();
        $this->author = User::factory()->author()->create();
        $this->otherAuthor = User::factory()->author()->create();
    }

    /** @return list<string> "type:public_id" sent to Cloudinary's destroy endpoints */
    private function destroyed(): array
    {
        return Http::recorded()
            ->filter(fn (array $pair) => str_contains($pair[0]->url(), '/destroy'))
            ->map(fn (array $pair) => (str_contains($pair[0]->url(), '/raw/') ? 'raw:' : 'image:').$pair[0]->data()['public_id'])
            ->values()
            ->all();
    }

    private function media(string $name, ?User $by = null): Media
    {
        return Media::factory()->create([
            'public_id' => "nanybot/{$name}",
            'url' => self::BASE."{$name}.jpg",
            'original_filename' => $name,
            'uploaded_by' => ($by ?? $this->author)->id,
        ]);
    }

    /** @return array<string, mixed> a Cloudinary upload response, signed with the test secret */
    private function upload(string $publicId = 'nanybot/fresh', array $overrides = []): array
    {
        return [
            'public_id' => $publicId,
            'version' => 1712345678,
            'signature' => sha1("public_id={$publicId}&version=1712345678s"),
            'resource_type' => 'image',
            'secure_url' => "https://res.cloudinary.com/demo/image/upload/v1712345678/{$publicId}.png",
            'format' => 'png',
            'original_filename' => 'Fresh Photo',
            'bytes' => 2048,
            'width' => 800,
            'height' => 600,
            ...$overrides,
        ];
    }

    private function save(?Article $article, array $data): Article
    {
        return app(ArticleWriter::class)->save($article ?? new Article, [
            'author_id' => $this->author->id,
            'title' => 'T',
            'body' => '<p>a</p>',
            'status' => 'draft',
            ...$data,
        ]);
    }

    // ── Listing ─────────────────────────────────────────────────────────

    public function test_authors_see_every_file_including_other_peoples(): void
    {
        $this->media('mine');
        $this->media('theirs', $this->otherAuthor);

        $this->actingAs($this->author)->get('/admin/files')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/files/index')
                ->has('files', 2)
                ->where('files.0.name', 'theirs.jpg')
                ->where('files.0.can_edit', false)
                ->where('files.1.can_edit', true));
    }

    public function test_browse_filters_by_type_search_and_unused(): void
    {
        $this->media('sunset');
        $used = $this->media('logo');
        Media::factory()->document('pdf')->create(['original_filename' => 'brochure', 'uploaded_by' => $this->author->id]);
        Media::factory()->document('docx')->create(['original_filename' => 'contract', 'uploaded_by' => $this->author->id]);
        $this->save(null, ['featured_image' => $used->url]);

        $this->actingAs($this->author);

        $this->getJson('/admin/files/browse?type=images')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/admin/files/browse?type=documents')->assertJsonCount(2, 'data');
        $this->getJson('/admin/files/browse?q=sun')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'sunset.jpg');
        $this->getJson('/admin/files/browse?type=unused')->assertJsonCount(3, 'data')
            ->assertJsonMissing(['name' => 'logo.jpg']);
    }

    public function test_guests_cannot_open_files(): void
    {
        $this->get('/admin/files')->assertRedirect('/login');
        $this->getJson('/admin/files/browse')->assertUnauthorized();
    }

    // ── Recording uploads ───────────────────────────────────────────────

    public function test_a_signed_upload_is_recorded(): void
    {
        $this->actingAs($this->author)
            ->postJson('/admin/files', $this->upload())
            ->assertCreated()
            ->assertJsonPath('name', 'Fresh Photo.png')
            ->assertJsonPath('is_image', true);

        $media = Media::sole();
        $this->assertSame('nanybot/fresh', $media->public_id);
        $this->assertSame($this->author->id, $media->uploaded_by);
        $this->assertSame(800, $media->width);
    }

    public function test_recording_the_same_upload_twice_keeps_one_row(): void
    {
        $this->actingAs($this->author);
        $this->postJson('/admin/files', $this->upload())->assertCreated();
        $this->postJson('/admin/files', $this->upload())->assertCreated();

        $this->assertSame(1, Media::count());
    }

    public function test_a_raw_document_upload_takes_its_format_from_the_public_id(): void
    {
        $this->actingAs($this->author)
            ->postJson('/admin/files', $this->upload('nanybot/terms.docx', [
                'resource_type' => 'raw',
                'secure_url' => 'https://res.cloudinary.com/demo/raw/upload/v1712345678/nanybot/terms.docx',
                'format' => null,
                'width' => null,
                'height' => null,
            ]))
            ->assertCreated()
            ->assertJsonPath('is_image', false);

        $this->assertSame('docx', Media::sole()->format);
    }

    public function test_forged_or_foreign_uploads_are_rejected(): void
    {
        $this->actingAs($this->author);

        $this->postJson('/admin/files', $this->upload(overrides: ['signature' => str_repeat('0', 40)]))->assertUnprocessable();
        $this->postJson('/admin/files', $this->upload(overrides: [
            'secure_url' => 'https://res.cloudinary.com/someone-else/image/upload/v1/nanybot/fresh.png',
        ]))->assertUnprocessable();

        $this->assertSame(0, Media::count());
    }

    // ── Editing and deleting ────────────────────────────────────────────

    public function test_only_the_uploader_or_an_admin_can_edit_a_file(): void
    {
        $media = $this->media('photo');

        $this->actingAs($this->otherAuthor)->patchJson("/admin/files/{$media->id}", ['alt' => 'Nope'])->assertForbidden();
        $this->actingAs($this->author)->patchJson("/admin/files/{$media->id}", ['alt' => 'A red bike'])->assertOk();
        $this->actingAs($this->admin)->patchJson("/admin/files/{$media->id}", ['original_filename' => 'bike'])->assertOk();

        $media->refresh();
        $this->assertSame('A red bike', $media->alt);
        $this->assertSame('bike', $media->original_filename);
    }

    public function test_a_file_in_use_cannot_be_deleted_and_lists_where_it_is_used(): void
    {
        $media = $this->media('hero');
        $this->save(null, ['title' => 'Uses hero', 'body' => '<p>x</p><img src="'.$media->url.'" alt="">']);

        $this->actingAs($this->author)
            ->deleteJson("/admin/files/{$media->id}")
            ->assertStatus(409)
            ->assertJsonPath('articles.0.title', 'Uses hero');

        $this->assertModelExists($media);
        $this->assertSame([], $this->destroyed());
    }

    public function test_an_unused_file_is_deleted_from_cloudinary_and_the_library(): void
    {
        $image = $this->media('old');
        $doc = Media::factory()->document('docx')->create(['uploaded_by' => $this->author->id]);

        $this->actingAs($this->author);
        $this->deleteJson("/admin/files/{$image->id}")->assertOk();
        $this->deleteJson("/admin/files/{$doc->id}")->assertOk();

        $this->assertModelMissing($image);
        $this->assertModelMissing($doc);
        $this->assertSame(['image:nanybot/old', "raw:{$doc->public_id}"], $this->destroyed());
    }

    public function test_other_authors_cannot_delete_a_file(): void
    {
        $media = $this->media('photo');

        $this->actingAs($this->otherAuthor)->deleteJson("/admin/files/{$media->id}")->assertForbidden();
        $this->actingAs($this->admin)->deleteJson("/admin/files/{$media->id}")->assertOk();
    }

    // ── Files stay in the library ──────────────────────────────────────

    public function test_library_images_removed_from_an_article_are_kept(): void
    {
        $body = $this->media('body-pic');
        $featured = $this->media('cover');
        $next = $this->media('new-cover');

        $article = $this->save(null, [
            'body' => '<p>x</p><img src="'.$body->url.'" alt="">',
            'featured_image' => $featured->url,
        ]);
        $this->save($article, ['body' => '<p>x</p>', 'featured_image' => $next->url]);
        $article->delete();

        $this->assertSame([], $this->destroyed());
    }

    public function test_a_replaced_featured_image_used_by_another_article_is_kept(): void
    {
        $shared = self::BASE.'shared.jpg';
        $this->save(null, ['featured_image' => $shared]);
        $article = $this->save(null, ['featured_image' => $shared]);

        $this->save($article, ['featured_image' => self::BASE.'other.jpg']);

        $this->assertSame([], $this->destroyed());
    }

    public function test_a_replaced_featured_image_outside_the_library_and_unused_is_still_deleted(): void
    {
        $article = $this->save(null, ['featured_image' => self::BASE.'legacy.jpg']);

        $this->save($article, ['featured_image' => self::BASE.'other.jpg']);

        $this->assertSame(['image:nanybot/legacy'], $this->destroyed());
    }

    // ── Import ──────────────────────────────────────────────────────────

    public function test_import_adds_existing_article_images_once(): void
    {
        $this->save(null, [
            'body' => '<p>x</p><img src="'.self::BASE.'in-body.jpg" alt=""><img src="https://example.com/elsewhere.jpg" alt="">',
            'featured_image' => 'https://res.cloudinary.com/demo/image/upload/c_fill,w_10,h_10/v1/nanybot/cover.jpg',
        ]);

        $this->artisan('media:import')->expectsOutput('Added 2 file(s) to the Files library.')->assertSuccessful();
        $this->artisan('media:import')->expectsOutput('Added 0 file(s) to the Files library.')->assertSuccessful();

        $this->assertEqualsCanonicalizing(['nanybot/in-body', 'nanybot/cover'], Media::pluck('public_id')->all());
        $this->assertSame(self::BASE.'cover.jpg', Media::where('public_id', 'nanybot/cover')->value('url'));
    }
}
