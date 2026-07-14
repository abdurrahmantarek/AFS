<?php

namespace App\Http\Requests\Api\V1\Comment;

use App\Http\Requests\Api\V1\IndexRequest;

class CommentIndexRequest extends IndexRequest
{
    public function allowedFilters(): array
    {
        return [
            'body',
            'is_approved',
            'created_at',
            'article_id',
            'user_id',
            'user.name',
            'article.title',
            'article.status',
            'article.category.name',
            'article.user.email',
        ];
    }

    public function allowedSorts(): array
    {
        return ['id', 'created_at'];
    }

    public function allowedIncludes(): array
    {
        return ['user', 'article'];
    }

    public function searchableColumns(): array
    {
        return ['body', 'user.name', 'article.title'];
    }
}
