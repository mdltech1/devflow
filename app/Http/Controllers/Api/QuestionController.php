<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListQuestionsRequest;
use App\Http\Requests\StoreQuestionRequest;
use App\Http\Requests\UpdateQuestionRequest;
use App\Http\Resources\QuestionResource;
use App\Models\Question;
use App\Models\User;
use App\Services\BadgeService;
use App\Services\QuestionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class QuestionController extends Controller
{
    public function __construct(private readonly QuestionService $questions) {}

    public function index(ListQuestionsRequest $request): AnonymousResourceCollection
    {
        $questions = Question::with(['user', 'tags'])
            ->when($request->validated('q'), fn (Builder $query, string $term) => $query->search($term))
            ->when($request->validated('tag'), fn (Builder $query, string $slug) => $query->taggedWith($slug))
            ->sortedBy($request->validated('sort'))
            ->paginate($request->validated('per_page') ?? 15);

        return QuestionResource::collection($questions);
    }

    public function show(Request $request, Question $question, BadgeService $badges): QuestionResource
    {
        // Une visite n'est pas une activité : updated_at reste inchangé.
        Question::withoutTimestamps(fn () => $question->increment('views'));

        $question->load(['user', 'tags', 'comments.user', 'answers.user', 'answers.comments.user']);
        $badges->checkAndAwardForViews($question);

        // Route publique : le token est facultatif.
        if ($viewer = $request->user('sanctum')) {
            $this->loadViewerState($question, $viewer);
        }

        return new QuestionResource($question);
    }

    public function store(StoreQuestionRequest $request): QuestionResource
    {
        $question = $this->questions->create($request->user(), $request->validated());

        return new QuestionResource($question->load(['user', 'tags']));
    }

    public function update(UpdateQuestionRequest $request, Question $question): QuestionResource
    {
        $this->authorize('update', $question);

        $this->questions->update($question, $request->validated());

        return new QuestionResource($question->load(['user', 'tags']));
    }

    public function destroy(Question $question): Response
    {
        $this->authorize('delete', $question);

        $this->questions->delete($question);

        return response()->noContent();
    }

    /** Questions partageant au moins un tag, les mieux notées d'abord. */
    public function related(Question $question): AnonymousResourceCollection
    {
        $related = Question::with(['user', 'tags'])
            ->whereHas('tags', fn (Builder $query) => $query->whereKey($question->tags()->pluck('tags.id')))
            ->whereKeyNot($question->id)
            ->orderByDesc('votes_count')
            ->limit(5)
            ->get();

        return QuestionResource::collection($related);
    }

    /** Charge les votes et le favori du visiteur, et uniquement les siens. */
    private function loadViewerState(Question $question, User $viewer): void
    {
        $ownVotes = fn ($query) => $query->where('user_id', $viewer->id);

        $question->load(['votes' => $ownVotes, 'answers.votes' => $ownVotes]);
        $question->loadExists(['bookmarkedBy as is_bookmarked' => fn ($query) => $query->whereKey($viewer->id)]);
    }
}
