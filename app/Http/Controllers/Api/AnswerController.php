<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Answer;
use App\Models\Question;
use App\Services\BadgeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnswerController extends Controller
{
    public function store(Request $request, Question $question)
    {
        $data = $request->validate([
            'body' => 'required|string|min:30|max:30000',
        ]);

        $answer = DB::transaction(function () use ($data, $request, $question) {
            $answer = Answer::create([
                'question_id' => $question->id,
                'user_id'     => $request->user()->id,
                'body'        => $data['body'],
            ]);
            $question->increment('answers_count');
            return $answer;
        });

        app(BadgeService::class)->checkAndAwardForAnswer($request->user());

        return response()->json($this->answerResource($answer->load('user')), 201);
    }

    public function update(Request $request, Answer $answer)
    {
        $this->authorize('update', $answer);

        $data = $request->validate(['body' => 'required|string|min:30|max:30000']);
        $answer->update($data);

        return response()->json($this->answerResource($answer->load('user')));
    }

    public function destroy(Answer $answer)
    {
        $this->authorize('delete', $answer);

        DB::transaction(function () use ($answer) {
            $answer->question->decrement('answers_count');
            $answer->delete();
        });

        return response()->json(null, 204);
    }

    public function accept(Request $request, Answer $answer)
    {
        $question = $answer->question;

        if ($question->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        DB::transaction(function () use ($answer, $question) {
            Answer::where('question_id', $question->id)->update(['is_accepted' => false]);
            $answer->update(['is_accepted' => true]);
            $question->update(['accepted_answer_id' => $answer->id]);
        });

        app(BadgeService::class)->checkAndAwardForAcceptedAnswer($answer->user);

        return response()->json(['message' => 'Réponse acceptée.']);
    }

    private function answerResource(Answer $a): array
    {
        return [
            'id'          => $a->id,
            'body'        => $a->body,
            'votes_count' => $a->votes_count,
            'is_accepted' => $a->is_accepted,
            'question_id' => $a->question_id,
            'created_at'  => $a->created_at,
            'updated_at'  => $a->updated_at,
            'user'        => [
                'id'         => $a->user->id,
                'name'       => $a->user->name,
                'username'   => $a->user->username,
                'avatar_url' => $a->user->avatar_url,
                'reputation' => $a->user->reputation,
            ],
        ];
    }
}
