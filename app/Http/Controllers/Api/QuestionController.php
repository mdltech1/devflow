<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Answer;
use App\Models\Question;
use App\Models\Tag;
use App\Services\BadgeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QuestionController extends Controller
{
    public function index(Request $request)
    {
        $query = Question::with(['user', 'tags'])
            ->withCount('answers');

        if ($request->filled('q')) {
            $query->where(function ($q) use ($request) {
                $q->whereLike('title', '%' . $request->q . '%')
                  ->orWhereLike('body', '%' . $request->q . '%');
            });
        }

        if ($request->filled('tag')) {
            $query->whereHas('tags', fn($q) => $q->where('slug', $request->tag));
        }

        $sort = $request->get('sort', 'newest');
        match ($sort) {
            'votes'    => $query->orderByDesc('votes_count'),
            'unanswered' => $query->where('answers_count', 0)->orderByDesc('created_at'),
            'active'   => $query->orderByDesc('updated_at'),
            default    => $query->orderByDesc('created_at'),
        };

        $questions = $query->paginate(max(1, min(50, $request->integer('per_page', 15))));

        return response()->json([
            'data' => $questions->items(),
            'meta' => [
                'total'        => $questions->total(),
                'current_page' => $questions->currentPage(),
                'last_page'    => $questions->lastPage(),
                'per_page'     => $questions->perPage(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|min:15|max:255',
            'body'  => 'required|string|min:30|max:30000',
            'tags'  => 'required|array|min:1|max:5',
            'tags.*' => 'required|string|max:35|regex:/[a-z0-9]/i',
        ]);

        $question = DB::transaction(function () use ($data, $request) {
            $question = Question::create([
                'user_id' => $request->user()->id,
                'title'   => $data['title'],
                'body'    => $data['body'],
            ]);

            $tagIds = Tag::idsFor($data['tags']);
            $question->tags()->sync($tagIds);
            Tag::refreshCounts($tagIds);

            return $question;
        });

        app(BadgeService::class)->checkAndAwardForQuestion($request->user());

        return response()->json($this->questionResource($question->load(['user', 'tags'])), 201);
    }

    public function show(string $slug)
    {
        $question = Question::with(['user', 'tags', 'answers.user', 'answers.comments.user', 'comments.user'])
            ->where('slug', $slug)
            ->firstOrFail();

        // Une simple visite ne doit pas compter comme une activité.
        Question::withoutTimestamps(fn () => $question->increment('views'));

        app(BadgeService::class)->checkAndAwardForViews($question->user, $question);

        return response()->json($this->withViewerState($question, $this->questionResource($question)));
    }

    public function update(Request $request, Question $question)
    {
        $this->authorize('update', $question);

        $data = $request->validate([
            'title' => 'sometimes|string|min:15|max:255',
            'body'  => 'sometimes|string|min:30|max:30000',
            'tags'  => 'sometimes|array|min:1|max:5',
            'tags.*' => 'required|string|max:35|regex:/[a-z0-9]/i',
        ]);

        $question->update($data);

        if (isset($data['tags'])) {
            $previous = $question->tags()->pluck('tags.id');
            $tagIds = Tag::idsFor($data['tags']);
            $question->tags()->sync($tagIds);
            Tag::refreshCounts($previous->merge($tagIds)->unique());
        }

        return response()->json($this->questionResource($question->load(['user', 'tags'])));
    }

    public function destroy(Question $question)
    {
        $this->authorize('delete', $question);

        $tagIds = $question->tags()->pluck('tags.id');
        DB::transaction(function () use ($question, $tagIds) {
            $question->delete();
            Tag::refreshCounts($tagIds);
        });

        return response()->json(null, 204);
    }

    public function related(Question $question)
    {
        $tagIds = $question->tags->pluck('id');

        $related = Question::with(['user', 'tags'])
            ->withCount('answers')
            ->whereHas('tags', fn($q) => $q->whereIn('tags.id', $tagIds))
            ->where('id', '!=', $question->id)
            ->orderByDesc('votes_count')
            ->limit(5)
            ->get();

        return response()->json($related);
    }

    /** Ajoute les votes et le favori du visiteur, s'il est connecté. */
    private function withViewerState(Question $question, array $data): array
    {
        $user = auth('sanctum')->user();

        $answerVotes = $user
            ? $user->votes()->where('votable_type', Answer::class)
                ->whereIn('votable_id', $question->answers->pluck('id'))->pluck('value', 'votable_id')
            : collect();

        $data['user_vote'] = $user
            ? $user->votes()->where('votable_type', Question::class)->where('votable_id', $question->id)->value('value')
            : null;
        $data['is_bookmarked'] = $user
            && DB::table('bookmarks')->where('user_id', $user->id)->where('question_id', $question->id)->exists();
        $data['answers'] = collect($data['answers'])
            ->map(fn ($a) => $a + ['user_vote' => $answerVotes[$a['id']] ?? null]);

        return $data;
    }

    private function questionResource(Question $q): array
    {
        return [
            'id'                 => $q->id,
            'title'              => $q->title,
            'slug'               => $q->slug,
            'body'               => $q->body,
            'votes_count'        => $q->votes_count,
            'answers_count'      => $q->answers_count,
            'views'              => $q->views,
            'is_closed'          => $q->is_closed,
            'accepted_answer_id' => $q->accepted_answer_id,
            'created_at'         => $q->created_at,
            'updated_at'         => $q->updated_at,
            'user'               => $q->relationLoaded('user') ? $this->userMini($q->user) : null,
            'tags'               => $q->relationLoaded('tags') ? $q->tags->map(fn($t) => [
                'id'    => $t->id,
                'name'  => $t->name,
                'slug'  => $t->slug,
                'color' => $t->color,
            ]) : [],
            'answers'            => $q->relationLoaded('answers') ? $q->answers->map(fn($a) => $this->answerMini($a)) : [],
            'comments'           => $q->relationLoaded('comments') ? $q->comments->map(fn($c) => $this->commentMini($c)) : [],
        ];
    }

    private function answerMini($a): array
    {
        return [
            'id'          => $a->id,
            'body'        => $a->body,
            'votes_count' => $a->votes_count,
            'is_accepted' => $a->is_accepted,
            'created_at'  => $a->created_at,
            'updated_at'  => $a->updated_at,
            'user'        => $this->userMini($a->user),
            'comments'    => $a->relationLoaded('comments') ? $a->comments->map(fn($c) => $this->commentMini($c)) : [],
        ];
    }

    private function commentMini($c): array
    {
        return [
            'id'         => $c->id,
            'body'       => $c->body,
            'created_at' => $c->created_at,
            'user'       => $this->userMini($c->user),
        ];
    }

    private function userMini($u): array
    {
        return [
            'id'         => $u->id,
            'name'       => $u->name,
            'username'   => $u->username,
            'avatar_url' => $u->avatar_url,
            'reputation' => $u->reputation,
        ];
    }
}
