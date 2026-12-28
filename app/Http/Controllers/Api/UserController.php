<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class UserController extends Controller
{
    public function show(string $username)
    {
        $user = User::where('username', $username)
            ->withCount(['questions', 'answers'])
            ->firstOrFail();

        return response()->json([
            'id'              => $user->id,
            'name'            => $user->name,
            'username'        => $user->username,
            'bio'             => $user->bio,
            'avatar_url'      => $user->avatar_url,
            'location'        => $user->location,
            'website'         => $user->website,
            'reputation'      => $user->reputation,
            'questions_count' => $user->questions_count,
            'answers_count'   => $user->answers_count,
            'created_at'      => $user->created_at,
        ]);
    }

    public function questions(string $username)
    {
        $user = User::where('username', $username)->firstOrFail();
        $questions = $user->questions()->with('tags')->orderByDesc('created_at')->paginate(10);

        return response()->json([
            'data' => $questions->items(),
            'meta' => ['total' => $questions->total(), 'last_page' => $questions->lastPage(), 'current_page' => $questions->currentPage()],
        ]);
    }

    public function answers(string $username)
    {
        $user = User::where('username', $username)->firstOrFail();
        $answers = $user->answers()->with('question')->orderByDesc('created_at')->paginate(10);

        return response()->json([
            'data' => $answers->items(),
            'meta' => ['total' => $answers->total(), 'last_page' => $answers->lastPage(), 'current_page' => $answers->currentPage()],
        ]);
    }

    public function uploadAvatar(Request $request)
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpg,jpeg,png,gif,webp|max:2048',
        ]);

        $user = $request->user();

        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }

        $path = $request->file('avatar')->store('avatars', 'public');

        $user->update(['avatar' => $path]);

        return response()->json(['avatar_url' => $user->fresh()->avatar_url]);
    }

    public function changePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|string',
            'password'         => 'required|string|min:8|confirmed',
        ]);

        if (!Hash::check($data['current_password'], $request->user()->password)) {
            return response()->json(['errors' => ['current_password' => ['Mot de passe actuel incorrect.']]], 422);
        }

        $user = $request->user();
        $user->update(['password' => $data['password']]);

        // Déconnecte les autres appareils.
        $user->tokens()->whereKeyNot($user->currentAccessToken()->getKey())->delete();

        return response()->json(['message' => 'Mot de passe mis à jour.']);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name'     => 'sometimes|string|max:255',
            'username' => 'sometimes|string|max:50|alpha_dash|unique:users,username,' . $user->id,
            'bio'      => 'sometimes|nullable|string|max:500',
            'location' => 'sometimes|nullable|string|max:100',
            'website'  => 'sometimes|nullable|url|max:255',
        ]);

        $user->update($data);

        $fresh = $user->fresh();

        return response()->json([
            'id'         => $fresh->id,
            'name'       => $fresh->name,
            'username'   => $fresh->username,
            'bio'        => $fresh->bio,
            'avatar_url' => $fresh->avatar_url,
            'location'   => $fresh->location,
            'website'    => $fresh->website,
            'reputation' => $fresh->reputation,
        ]);
    }
}
