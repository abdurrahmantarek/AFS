<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Article\ArticleIndexRequest;
use App\Http\Resources\Api\V1\ArticleResource;
use App\Services\ArticleService;

class ArticleController extends Controller
{
    protected ArticleService $articleService;

    public function __construct(ArticleService $articleService)
    {
        $this->articleService = $articleService;
    }

    public function index(ArticleIndexRequest $request)
    {
        return ArticleResource::collection($this->articleService->list($request));
    }
}
