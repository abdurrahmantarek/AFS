<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DirectFieldFilterTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->category = Category::factory()->create();
    }

    protected function makeArticle(array $attributes = []): Article
    {
        return Article::factory()->create(array_merge([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
        ], $attributes));
    }

    public function test_plain_value_filters_by_exact_match(): void
    {
        $published = $this->makeArticle(['status' => 'published']);
        $this->makeArticle(['status' => 'draft']);

        $this->getJson('/api/v1/articles?filter[status]=published')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $published->id);
    }

    public function test_eq_and_neq_operators(): void
    {
        $first = $this->makeArticle(['title' => 'Alpha']);
        $second = $this->makeArticle(['title' => 'Beta']);

        $this->getJson('/api/v1/articles?filter[title][eq]=Alpha')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $first->id);

        $this->getJson('/api/v1/articles?filter[title][neq]=Alpha')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $second->id);
    }

    public function test_like_operator_matches_partial_text(): void
    {
        $match = $this->makeArticle(['title' => 'Advanced Laravel Filtering']);
        $this->makeArticle(['title' => 'Something Else']);

        $this->getJson('/api/v1/articles?filter[title][like]=laravel')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id);
    }

    public function test_like_operator_escapes_wildcards(): void
    {
        $this->makeArticle(['title' => 'Full 100 percent']);
        $match = $this->makeArticle(['title' => 'Discount 100% off']);

        $this->getJson('/api/v1/articles?filter[title][like]=' . urlencode('100%'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id);
    }

    public function test_number_comparison_operators(): void
    {
        $this->makeArticle(['views' => 10]);
        $middle = $this->makeArticle(['views' => 50]);
        $this->makeArticle(['views' => 90]);

        $this->getJson('/api/v1/articles?filter[views][gt]=10&filter[views][lt]=90')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $middle->id);
    }

    public function test_gte_and_lte_include_boundaries(): void
    {
        $this->makeArticle(['views' => 9]);
        $this->makeArticle(['views' => 10]);
        $this->makeArticle(['views' => 20]);
        $this->makeArticle(['views' => 21]);

        $this->getJson('/api/v1/articles?filter[views][gte]=10&filter[views][lte]=20')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_date_comparison(): void
    {
        $old = $this->makeArticle(['published_at' => '2024-01-01 00:00:00']);
        $recent = $this->makeArticle(['published_at' => '2026-01-01 00:00:00']);

        $this->getJson('/api/v1/articles?filter[published_at][gte]=2025-01-01')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $recent->id);

        $this->getJson('/api/v1/articles?filter[published_at][lt]=2025-01-01')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $old->id);
    }

    public function test_in_operator_with_comma_separated_values(): void
    {
        $this->makeArticle(['status' => 'published']);
        $this->makeArticle(['status' => 'draft']);
        $this->makeArticle(['status' => 'archived']);

        $this->getJson('/api/v1/articles?filter[status][in]=draft,archived')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_in_operator_with_array_values(): void
    {
        $this->makeArticle(['status' => 'published']);
        $this->makeArticle(['status' => 'draft']);
        $this->makeArticle(['status' => 'archived']);

        $this->getJson('/api/v1/articles?filter[status][in][]=draft&filter[status][in][]=archived')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_empty_and_not_empty(): void
    {
        $withDate = $this->makeArticle(['published_at' => '2026-01-01 00:00:00']);
        $withoutDate = $this->makeArticle(['published_at' => null]);

        $this->getJson('/api/v1/articles?filter[published_at][empty]=true')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $withoutDate->id);

        $this->getJson('/api/v1/articles?filter[published_at][empty]=false')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $withDate->id);
    }

    public function test_multiple_filters_are_combined_with_and(): void
    {
        $match = $this->makeArticle(['status' => 'published', 'views' => 500]);
        $this->makeArticle(['status' => 'published', 'views' => 5]);
        $this->makeArticle(['status' => 'draft', 'views' => 500]);

        $this->getJson('/api/v1/articles?filter[status]=published&filter[views][gte]=100')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id);
    }

    public function test_filtering_by_disallowed_field_fails(): void
    {
        $this->makeArticle();

        $this->getJson('/api/v1/articles?filter[content]=secret')
            ->assertStatus(422)
            ->assertJsonValidationErrors('filter.content');
    }

    public function test_unknown_operator_fails(): void
    {
        $this->makeArticle();

        $this->getJson('/api/v1/articles?filter[views][between]=1,10')
            ->assertStatus(422)
            ->assertJsonValidationErrors('filter.views');
    }

    public function test_sorting_ascending_and_descending(): void
    {
        $low = $this->makeArticle(['views' => 1]);
        $high = $this->makeArticle(['views' => 100]);

        $this->getJson('/api/v1/articles?sort=views')
            ->assertOk()
            ->assertJsonPath('data.0.id', $low->id);

        $this->getJson('/api/v1/articles?sort=-views')
            ->assertOk()
            ->assertJsonPath('data.0.id', $high->id);
    }

    public function test_sorting_by_disallowed_field_fails(): void
    {
        $this->makeArticle();

        $this->getJson('/api/v1/articles?sort=content')
            ->assertStatus(422)
            ->assertJsonValidationErrors('sort');
    }

    public function test_per_page_is_clamped(): void
    {
        $this->makeArticle();

        $this->getJson('/api/v1/articles?per_page=5000')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 100);

        $this->getJson('/api/v1/articles?per_page=0')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 1);
    }

    public function test_cursor_pagination_is_stable_on_non_unique_sort(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->makeArticle(['title' => 'Same Title']);
        }

        $seen = [];
        $url = '/api/v1/articles?sort=title&per_page=2';

        while ($url) {
            $response = $this->getJson($url)->assertOk()->json();

            foreach ($response['data'] as $row) {
                $seen[] = $row['id'];
            }

            $url = $response['links']['next'];
        }

        $this->assertCount(5, $seen);
        $this->assertCount(5, array_unique($seen));
    }
}
