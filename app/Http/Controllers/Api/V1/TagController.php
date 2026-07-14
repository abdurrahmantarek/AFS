<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Tag\TagIndexRequest;
use App\Http\Resources\Api\V1\TagResource;
use App\Services\TagService;

class TagController extends Controller
{
    protected TagService $tagService;

    public function __construct(TagService $tagService)
    {
        $this->tagService = $tagService;
    }

    public function index(TagIndexRequest $request)
    {
        return TagResource::collection($this->tagService->list($request));
    }
}
