<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Answer extends Model
{
    use HasFactory;

    protected $fillable = [
        'question_id', 'user_id', 'body', 'votes_count', 'is_accepted',
    ];

    protected $casts = [
        'is_accepted' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::deleting(function ($answer) {
            $answer->comments()->delete();
            $answer->votes()->delete();
            Report::resolveFor($answer);
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function question()
    {
        return $this->belongsTo(Question::class);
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
