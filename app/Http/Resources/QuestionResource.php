<?php

namespace App\Http\Resources;

use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Question */
class QuestionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'body' => $this->body,
            'votes_count' => $this->votes_count,
            'answers_count' => $this->answers_count,
            'views' => $this->views,
            'is_closed' => $this->is_closed,
            'accepted_answer_id' => $this->accepted_answer_id,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'user' => new UserSummaryResource($this->whenLoaded('user')),
            'tags' => TagResource::collection($this->whenLoaded('tags')),
            'answers' => AnswerResource::collection($this->whenLoaded('answers')),
            'comments' => CommentResource::collection($this->whenLoaded('comments')),
            // `votes` n'est chargé que pour le visiteur connecté (voir QuestionController::show).
            'user_vote' => $this->whenLoaded('votes', fn () => $this->votes->first()?->value),
            'is_bookmarked' => $this->whenHas('is_bookmarked'),
        ];
    }
}
