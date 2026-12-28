<?php

namespace App\Models;

use App\Models\Concerns\IsPost;
use Database\Factories\AnswerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Answer extends Model
{
    /** @use HasFactory<AnswerFactory> */
    use HasFactory, IsPost;

    protected $fillable = ['question_id', 'user_id', 'body', 'votes_count', 'is_accepted'];

    protected $attributes = ['votes_count' => 0, 'is_accepted' => false];

    protected function casts(): array
    {
        return ['is_accepted' => 'boolean'];
    }

    /** @return BelongsTo<Question, $this> */
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}
