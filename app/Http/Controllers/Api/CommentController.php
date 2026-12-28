<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Answer;
use App\Models\Comment;
use App\Models\Question;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function storeForQuestion(Request $request, Question $question)
    {
        return $this->store($request, $question);
    }

    public function storeForAnswer(Request $request, Answer $answer)
    {
        return $this->store($request, $answer);
    }

    private function store(Request $request, $commentable)
    {
        $data = $request->validate(['body' => 'required|string|min:5|max:600']);

        $comment = $commentable->comments()->create([
            'user_id' => $request->user()->id,
            'body'    => $data['body'],
        ]);

        return response()->json([
            'id'         => $comment->id,
            'body'       => $comment->body,
            'created_at' => $comment->created_at,
            'user'       => [
                'id'         => $request->user()->id,
                'name'       => $request->user()->name,
                'username'   => $request->user()->username,
                'avatar_url' => $request->user()->avatar_url,
            ],
        ], 201);
    }

    public function destroy(Request $request, Comment $comment)
    {
        if ($comment->user_id !== $request->user()->id && !$request->user()->is_admin) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }
        $comment->delete();
        return response()->json(null, 204);
    }
}
