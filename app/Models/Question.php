<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;

class Question extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'title', 'slug', 'body',
        'votes_count', 'answers_count', 'views',
        'accepted_answer_id', 'is_closed',
    ];

    protected $casts = [
        'is_closed' => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($question) {
            $question->slug = static::generateSlug($question->title);
        });
    }

    public static function generateSlug(string $title): string
    {
        $slug = Str::slug($title);
        $count = static::where('slug', 'like', "{$slug}%")->count();
        return $count ? "{$slug}-{$count}" : $slug;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function answers()
    {
        return $this->hasMany(Answer::class)->orderByDesc('is_accepted')->orderByDesc('votes_count');
    }

    public function acceptedAnswer()
    {
        return $this->belongsTo(Answer::class, 'accepted_answer_id');
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'question_tag');
    }

    public function votes()
    {
        return $this->morphMany(Vote::class, 'votable');
    }

    public function comments()
    {
        return $this->morphMany(Comment::class, 'commentable')->orderBy('created_at');
    }
}
