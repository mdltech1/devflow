<?php

namespace App\Services;

use App\Models\Question;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class QuestionService
{
    public function __construct(private readonly BadgeService $badges) {}

    /** @param  array{title: string, body: string, tags: array<int, string>}  $data */
    public function create(User $author, array $data): Question
    {
        $question = DB::transaction(function () use ($author, $data) {
            $question = $author->questions()->create(Arr::only($data, ['title', 'body']));
            $this->syncTags($question, $data['tags']);

            return $question;
        });

        $this->badges->checkAndAwardForQuestion($author);

        return $question;
    }

    /** @param  array{title?: string, body?: string, tags?: array<int, string>}  $data */
    public function update(Question $question, array $data): Question
    {
        return DB::transaction(function () use ($question, $data) {
            $question->update(Arr::only($data, ['title', 'body']));

            if (isset($data['tags'])) {
                $this->syncTags($question, $data['tags']);
            }

            return $question;
        });
    }

    public function delete(Question $question): void
    {
        DB::transaction(function () use ($question) {
            $tagIds = $question->tags()->pluck('tags.id');
            $question->delete();
            Tag::refreshCounts($tagIds);
        });
    }

    /** @param  array<int, string>  $names */
    private function syncTags(Question $question, array $names): void
    {
        $previous = $question->tags()->pluck('tags.id');
        $current = Tag::idsFor($names);

        $question->tags()->sync($current);
        Tag::refreshCounts($previous->merge($current)->unique());
    }
}
