<?php

namespace App\Filters;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\Cursor;
use Illuminate\Validation\ValidationException;

class QueryFilter
{
    const MAX_PER_PAGE = 100;

    protected $query;
    protected $request;

    public function __construct(Builder $query, Request $request = null)
    {
        $this->query = $query;
        $this->request = $request ?: request();
    }

    public static function for($subject, Request $request = null): self
    {
        $query = is_string($subject) ? $subject::query() : $subject;

        return new static($query, $request);
    }

    public function allowedFilters(array $allowed): self
    {
        $requested = $this->request->query('filter', []);

        if (!is_array($requested)) {
            $this->fail('filter', 'The filter parameter must be an array.');
        }

        foreach ($requested as $name => $value) {
            if (!in_array($name, $allowed, true)) {
                $this->fail("filter.{$name}", "Filtering by '{$name}' is not allowed.");
            }

            FieldFilter::make($name)->apply($this->query, $value);
        }

        return $this;
    }

    public function allowedSorts(array $allowed): self
    {
        $requested = array_filter(explode(',', (string) $this->request->query('sort', '')));

        foreach ($requested as $sort) {
            $descending = str_starts_with($sort, '-');
            $field = ltrim($sort, '-');

            if (!in_array($field, $allowed, true)) {
                $this->fail('sort', "Sorting by '{$field}' is not allowed.");
            }

            $this->query->orderBy($this->query->qualifyColumn($field), $descending ? 'desc' : 'asc');
        }

        return $this;
    }

    public function allowedIncludes(array $allowed): self
    {
        $requested = array_filter(explode(',', (string) $this->request->query('include', '')));

        foreach ($requested as $include) {
            if (!in_array($include, $allowed, true)) {
                $this->fail('include', "Including '{$include}' is not allowed.");
            }
        }

        if (!empty($requested)) {
            $this->query->with($requested);
        }

        return $this;
    }

    public function allowedSearch(array $columns): self
    {
        $term = trim((string) $this->request->query('search', ''));

        if ($term === '' || empty($columns)) {
            return $this;
        }

        $this->query->where(function (Builder $query) use ($columns, $term) {
            foreach ($columns as $column) {
                if (str_contains($column, '.')) {
                    $lastDot = strrpos($column, '.');
                    $relation = substr($column, 0, $lastDot);
                    $relationColumn = substr($column, $lastDot + 1);

                    $query->orWhereHas($relation, function (Builder $q) use ($relationColumn, $term) {
                        FieldFilter::applyLike($q, $q->qualifyColumn($relationColumn), $term);
                    });
                } else {
                    FieldFilter::applyLike($query, $query->qualifyColumn($column), $term, 'or');
                }
            }
        });

        return $this;
    }

    public function paginate(): CursorPaginator
    {
        $perPage = min(max((int) $this->request->query('per_page', 15), 1), self::MAX_PER_PAGE);

        $this->ensureStableSort();

        $cursor = Cursor::fromEncoded((string) $this->request->query('cursor'));

        return $this->query->cursorPaginate($perPage, ['*'], 'cursor', $cursor)->withQueryString();
    }

    public function getQuery(): Builder
    {
        return $this->query;
    }

    protected function ensureStableSort(): void
    {
        $key = $this->query->getModel()->getQualifiedKeyName();
        $orders = $this->query->getQuery()->orders ?: [];
        $direction = 'asc';

        foreach ($orders as $order) {
            if (isset($order['column']) && $order['column'] === $key) {
                return;
            }

            if (isset($order['direction'])) {
                $direction = $order['direction'];
            }
        }

        $this->query->orderBy($key, $direction);
    }

    protected function fail(string $key, string $message): void
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
