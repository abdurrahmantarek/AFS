# Advanced Filtering System

Laravel 10 project with list APIs for articles, comments, categories, tags and users. Each list API supports filtering on the model fields and relation fields (nested too), plus search, sorting and cursor pagination. The database is seeded with 450k+ records for performance testing.

| Module | Relationships |
|---|---|
| Article | belongsTo User, belongsTo Category, belongsToMany Tag, hasMany Comment |
| Comment | belongsTo Article, belongsTo User |
| Category | hasMany Article |
| Tag | belongsToMany Article |
| User | hasMany Article, hasMany Comment |

## Requirements

- PHP 8.1+
- Composer
- MySQL

## How to run

```bash
git clone https://github.com/abdurrahmantarek/AFS.git
cd AFS

composer install
cp .env.example .env
php artisan key:generate
```

Create a MySQL database and set the credentials in `.env`:

```
DB_DATABASE=laravel
DB_USERNAME=root
DB_PASSWORD=
```

Then:

```bash
php artisan migrate
php artisan db:seed
```

Seeding inserts around 455k rows (100k articles, 150k comments, 200k article_tag, 5k users) and takes about 10-15 seconds.

```bash
php artisan serve
```

API base url: `http://localhost:8000/api/v1` (with Herd or Valet: `http://afs.test/api/v1`).

## Tests

```bash
php artisan test
```

Tests use an in-memory SQLite database so no setup is needed. They cover direct field filters, relation and nested filters, search, sorting, pagination and validation errors.

## Test with Postman

There is a Postman collection in the project root: `AFS.postman_collection.json`.

1. Import the file in Postman.
2. The `base_url` variable is set to `http://afs.test/api/v1`. Change it to `http://localhost:8000/api/v1` if you use `php artisan serve`.
3. Requests are organized into folders by module.
4. For pagination, send the `pagination` request then follow the `links.next` url from the response.

### Filter syntax

```
?filter[field]=value                  exact match
?filter[field][op]=value              with operator
?filter[relation.field][op]=value     related model field
?filter[a.b.field][op]=value          nested relation field
```

Operators: `eq`, `neq`, `like`, `gt`, `gte`, `lt`, `lte`, `in` (comma separated), `empty` (true/false).

Other parameters:

```
?sort=-published_at,title       "-" prefix means descending
?search=laravel                 global search (own fields + relations)
?include=category,user,tags     eager load relations
?per_page=50                    1 to 100
```

Anything not whitelisted (filter, sort or include) returns a `422` with a message.

## Performance notes

Test dataset: 100k articles, 150k comments, 200k article_tag rows, 5k users. Most responses are between 15ms and 70ms locally.

- All filterable and sortable columns are indexed + composite indexes like `(category_id, published_at)` and `(status, views)`. Filters are whitelisted, so nobody can filter on a column without an index.

- Pagination is cursor based, not offset. Offset scans and throws away all rows before the page you asked for, so deep pages get slow. The cursor turns into a WHERE condition instead:

  ```sql
  WHERE views < 99997 OR (views = 99997 AND id < 40988)
  ```

  The database jumps directly to that position using the index, so every page costs the same. It also avoids a `COUNT(*)` on every request. Downside: next/prev links only, no page numbers.

Seeding: the seeder uses `insert()` in chunks of 1000 rows instead of creating models one by one. The query log and query events are disabled during seeding because they eat memory on large datasets. Full seed takes about 12 seconds.

## Enhancements

- `spatie/laravel-query-builder` already does this job and could be used directly. I built the filtering from scratch to demonstrate my understanding of what happens behind the scenes and how to tune performance.

- Caching, but only selectively. Caching every filter combination wouldn't help because the hit ratio would be low, and any write would flush everything. Instead, we could cache the most frequently hit URLs and small reference lists. We would then use model observers to invalidate the cache whenever a model is created, updated, or deleted.