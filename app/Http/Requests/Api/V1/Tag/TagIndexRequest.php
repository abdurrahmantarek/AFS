<?php

namespace App\Http\Requests\Api\V1\Tag;

use App\Http\Requests\Api\V1\IndexRequest;

class TagIndexRequest extends IndexRequest
{
    public function allowedFilters(): array
    {
        return ['name', 'created_at', 'articles.status', 'articles.category.name'];
    }

    public function allowedSorts(): array
    {
        return ['id', 'name', 'created_at'];
    }

    public function searchableColumns(): array
    {
        return ['name'];
    }
}
