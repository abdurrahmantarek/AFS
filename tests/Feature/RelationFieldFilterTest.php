<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RelationFieldFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_filter_by_related_model_field(): void
    {
        $tech = Category::factory()->create(['name' => 'Tech']);
        $sport = Category::factory()->create(['name' => 'Sport']);

        $match = Article::factory()->create(['category_id' => $tech->id]);
        Article::factory()->create(['category_id' => $sport->id]);

        $this->getJson('/api/v1/articles?filter[category.name][eq]=Tech')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id);
    }

    public function test_filter_by_related_field_with_like(): void
    {
        $author = User::factory()->create(['email' => 'john@company.com']);
        $other = User::factory()->create(['email' => 'jane@gmail.com']);

        $match = Article::factory()->create(['user_id' => $author->id]);
        Article::factory()->create(['user_id' => $other->id]);

        $this->getJson('/api/v1/articles?filter[user.email][like]=company')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id);
    }

    public function test_filter_by_many_to_many_relation_with_in(): void
    {
        $php = Tag::factory()->create(['name' => 'php']);
        $js = Tag::factory()->create(['name' => 'js']);
        $go = Tag::factory()->create(['name' => 'go']);

        $first = Article::factory()->create();
        $first->tags()->attach($php);

        $second = Article::factory()->create();
        $second->tags()->attach($js);

        $third = Article::factory()->create();
        $third->tags()->attach($go);

        $this->getJson('/api/v1/articles?filter[tags.name][in]=php,js')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_filter_by_nested_relation_field(): void
    {
        $john = User::factory()->create(['name' => 'John']);
        $jane = User::factory()->create(['name' => 'Jane']);

        $match = Article::factory()->create();
        Comment::factory()->create(['article_id' => $match->id, 'user_id' => $john->id]);

        $other = Article::factory()->create();
        Comment::factory()->create(['article_id' => $other->id, 'user_id' => $jane->id]);

        $this->getJson('/api/v1/articles?filter[comments.user.name][eq]=John')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id);
    }

    public function test_filter_comments_by_double_nested_relation(): void
    {
        $tech = Category::factory()->create(['name' => 'Tech']);
        $sport = Category::factory()->create(['name' => 'Sport']);

        $techArticle = Article::factory()->create(['category_id' => $tech->id]);
        $sportArticle = Article::factory()->create(['category_id' => $sport->id]);

        $match = Comment::factory()->create(['article_id' => $techArticle->id]);
        Comment::factory()->create(['article_id' => $sportArticle->id]);

        $this->getJson('/api/v1/comments?filter[article.category.name][eq]=Tech')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id);
    }

    public function test_relation_filter_combines_with_direct_filter(): void
    {
        $tech = Category::factory()->create(['name' => 'Tech']);

        $match = Article::factory()->create(['category_id' => $tech->id, 'status' => 'published']);
        Article::factory()->create(['category_id' => $tech->id, 'status' => 'draft']);

        $this->getJson('/api/v1/articles?filter[category.name]=Tech&filter[status]=published')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id);
    }

    public function test_global_search_covers_own_and_related_columns(): void
    {
        $laravelCategory = Category::factory()->create(['name' => 'Laravel Tips']);
        $otherCategory = Category::factory()->create(['name' => 'Cooking']);

        $byTitle = Article::factory()->create([
            'title' => 'Why laravel is great',
            'category_id' => $otherCategory->id,
        ]);

        $byCategory = Article::factory()->create([
            'title' => 'Some random post',
            'content' => 'Nothing to see',
            'category_id' => $laravelCategory->id,
        ]);

        Article::factory()->create([
            'title' => 'Unrelated',
            'content' => 'Nothing to see',
            'category_id' => $otherCategory->id,
        ]);

        $response = $this->getJson('/api/v1/articles?search=laravel')->assertOk();

        $ids = array_column($response->json('data'), 'id');

        $this->assertContains($byTitle->id, $ids);
        $this->assertContains($byCategory->id, $ids);
        $this->assertCount(2, $ids);
    }

    public function test_search_does_not_leak_past_other_filters(): void
    {
        $match = Article::factory()->create(['title' => 'Laravel guide', 'status' => 'published']);
        Article::factory()->create(['title' => 'Laravel draft', 'status' => 'draft']);

        $this->getJson('/api/v1/articles?search=laravel&filter[status]=published')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id);
    }

    public function test_allowed_includes_load_relations(): void
    {
        Article::factory()->create();

        $response = $this->getJson('/api/v1/articles?include=category,user')->assertOk();

        $this->assertArrayHasKey('category', $response->json('data.0'));
        $this->assertArrayHasKey('user', $response->json('data.0'));
    }

    public function test_disallowed_include_fails(): void
    {
        Article::factory()->create();

        $this->getJson('/api/v1/articles?include=comments')
            ->assertStatus(422)
            ->assertJsonValidationErrors('include');
    }

    public function test_filtering_by_disallowed_relation_field_fails(): void
    {
        Article::factory()->create();

        $this->getJson('/api/v1/articles?filter[user.password][like]=x')
            ->assertStatus(422)
            ->assertJsonValidationErrors('filter.user.password');
    }
}
