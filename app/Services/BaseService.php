<?php

namespace App\Services;

use App\Filters\QueryFilter;
use App\Http\Requests\Api\V1\IndexRequest;
use Illuminate\Contracts\Pagination\CursorPaginator;

abstract class BaseService
{
    protected string $model;

    public function list(IndexRequest $request): CursorPaginator
    {
        return QueryFilter::for($this->model, $request)
            ->allowedIncludes($request->allowedIncludes())
            ->allowedFilters($request->allowedFilters())
            ->allowedSorts($request->allowedSorts())
            ->allowedSearch($request->searchableColumns())
            ->paginate();
    }
}
