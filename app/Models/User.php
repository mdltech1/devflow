<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * @property-read string $avatar_url
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    private const AVATAR_COLORS = ['4f46e5', '7c3aed', 'ec4899', 'f59e0b', '10b981', '3b82f6', 'ef4444'];

    // `is_admin` et `reputation` sont volontairement absents : jamais assignables en masse.
    protected $fillable = ['name', 'username', 'email', 'password', 'bio', 'avatar', 'location', 'website'];

    protected $attributes = [
        'bio' => null,
        'avatar' => null,
        'location' => null,
        'website' => null,
        'reputation' => 1,
        'is_admin' => false,
    ];

    // Seconde barrière : les réponses passent par des API Resources, mais une
    // sérialisation directe ne doit jamais exposer ces champs.
    protected $hidden = ['password', 'remember_token', 'email', 'email_verified_at', 'is_admin'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }

    /** @return HasMany<Question, $this> */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }

    /** @return HasMany<Answer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class);
    }

    /** @return BelongsToMany<Question, $this> */
    public function bookmarks(): BelongsToMany
    {
        return $this->belongsToMany(Question::class, 'bookmarks')->withTimestamps();
    }

    /** @return BelongsToMany<Badge, $this> */
    public function badges(): BelongsToMany
    {
        return $this->belongsToMany(Badge::class, 'user_badges')->withTimestamps();
    }

    /**
     * La valeur stockée peut passer sous 1 ; seul l'affichage est borné, afin que
     * l'annulation d'un vote négatif ne crée pas de points.
     *
     * @return Attribute<int<1, max>, never>
     */
    protected function reputation(): Attribute
    {
        return Attribute::get(fn (?int $value): int => max(1, $value ?? 1));
    }

    /** @return Attribute<string, never> */
    protected function avatarUrl(): Attribute
    {
        return Attribute::get(function (): string {
            if ($this->avatar) {
                return asset("storage/{$this->avatar}");
            }

            return 'https://ui-avatars.com/api/?'.http_build_query([
                'name' => $this->name,
                'background' => self::AVATAR_COLORS[crc32($this->email) % count(self::AVATAR_COLORS)],
                'color' => 'fff',
                'size' => 80,
                'bold' => 'true',
            ]);
        });
    }
}
