<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

abstract class Fragment extends Model
{
    protected $fillable = ['name', 'description'];

    public static function sortear(): ?static
    {
        return static::inRandomOrder()->first();
    }

    public static function sortearOuManter(?int $lockedId): ?static
    {
        if ($lockedId && ($fragment = static::find($lockedId))) {
            return $fragment;
        }

        return static::sortear();
    }
}
