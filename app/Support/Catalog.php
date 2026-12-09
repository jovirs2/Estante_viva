<?php

namespace App\Support;

use App\Models\SavedStory;

class Catalog
{
    /** Gêneros da vitrine, com o ornamento usado nas capas e nas lombadas. */
    public const GENRES = [
        'Fantasia' => '✦',
        'Ficção científica' => '✺',
        'Romance' => '❦',
        'Suspense' => '◐',
        'Terror' => '☾',
        'Mistério' => '◈',
        'Drama' => '❖',
        'Aventura' => '✶',
        'Poesia' => '❧',
        'Crônicas e contos' => '✎',
        'Histórico' => '◆',
        'Infantil' => '✿',
        'Jovem adulto' => '☼',
        'Humor' => '☺',
        'Biografia' => '❝',
        'Não ficção' => '✢',
        'Autoajuda' => '❋',
        'Negócios' => '▲',
    ];

    /** Paletas das capas geradas. */
    public const TONES = [
        'bordo' => 'Bordô',
        'floresta' => 'Floresta',
        'oceano' => 'Oceano',
        'ambar' => 'Âmbar',
        'ameixa' => 'Ameixa',
        'grafite' => 'Grafite',
        'terracota' => 'Terracota',
        'oliva' => 'Oliva',
    ];

    public const PAYMENT_METHODS = [
        'pix' => 'Pix',
        'cartao' => 'Cartão de crédito',
        'boleto' => 'Boleto bancário',
    ];

    /** @return list<string> */
    public static function genreNames(): array
    {
        return array_keys(self::GENRES);
    }

    public static function glyph(?string $genre): string
    {
        return self::GENRES[$genre ?? ''] ?? '❦';
    }

    public static function toneFor(SavedStory $story): string
    {
        if ($story->cover_tone && isset(self::TONES[$story->cover_tone])) {
            return $story->cover_tone;
        }

        $keys = array_keys(self::TONES);

        return $keys[((int) $story->id) % count($keys)];
    }
}
