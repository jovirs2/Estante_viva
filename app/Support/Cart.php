<?php

namespace App\Support;

use App\Models\SavedStory;
use Illuminate\Database\Eloquent\Collection;

/**
 * Carrinho guardado na sessão: funciona para visitantes e usuários logados.
 */
class Cart
{
    private const KEY = 'cart.items';

    /** @return list<int> */
    public static function ids(): array
    {
        return array_values(array_unique(array_map('intval', session(self::KEY, []))));
    }

    public static function count(): int
    {
        return count(self::ids());
    }

    public static function has(int $id): bool
    {
        return in_array($id, self::ids(), true);
    }

    public static function add(int $id): void
    {
        session([self::KEY => array_values(array_unique([...self::ids(), $id]))]);
    }

    public static function remove(int $id): void
    {
        session([self::KEY => array_values(array_filter(self::ids(), fn (int $item): bool => $item !== $id))]);
    }

    public static function clear(): void
    {
        session()->forget(self::KEY);
    }

    /** @return Collection<int, SavedStory> */
    public static function stories(): Collection
    {
        $ids = self::ids();

        if ($ids === []) {
            return new Collection;
        }

        return SavedStory::query()
            ->published()
            ->with('user:id,name')
            ->whereIn('id', $ids)
            ->get()
            ->sortBy(fn (SavedStory $story): int => (int) array_search($story->id, $ids, true))
            ->values();
    }
}
