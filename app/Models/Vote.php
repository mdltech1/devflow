<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property int $value 1 (positif) ou -1 (négatif)
 */
class Vote extends Model
{
    protected $fillable = ['user_id', 'value'];

    protected function casts(): array
    {
        return ['value' => 'integer'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return MorphTo<Model, $this> */
    public function votable(): MorphTo
    {
        return $this->morphTo();
    }
}
