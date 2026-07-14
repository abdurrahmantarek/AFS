<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Category\CategoryIndexRequest;
use App\Http\Resources\Api\V1\CategoryResource;
use App\Services\CategoryService;

class CategoryController extends Controller
{
    protected CategoryService $categoryService;

    public function __construct(CategoryService $categoryService)
    {
        $this->categoryService = $categoryService;
    }

    public function index(CategoryIndexRequest $request)
    {
        return CategoryResource::collection($this->categoryService->list($request));
    }
}
