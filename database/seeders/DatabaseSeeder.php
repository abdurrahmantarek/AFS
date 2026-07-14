<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    const USERS = 5000;
    const CATEGORIES = 50;
    const TAGS = 200;
    const ARTICLES = 100000;
    const COMMENTS = 150000;
    const CHUNK = 1000;

    protected $words = [
        'laravel', 'filter', 'query', 'system', 'advanced', 'guide', 'modern', 'simple',
        'database', 'index', 'performance', 'api', 'testing', 'eloquent', 'relation',
        'search', 'cursor', 'pagination', 'building', 'scaling', 'cloud', 'secure',
        'design', 'pattern', 'clean', 'code', 'review', 'deploy', 'cache', 'redis',
    ];

    public function run(): void
    {
        DB::connection()->disableQueryLog();
        DB::connection()->unsetEventDispatcher();

        $this->seedUsers();
        $this->seedCategories();
        $this->seedTags();
        $this->seedArticles();
        $this->seedArticleTag();
        $this->seedComments();
    }

    protected function seedUsers(): void
    {
        $password = Hash::make('password');
        $now = now()->toDateTimeString();

        $this->insertInChunks('users', self::USERS, function ($i) use ($password, $now) {
            return [
                'name' => 'User ' . $i . ' ' . $this->randomWords(1),
                'email' => 'user' . $i . '@example.com',
                'password' => $password,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });
    }

    protected function seedCategories(): void
    {
        $now = now()->toDateTimeString();

        $this->insertInChunks('categories', self::CATEGORIES, function ($i) use ($now) {
            $name = ucfirst($this->randomWords(2)) . ' ' . $i;

            return [
                'name' => $name,
                'slug' => Str::slug($name),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });
    }

    protected function seedTags(): void
    {
        $now = now()->toDateTimeString();

        $this->insertInChunks('tags', self::TAGS, function ($i) use ($now) {
            return [
                'name' => $this->randomWords(1) . '-' . $i,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });
    }

    protected function seedArticles(): void
    {
        $statuses = ['draft', 'published', 'published', 'published', 'archived'];
        $from = strtotime('-3 years');
        $to = time();

        $this->insertInChunks('articles', self::ARTICLES, function ($i) use ($statuses, $from, $to) {
            $createdAt = date('Y-m-d H:i:s', mt_rand($from, $to));

            return [
                'user_id' => mt_rand(1, self::USERS),
                'category_id' => mt_rand(1, self::CATEGORIES),
                'title' => ucfirst($this->randomWords(mt_rand(4, 8))) . ' ' . $i,
                'content' => ucfirst($this->randomWords(mt_rand(30, 60))) . '.',
                'status' => $statuses[mt_rand(0, 4)],
                'views' => mt_rand(0, 100000),
                'published_at' => mt_rand(1, 100) <= 70 ? date('Y-m-d H:i:s', mt_rand($from, $to)) : null,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ];
        });
    }

    protected function seedArticleTag(): void
    {
        $this->command->info('Seeding article_tag...');

        $rows = [];
        $count = 0;

        for ($articleId = 1; $articleId <= self::ARTICLES; $articleId++) {
            $tagCount = mt_rand(0, 4);

            if ($tagCount === 0) {
                continue;
            }

            $tagIds = (array) array_rand(array_fill(1, self::TAGS, true), $tagCount);

            foreach ($tagIds as $tagId) {
                $rows[] = ['article_id' => $articleId, 'tag_id' => $tagId];
            }

            if (count($rows) >= self::CHUNK) {
                DB::table('article_tag')->insert($rows);
                $count += count($rows);
                $rows = [];
            }
        }

        if (!empty($rows)) {
            DB::table('article_tag')->insert($rows);
            $count += count($rows);
        }

        $this->command->info("article_tag: {$count} rows.");
    }

    protected function seedComments(): void
    {
        $from = strtotime('-3 years');
        $to = time();

        $this->insertInChunks('comments', self::COMMENTS, function () use ($from, $to) {
            $createdAt = date('Y-m-d H:i:s', mt_rand($from, $to));

            return [
                'article_id' => mt_rand(1, self::ARTICLES),
                'user_id' => mt_rand(1, self::USERS),
                'body' => ucfirst($this->randomWords(mt_rand(8, 20))) . '.',
                'is_approved' => mt_rand(1, 100) <= 80,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ];
        });
    }

    protected function insertInChunks(string $table, int $total, callable $makeRow): void
    {
        $this->command->info("Seeding {$table}...");

        $rows = [];

        for ($i = 1; $i <= $total; $i++) {
            $rows[] = $makeRow($i);

            if (count($rows) === self::CHUNK) {
                DB::table($table)->insert($rows);
                $rows = [];
            }
        }

        if (!empty($rows)) {
            DB::table($table)->insert($rows);
        }

        $this->command->info("{$table}: {$total} rows.");
    }

    protected function randomWords(int $count): string
    {
        $picked = [];

        for ($i = 0; $i < $count; $i++) {
            $picked[] = $this->words[mt_rand(0, count($this->words) - 1)];
        }

        return implode(' ', $picked);
    }
}
