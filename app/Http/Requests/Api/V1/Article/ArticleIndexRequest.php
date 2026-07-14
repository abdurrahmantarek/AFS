<?php

namespace App\Http\Requests\Api\V1\Article;

use App\Http\Requests\Api\V1\IndexRequest;

class ArticleIndexRequest extends IndexRequest
{
    public function allowedFilters(): array
    {
        return [
            'title',
            'status',
            'views',
            'published_at',
            'created_at',
            'category_id',
            'user_id',
            'category.name',
            'category.slug',
            'user.name',
            'user.email',
            'tags.name',
            'comments.body',
            'comments.user.name',
        ];
    }

    public function allowedSorts(): array
    {
        return ['id', 'title', 'status', 'views', 'published_at', 'created_at'];
    }

    public function allowedIncludes(): array
    {
        return ['user', 'category', 'tags'];
    }

    public function searchableColumns(): array
    {
        return ['title', 'content', 'category.name', 'user.name'];
    }
}
