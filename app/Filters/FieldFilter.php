<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class FieldFilter
{
    protected $name;

    public function __construct(string $name)
    {
        $this->name = $name;
    }

    public static function make(string $name): self
    {
        return new self($name);
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function apply(Builder $query, $value): void
    {
        if (str_contains($this->name, '.')) {
            $lastDot = strrpos($this->name, '.');
            $relation = substr($this->name, 0, $lastDot);
            $column = substr($this->name, $lastDot + 1);

            $query->whereHas($relation, function (Builder $q) use ($column, $value) {
                $this->applyToColumn($q, $q->qualifyColumn($column), $value);
            });

            return;
        }

        $this->applyToColumn($query, $query->qualifyColumn($this->name), $value);
    }

    protected function applyToColumn(Builder $query, string $column, $value): void
    {
        if (!is_array($value)) {
            $query->where($column, '=', $value);

            return;
        }

        foreach ($value as $operator => $operatorValue) {
            $this->applyOperator($query, $column, (string) $operator, $operatorValue);
        }
    }

    protected function applyOperator(Builder $query, string $column, string $operator, $value): void
    {
        if (is_array($value) && $operator !== 'in') {
            $this->fail("The '{$operator}' operator expects a single value.");
        }

        match ($operator) {
            'eq' => $query->where($column, '=', $value),
            'neq' => $query->where($column, '!=', $value),
            'like' => self::applyLike($query, $column, $value),
            'gt' => $query->where($column, '>', $value),
            'gte' => $query->where($column, '>=', $value),
            'lt' => $query->where($column, '<', $value),
            'lte' => $query->where($column, '<=', $value),
            'in' => $query->whereIn($column, is_array($value) ? $value : explode(',', $value)),
            'empty' => filter_var($value, FILTER_VALIDATE_BOOLEAN)
                ? $query->whereNull($column)
                : $query->whereNotNull($column),
            default => $this->fail("Unknown operator '{$operator}'."),
        };
    }

    public static function applyLike(Builder $query, string $column, string $term, string $boolean = 'and'): void
    {
        $grammar = $query->getQuery()->getGrammar();

        $query->whereRaw(
            $grammar->wrap($column) . " like ? escape '!'",
            ['%' . self::escapeLike($term) . '%'],
            $boolean
        );
    }

    public static function escapeLike(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    }

    protected function fail(string $message): void
    {
        throw ValidationException::withMessages([
            "filter.{$this->name}" => $message,
        ]);
    }
}
