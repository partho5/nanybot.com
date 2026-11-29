<?php

namespace Tests\Feature\Blog;

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutosaveTest extends TestCase
{
    use RefreshDatabase;

    private User $author;

    protected function setUp(): void
    {
        parent::setUp();

        $this->author = User::factory()->author()->create();
    }

    /** @return array<string, mixed> */
    private function draft(array $overrides = []): array
    {
        return [
            'title' => 'Autosaved draft',
            'body' => '<p>Work in progress.</p>',
            'status' => 'draft',
            ...$overrides,
        ];
    }

    public function test_first_autosave_creates_a_draft_and_returns_json(): void
    {
        $res = $this->actingAs($this->author)
            ->postJson('/admin/articles/autosave', $this->draft())
            ->assertOk()
            ->assertJsonStructure(['slug', 'updated_at', 'edit_url', 'autosave_url', 'preview_url']);

        $article = Article::sole();
        $this->assertSame(ArticleStatus::Draft, $article->status);
        $this->assertSame($this->author->id, $article->author_id);
        $this->assertSame($article->slug, $res->json('slug'));
        $this->assertSame(route('admin.articles.edit', $article), $res->json('edit_url'));
    }

    public function test_later_autosaves_update_the_same_draft(): void
    {
        $article = Article::factory()->draft()->create(['author_id' => $this->author->id]);

        $this->actingAs($this->author)
            ->putJson("/admin/articles/{$article->slug}/autosave", $this->draft(['body' => '<p>Second pass.</p>']))
            ->assertOk();

        $this->assertSame(1, Article::count());
        $this->assertStringContainsString('Second pass.', $article->fresh()->body);
    }

    public function test_autosave_never_publishes(): void
    {
        $this->actingAs($this->author)
            ->postJson('/admin/articles/autosave', $this->draft(['status' => 'published']))
            ->assertStatus(409);

        $this->assertSame(0, Article::count());
    }

    public function test_published_and_scheduled_articles_are_not_autosaved(): void
    {
        foreach ([
            Article::factory()->published()->create(['author_id' => $this->author->id]),
            Article::factory()->scheduled(now()->addDay())->create(['author_id' => $this->author->id]),
        ] as $article) {
            $before = $article->body;

            $this->actingAs($this->author)
                ->putJson("/admin/articles/{$article->slug}/autosave", $this->draft(['body' => '<p>Half done.</p>']))
                ->assertStatus(409);

            $this->assertSame($before, $article->fresh()->body);
        }
    }

    public function test_authors_cannot_autosave_someone_elses_draft(): void
    {
        $theirs = Article::factory()->draft()->create();

        $this->actingAs($this->author)
            ->putJson("/admin/articles/{$theirs->slug}/autosave", $this->draft())
            ->assertForbidden();
    }

    public function test_validation_errors_come_back_as_json(): void
    {
        $this->actingAs($this->author)
            ->postJson('/admin/articles/autosave', $this->draft(['title' => '']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('title');
    }

    public function test_guests_cannot_autosave(): void
    {
        $this->postJson('/admin/articles/autosave', $this->draft())->assertUnauthorized();
    }
}
