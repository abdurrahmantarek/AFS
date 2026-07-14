<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Comment\CommentIndexRequest;
use App\Http\Resources\Api\V1\CommentResource;
use App\Services\CommentService;

class CommentController extends Controller
{
    protected CommentService $commentService;

    public function __construct(CommentService $commentService)
    {
        $this->commentService = $commentService;
    }

    public function index(CommentIndexRequest $request)
    {
        return CommentResource::collection($this->commentService->list($request));
    }
}
