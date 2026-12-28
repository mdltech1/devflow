<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Requests\UploadAvatarRequest;
use App\Http\Resources\CurrentUserResource;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function update(UpdateProfileRequest $request): CurrentUserResource
    {
        $request->user()->update($request->validated());

        return new CurrentUserResource($request->user());
    }

    public function updatePassword(UpdatePasswordRequest $request): Response
    {
        $user = $request->user();
        $user->update(['password' => $request->validated('password')]);

        // Un mot de passe changé doit déconnecter les autres appareils.
        $user->tokens()->whereKeyNot($user->currentAccessToken()->getKey())->delete();

        return response()->noContent();
    }

    public function uploadAvatar(UploadAvatarRequest $request): CurrentUserResource
    {
        $user = $request->user();
        $previous = $user->avatar;

        $user->update(['avatar' => $request->file('avatar')->store('avatars', 'public')]);

        if ($previous) {
            Storage::disk('public')->delete($previous);
        }

        return new CurrentUserResource($user);
    }
}
