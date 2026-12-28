<?php

namespace App\Http\Resources;

use App\Models\Answer;
use App\Models\Question;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/** @mixin Report */
class ReportResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->reportable_type === Question::class ? 'question' : 'answer',
            'reason' => $this->reason,
            'details' => $this->details,
            'status' => $this->status,
            'created_at' => $this->created_at,
            'user' => new UserSummaryResource($this->whenLoaded('user')),
            'content' => $this->whenLoaded('reportable', fn () => match (true) {
                $this->reportable instanceof Question => [
                    'slug' => $this->reportable->slug,
                    'excerpt' => $this->reportable->title,
                ],
                $this->reportable instanceof Answer => [
                    'slug' => $this->reportable->question->slug,
                    'excerpt' => Str::limit($this->reportable->body, 120),
                ],
                default => null, // contenu supprimé depuis
            }),
        ];
    }
}
