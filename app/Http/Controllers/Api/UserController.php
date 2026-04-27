<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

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
            'meta' => ['total' => $questions->total(), 'last_page' => $questions->lastPage()],
        ]);
    }

    public function answers(string $username)
    {
        $user = User::where('username', $username)->firstOrFail();
        $answers = $user->answers()->with('question')->orderByDesc('created_at')->paginate(10);

        return response()->json([
            'data' => $answers->items(),
            'meta' => ['total' => $answers->total(), 'last_page' => $answers->lastPage()],
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name'     => 'sometimes|string|max:255',
            'bio'      => 'sometimes|nullable|string|max:500',
            'location' => 'sometimes|nullable|string|max:100',
            'website'  => 'sometimes|nullable|url|max:255',
        ]);

        $request->user()->update($data);

        return response()->json($request->user()->fresh());
    }
}
