<?php

namespace App\Http\Requests\Api\V1\User;

use App\Http\Requests\Api\V1\IndexRequest;

class UserIndexRequest extends IndexRequest
{
    public function allowedFilters(): array
    {
        return [
            'name',
            'email',
            'created_at',
            'articles.status',
            'articles.category.name',
            'comments.is_approved',
        ];
    }

    public function allowedSorts(): array
    {
        return ['id', 'name', 'email', 'created_at'];
    }

    public function searchableColumns(): array
    {
        return ['name', 'email'];
    }
}
