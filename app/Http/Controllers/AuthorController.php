<?php

namespace App\Http\Controllers;

use App\Models\SavedStory;
use App\Models\User;
use Illuminate\View\View;

class AuthorController extends Controller
{
    public function show(User $user): View
    {
        $stories = SavedStory::query()
            ->published()
            ->withCatalogStats()
            ->where('user_id', $user->id)
            ->orderByDesc('published_at')
            ->get();

        abort_if($stories->isEmpty() && auth()->id() !== $user->id, 404);

        return view('author.show', [
            'author' => $user,
            'stories' => $stories,
            'genres' => $stories->pluck('genre')->filter()->unique()->values(),
            'readers' => $stories->sum('purchases_count'),
            'reviewsCount' => $stories->sum('reviews_count'),
        ]);
    }
}
