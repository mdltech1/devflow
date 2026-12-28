<?php

namespace App\Models;

use App\Models\Concerns\IsPost;
use Database\Factories\QuestionFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Question extends Model
{
    /** @use HasFactory<QuestionFactory> */
    use HasFactory, IsPost;

    protected $fillable = [
        'user_id', 'title', 'slug', 'body',
        'votes_count', 'answers_count', 'views',
        'accepted_answer_id', 'is_closed',
    ];

    protected $attributes = [
        'votes_count' => 0,
        'answers_count' => 0,
        'views' => 0,
        'is_closed' => false,
    ];

    protected function casts(): array
    {
        return ['is_closed' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::creating(function (self $question) {
            $question->slug = static::generateSlug($question->title);
        });

        // Suppression une à une pour déclencher le nettoyage de chaque réponse.
        static::deleting(fn (self $question) => $question->answers()->get()->each->delete());
    }

    public static function generateSlug(string $title): string
    {
        $base = Str::limit(Str::slug($title), 200, '') ?: 'question';
        $slug = $base;

        for ($i = 1; static::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    /** @return HasMany<Answer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class)->orderByDesc('is_accepted')->orderByDesc('votes_count');
    }

    /** @return BelongsToMany<Tag, $this> */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /** @return BelongsToMany<User, $this> */
    public function bookmarkedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'bookmarks');
    }

    /** @param  Builder<Question>  $query */
    #[Scope]
    protected function search(Builder $query, string $term): void
    {
        $query->where(fn (Builder $q) => $q
            ->whereLike('title', "%{$term}%")
            ->orWhereLike('body', "%{$term}%"));
    }

    /** @param  Builder<Question>  $query */
    #[Scope]
    protected function taggedWith(Builder $query, string $slug): void
    {
        $query->whereHas('tags', fn (Builder $q) => $q->where('slug', $slug));
    }

    /** @param  Builder<Question>  $query */
    #[Scope]
    protected function sortedBy(Builder $query, ?string $sort): void
    {
        match ($sort) {
            'votes' => $query->orderByDesc('votes_count'),
            'active' => $query->latest('updated_at'),
            'unanswered' => $query->where('answers_count', 0)->latest(),
            default => $query->latest(),
        };

        $query->orderByDesc('id'); // ordre stable entre deux pages
    }
}
