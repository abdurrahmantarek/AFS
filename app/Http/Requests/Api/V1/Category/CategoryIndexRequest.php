<?php

namespace App\Http\Requests\Api\V1\Category;

use App\Http\Requests\Api\V1\IndexRequest;

class CategoryIndexRequest extends IndexRequest
{
    public function allowedFilters(): array
    {
        return ['name', 'slug', 'created_at', 'articles.status', 'articles.user.name'];
    }

    public function allowedSorts(): array
    {
        return ['id', 'name', 'created_at'];
    }

    public function searchableColumns(): array
    {
        return ['name', 'slug'];
    }
}
