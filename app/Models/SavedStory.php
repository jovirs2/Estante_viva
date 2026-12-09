<?php

namespace App\Models;

use App\Support\Catalog;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Uma obra (ebook) da plataforma. A tabela mantém o nome histórico `saved_stories`.
 */
class SavedStory extends Model
{
    protected $fillable = ['title', 'author_name', 'source', 'source_hash', 'genre', 'cover_tone', 'cover_path', 'tags', 'strangeness_level', 'premise', 'synopsis', 'draft', 'price_cents', 'offer_type', 'is_published', 'views_count', 'published_at', 'user_id', 'protagonist_id', 'setting_id', 'cosmic_anomaly_id', 'taboo_id'];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'tags' => 'array',
            'published_at' => 'datetime',
        ];
    }

    public function protagonist(): BelongsTo
    {
        return $this->belongsTo(Protagonist::class);
    }

    public function setting(): BelongsTo
    {
        return $this->belongsTo(Setting::class);
    }

    public function cosmicAnomaly(): BelongsTo
    {
        return $this->belongsTo(CosmicAnomaly::class);
    }

    public function taboo(): BelongsTo
    {
        return $this->belongsTo(Taboo::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function chapters(): HasMany
    {
        return $this->hasMany(Chapter::class)->orderBy('position')->orderBy('id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites')->withTimestamps();
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /** Obras escritas pela própria pessoa (exclui livros importados de terceiros). */
    public function scopeAuthored(Builder $query): Builder
    {
        return $query->where(fn (Builder $inner) => $inner->whereNull('source')->orWhere('source', '!=', 'epub'));
    }

    /** Carrega autor e as médias usadas pelos cartões da vitrine. */
    public function scopeWithCatalogStats(Builder $query): Builder
    {
        return $query
            ->with('user:id,name')
            ->withAvg('reviews', 'rating')
            ->withCount(['reviews', 'purchases']);
    }

    public function isFree(): bool
    {
        return $this->offer_type === 'free' || (int) $this->price_cents === 0;
    }

    public function priceLabel(): string
    {
        return $this->isFree() ? 'Gratuito' : Money::format((int) $this->price_cents);
    }

    /** Nome exibido como autor: o autor real de uma obra importada ou o dono da conta. */
    public function authorName(): string
    {
        return filled($this->author_name) ? (string) $this->author_name : (string) ($this->user?->name ?? '');
    }

    /** Obras importadas de EPUBs de terceiros ficam sempre privadas, na biblioteca de quem importou. */
    public function isImported(): bool
    {
        return $this->source === 'epub';
    }

    public function tone(): string
    {
        return Catalog::toneFor($this);
    }

    public function isOwnedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $user->id === $this->user_id || in_array($this->id, $user->ownedIds(), true);
    }

    public function canBeReadBy(?User $user, ?Chapter $chapter = null): bool
    {
        if ($user && $user->id === $this->user_id) {
            return true;
        }

        if (! $this->is_published) {
            return false;
        }

        if ($this->isFree() || ($chapter && $chapter->is_preview)) {
            return true;
        }

        return $user !== null && in_array($this->id, $user->ownedIds(), true);
    }

    public function totalWords(): int
    {
        return $this->chapters->sum(fn (Chapter $chapter): int => $chapter->wordCount());
    }

    /** Estimativa de leitura a ~200 palavras por minuto. */
    public function readingMinutes(): int
    {
        return max(1, (int) ceil($this->totalWords() / 200));
    }

    /**
     * O que falta para a obra poder ir à vitrine.
     *
     * @return list<string>
     */
    public function publishBlockers(): array
    {
        $blockers = [];

        if ($this->isImported()) {
            return ['Livros importados de arquivos de terceiros ficam só na sua biblioteca privada e não podem ser publicados na vitrine.'];
        }

        if (trim((string) $this->synopsis) === '') {
            $blockers[] = 'Escreva uma sinopse para apresentar a obra aos leitores.';
        }

        if (! $this->genre) {
            $blockers[] = 'Escolha um gênero para que a obra seja encontrada.';
        }

        $chapters = $this->chapters()->get(['id', 'body', 'is_preview']);
        $written = $chapters->filter(fn (Chapter $chapter): bool => trim((string) $chapter->body) !== '');

        if ($written->isEmpty()) {
            $blockers[] = 'Adicione ao menos um capítulo com texto.';
        } elseif (! $this->isFree() && ! $written->contains(fn (Chapter $chapter): bool => $chapter->is_preview)) {
            $blockers[] = 'Marque um capítulo como amostra grátis: é o que convence quem ainda não comprou.';
        }

        return $blockers;
    }
}
