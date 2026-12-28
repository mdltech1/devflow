<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AnswerRequest;
use App\Http\Resources\AnswerResource;
use App\Models\Answer;
use App\Models\Question;
use App\Services\AnswerService;
use Illuminate\Http\Response;

class AnswerController extends Controller
{
    public function __construct(private readonly AnswerService $answers) {}

    public function store(AnswerRequest $request, Question $question): AnswerResource
    {
        $answer = $this->answers->create($request->user(), $question, $request->validated('body'));

        return new AnswerResource($answer->load(['user', 'comments']));
    }

    public function update(AnswerRequest $request, Answer $answer): AnswerResource
    {
        $this->authorize('update', $answer);

        $answer->update($request->validated());

        return new AnswerResource($answer->load('user'));
    }

    public function destroy(Answer $answer): Response
    {
        $this->authorize('delete', $answer);

        $this->answers->delete($answer);

        return response()->noContent();
    }

    public function accept(Answer $answer): Response
    {
        $this->authorize('accept', $answer);

        $this->answers->accept($answer);

        return response()->noContent();
    }
}
