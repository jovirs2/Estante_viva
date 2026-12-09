<?php

namespace App\Http\Controllers;

use App\Models\Purchase;
use App\Models\ReadingProgress;
use App\Models\SavedStory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LibraryController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $reading = ReadingProgress::query()
            ->where('user_id', $user->id)
            ->whereHas('story', fn ($query) => $query->where('is_published', true)->orWhere('user_id', $user->id))
            ->with(['story.user:id,name', 'chapter:id,saved_story_id,position,title'])
            ->latest('updated_at')
            ->limit(4)
            ->get();

        $term = $request->string('q')->trim()->toString();
        $order = $request->string('ordem')->toString() === 'titulo' ? 'titulo' : 'recentes';
        $status = in_array($request->string('status')->toString(), ['lendo', 'novos'], true) ? $request->string('status')->toString() : '';
        $started = ReadingProgress::query()->where('user_id', $user->id)->select('saved_story_id');

        $owned = Purchase::query()->where('user_id', $user->id)->whereHas('story');
        $totalOwned = (clone $owned)->count();
        $spent = (int) (clone $owned)->sum('price_cents');

        $purchases = Purchase::query()
            ->where('user_id', $user->id)
            ->whereHas('story', function ($query) use ($term): void {
                if ($term === '') {
                    return;
                }

                $query->where(function ($inner) use ($term): void {
                    $inner->where('title', 'like', "%{$term}%")
                        ->orWhere('genre', 'like', "%{$term}%")
                        ->orWhereHas('user', fn ($author) => $author->where('name', 'like', "%{$term}%"));
                });
            })
            ->with('story.user:id,name')
            ->when($status === 'lendo', fn ($query) => $query->whereIn('saved_story_id', $started))
            ->when($status === 'novos', fn ($query) => $query->whereNotIn('saved_story_id', $started))
            ->when(
                $order === 'titulo',
                fn ($query) => $query->orderBy(SavedStory::query()->select('title')->whereColumn('saved_stories.id', 'purchases.saved_story_id')),
                fn ($query) => $query->latest(),
            )
            ->paginate(24)
            ->withQueryString();

        $favorites = $user->favoriteStories()
            ->published()
            ->withCatalogStats()
            ->orderByPivot('created_at', 'desc')
            ->get();

        return view('library.index', [
            'reading' => $reading,
            'purchases' => $purchases,
            'totalOwned' => $totalOwned,
            'term' => $term,
            'order' => $order,
            'status' => $status,
            'favorites' => $favorites,
            'spent' => $spent,
        ]);
    }

    /** Adiciona uma obra gratuita à biblioteca. */
    public function store(Request $request, SavedStory $story): RedirectResponse
    {
        abort_unless($story->is_published, 404);

        if (! $story->isFree()) {
            return back()->with('erro', 'Esta obra é paga. Coloque-a no carrinho para comprar.');
        }

        Purchase::firstOrCreate(
            ['user_id' => $request->user()->id, 'saved_story_id' => $story->id],
            ['price_cents' => 0, 'payment_method' => 'gratuito', 'reference' => null],
        );

        return back()->with('ok', '“'.$story->title.'” foi para a sua biblioteca.');
    }
}
