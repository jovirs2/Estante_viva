<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

#[Fillable(['name', 'email', 'password', 'bio'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** @var list<int>|null */
    private ?array $favoriteIdsCache = null;

    /** @var list<int>|null */
    private ?array $ownedIdsCache = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function stories(): HasMany
    {
        return $this->hasMany(SavedStory::class);
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function favoriteStories(): BelongsToMany
    {
        return $this->belongsToMany(SavedStory::class, 'favorites')->withTimestamps();
    }

    public function readingProgress(): HasMany
    {
        return $this->hasMany(ReadingProgress::class);
    }

    /** @return list<int> */
    public function favoriteIds(): array
    {
        return $this->favoriteIdsCache ??= DB::table('favorites')
            ->where('user_id', $this->id)
            ->pluck('saved_story_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /** Obras que a pessoa comprou, adicionou à biblioteca ou escreveu. */
    public function ownedIds(): array
    {
        return $this->ownedIdsCache ??= DB::table('purchases')
            ->where('user_id', $this->id)
            ->pluck('saved_story_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    public function forgetCachedIds(): void
    {
        $this->favoriteIdsCache = null;
        $this->ownedIdsCache = null;
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/u', trim($this->name)) ?: [];
        $letters = array_map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)), array_slice($parts, 0, 2));

        return implode('', $letters);
    }
}
