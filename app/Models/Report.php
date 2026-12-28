<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    protected $fillable = ['user_id', 'reportable_type', 'reportable_id', 'reason', 'details', 'status'];

    /** Clôt les signalements en attente d'un contenu supprimé. */
    public static function resolveFor(Model $content): void
    {
        static::where('reportable_type', $content->getMorphClass())
            ->where('reportable_id', $content->getKey())
            ->where('status', 'pending')
            ->update(['status' => 'reviewed']);
    }

    public function reportable()
    {
        return $this->morphTo();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
