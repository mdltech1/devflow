<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CommentRequest;
use App\Http\Resources\CommentResource;
use App\Models\Answer;
use App\Models\Comment;
use App\Models\Question;
use Illuminate\Http\Response;

class CommentController extends Controller
{
    public function commentQuestion(CommentRequest $request, Question $question): CommentResource
    {
        return $this->comment($request, $question);
    }

    public function commentAnswer(CommentRequest $request, Answer $answer): CommentResource
    {
        return $this->comment($request, $answer);
    }

    public function destroy(Comment $comment): Response
    {
        $this->authorize('delete', $comment);

        $comment->delete();

        return response()->noContent();
    }

    private function comment(CommentRequest $request, Question|Answer $post): CommentResource
    {
        $comment = $post->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $request->validated('body'),
        ]);

        return new CommentResource($comment->load('user'));
    }
}
