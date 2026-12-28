<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Tag extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'color', 'questions_count'];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($tag) {
            $tag->slug = static::slugFor($tag->name);
        });
    }

    // Distingue « C », « C++ » et « C# », que Str::slug() confond.
    public static function slugFor(string $name): string
    {
        return Str::slug(str_replace(['+', '#'], ['p', '-sharp'], $name));
    }

    /** Retourne les ids des tags donnés, en créant ceux qui n'existent pas. */
    public static function idsFor(array $names): array
    {
        $colors = ['#6366f1', '#8b5cf6', '#ec4899', '#f59e0b', '#10b981', '#3b82f6', '#ef4444', '#14b8a6'];

        return collect($names)
            ->map(fn ($name) => static::firstOrCreate(
                ['slug' => static::slugFor($name)],
                ['name' => $name, 'color' => $colors[array_rand($colors)]]
            )->id)
            ->unique()->values()->all();
    }

    public static function refreshCounts(iterable $ids): void
    {
        foreach (static::whereIn('id', $ids)->withCount('questions as actual_count')->get() as $tag) {
            static::whereKey($tag->id)->update(['questions_count' => $tag->actual_count]);
        }
    }

    public function questions()
    {
        return $this->belongsToMany(Question::class, 'question_tag');
    }
}
