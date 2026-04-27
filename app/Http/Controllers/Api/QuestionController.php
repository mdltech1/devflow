<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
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
                $q->where('title', 'like', '%' . $request->q . '%')
                  ->orWhere('body', 'like', '%' . $request->q . '%');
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

        $questions = $query->paginate(15);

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
            'body'  => 'required|string|min:30',
            'tags'  => 'required|array|min:1|max:5',
            'tags.*' => 'string|max:35',
        ]);

        $question = DB::transaction(function () use ($data, $request) {
            $question = Question::create([
                'user_id' => $request->user()->id,
                'title'   => $data['title'],
                'body'    => $data['body'],
            ]);

            $tagIds = collect($data['tags'])->map(function ($name) {
                return Tag::firstOrCreate(
                    ['slug' => \Illuminate\Support\Str::slug($name)],
                    ['name' => $name, 'color' => $this->randomColor()]
                )->id;
            });

            $question->tags()->sync($tagIds);

            Tag::whereIn('id', $tagIds)->increment('questions_count');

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

        $question->increment('views');

        app(BadgeService::class)->checkAndAwardForViews($question->user, $question);

        return response()->json($this->questionResource($question));
    }

    public function update(Request $request, Question $question)
    {
        $this->authorize('update', $question);

        $data = $request->validate([
            'title' => 'sometimes|string|min:15|max:255',
            'body'  => 'sometimes|string|min:30',
            'tags'  => 'sometimes|array|min:1|max:5',
            'tags.*' => 'string|max:35',
        ]);

        $question->update($data);

        if (isset($data['tags'])) {
            $tagIds = collect($data['tags'])->map(function ($name) {
                return Tag::firstOrCreate(
                    ['slug' => \Illuminate\Support\Str::slug($name)],
                    ['name' => $name, 'color' => $this->randomColor()]
                )->id;
            });
            $question->tags()->sync($tagIds);
        }

        return response()->json($this->questionResource($question->load(['user', 'tags'])));
    }

    public function destroy(Question $question)
    {
        $this->authorize('delete', $question);

        $tagIds = $question->tags()->pluck('tags.id');
        $question->delete();
        Tag::whereIn('id', $tagIds)->where('questions_count', '>', 0)->decrement('questions_count');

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

    private function randomColor(): string
    {
        $colors = ['#6366f1', '#8b5cf6', '#ec4899', '#f59e0b', '#10b981', '#3b82f6', '#ef4444', '#14b8a6'];
        return $colors[array_rand($colors)];
    }
}
