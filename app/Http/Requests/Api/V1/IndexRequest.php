<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

abstract class IndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'filter' => ['sometimes', 'array'],
            'sort' => ['sometimes', 'string', 'max:255'],
            'include' => ['sometimes', 'string', 'max:255'],
            'search' => ['sometimes', 'string', 'max:255'],
            'per_page' => ['sometimes', 'integer'],
            'cursor' => ['sometimes', 'string'],
        ];
    }

    public function allowedFilters(): array
    {
        return [];
    }

    public function allowedSorts(): array
    {
        return [];
    }

    public function allowedIncludes(): array
    {
        return [];
    }

    public function searchableColumns(): array
    {
        return [];
    }
}
