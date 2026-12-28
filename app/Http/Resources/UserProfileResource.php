<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;

/** @mixin User */
class UserProfileResource extends UserSummaryResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'bio' => $this->bio,
            'location' => $this->location,
            'website' => $this->website,
            'questions_count' => $this->whenCounted('questions'),
            'answers_count' => $this->whenCounted('answers'),
            'created_at' => $this->created_at,
        ];
    }
}
