<?php

namespace App\Http\Resources;

use App\Models\Answer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Answer */
class AnswerResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'question_id' => $this->question_id,
            'body' => $this->body,
            'votes_count' => $this->votes_count,
            'is_accepted' => $this->is_accepted,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'user' => new UserSummaryResource($this->whenLoaded('user')),
            'question' => $this->whenLoaded('question', fn () => $this->question->only('id', 'slug', 'title')),
            'comments' => CommentResource::collection($this->whenLoaded('comments')),
            // `votes` n'est chargé que pour le visiteur connecté (voir QuestionController::show).
            'user_vote' => $this->whenLoaded('votes', fn () => $this->votes->first()?->value),
        ];
    }
}
