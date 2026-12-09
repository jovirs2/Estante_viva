<?php

namespace App\Http\Controllers;

use App\Models\SavedStory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function toggle(Request $request, SavedStory $story): RedirectResponse
    {
        abort_unless($story->is_published, 404);

        $user = $request->user();
        $result = $user->favoriteStories()->toggle($story->id);
        $user->forgetCachedIds();

        $added = count($result['attached']) > 0;

        return back()->with('ok', $added ? '“'.$story->title.'” entrou na sua lista de desejos.' : 'Removido da lista de desejos.');
    }
}
