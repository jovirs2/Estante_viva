<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Chapter extends Model
{
    protected $fillable = ['saved_story_id', 'position', 'title', 'body', 'is_preview'];

    protected function casts(): array
    {
        return [
            'is_preview' => 'boolean',
            'position' => 'integer',
        ];
    }

    public function story(): BelongsTo
    {
        return $this->belongsTo(SavedStory::class, 'saved_story_id');
    }

    public function wordCount(): int
    {
        return (int) preg_match_all('/\S+/u', (string) $this->body);
    }

    /** @return list<string> */
    public function paragraphs(): array
    {
        $parts = preg_split('/\R{2,}/u', trim((string) $this->body)) ?: [];

        return array_values(array_filter(array_map('trim', $parts), fn (string $part): bool => $part !== ''));
    }
}
