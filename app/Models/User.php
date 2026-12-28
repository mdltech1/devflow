<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name', 'username', 'email', 'password',
        'bio', 'avatar', 'location', 'website', 'reputation',
    ];

    // Ces modèles sont sérialisés dans des réponses publiques : l'email et le statut
    // admin ne sont exposés que via AuthController::userResource().
    protected $hidden = ['password', 'remember_token', 'email', 'email_verified_at', 'is_admin', 'avatar'];

    protected $appends = ['avatar_url'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }

    public function questions()
    {
        return $this->hasMany(Question::class);
    }

    public function answers()
    {
        return $this->hasMany(Answer::class);
    }

    public function votes()
    {
        return $this->hasMany(Vote::class);
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    public function badges()
    {
        return $this->belongsToMany(Badge::class, 'user_badges')->withTimestamps();
    }

    // La valeur brute peut passer sous 1 ; seul l'affichage est borné, afin que
    // l'annulation d'un vote négatif ne crée pas de points.
    public function getReputationAttribute($value): int
    {
        return max(1, (int) ($value ?? 1));
    }

    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar) {
            return asset('storage/' . $this->avatar);
        }
        $name    = urlencode($this->name ?: 'U');
        $colors  = ['4f46e5', '7c3aed', 'ec4899', 'f59e0b', '10b981', '3b82f6', 'ef4444'];
        $bg      = $colors[crc32($this->email) % count($colors)];
        return "https://ui-avatars.com/api/?name={$name}&background={$bg}&color=fff&size=80&bold=true";
    }
}
