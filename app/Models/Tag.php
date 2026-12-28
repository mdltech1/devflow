<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class Tag extends Model
{
    private const COLORS = ['#6366f1', '#8b5cf6', '#ec4899', '#f59e0b', '#10b981', '#3b82f6', '#ef4444', '#14b8a6'];

    protected $fillable = ['name', 'slug', 'description', 'color', 'questions_count'];

    /** Distingue « C », « C++ » et « C# », que Str::slug() confond. */
    public static function slugFor(string $name): string
    {
        return Str::slug(str_replace(['+', '#'], ['p', '-sharp'], $name));
    }

    /**
     * Retourne les ids des tags donnés, en créant ceux qui n'existent pas.
     *
     * @param  array<int, string>  $names
     * @return array<int, int>
     */
    public static function idsFor(array $names): array
    {
        return collect($names)
            ->map(fn (string $name): int => static::firstOrCreate(
                ['slug' => static::slugFor($name)],
                ['name' => $name, 'color' => Arr::random(self::COLORS)],
            )->id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Recalcule le compteur dénormalisé des tags donnés.
     *
     * @param  iterable<int, int>  $ids
     */
    public static function refreshCounts(iterable $ids): void
    {
        static::whereIn('id', $ids)
            ->withCount('questions as actual_count')
            ->get()
            ->each(fn (self $tag) => $tag->update(['questions_count' => $tag->getAttribute('actual_count')]));
    }

    /** @return BelongsToMany<Question, $this> */
    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(Question::class);
    }
}
