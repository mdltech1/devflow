<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/** Données privées : à n'utiliser que pour l'utilisateur authentifié lui-même. */
class CurrentUserResource extends UserProfileResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'email' => $this->email,
            'is_admin' => $this->is_admin,
        ];
    }
}
