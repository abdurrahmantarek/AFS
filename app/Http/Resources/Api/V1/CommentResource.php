<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Resources\Json\JsonResource;

class CommentResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'body' => $this->body,
            'is_approved' => $this->is_approved,
            'created_at' => $this->created_at,
            'user' => new UserResource($this->whenLoaded('user')),
            'article' => new ArticleResource($this->whenLoaded('article')),
        ];
    }
}
