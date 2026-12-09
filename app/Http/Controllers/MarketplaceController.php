<?php

namespace App\Http\Controllers;

use App\Models\Purchase;
use App\Models\SavedStory;
use App\Models\User;
use App\Support\Catalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MarketplaceController extends Controller
{
    private const SORTS = [
        'relevancia' => 'Mais relevantes',
        'recentes' => 'Lançamentos',
        'populares' => 'Mais lidos',
        'avaliados' => 'Melhor avaliados',
        'menor_preco' => 'Menor preço',
        'maior_preco' => 'Maior preço',
    ];

    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $genre = $request->string('genre')->trim()->toString();
        $price = $request->string('price')->trim()->toString();
        $minRating = max(0, min(5, $request->integer('rating')));
        $sort = $request->string('sort')->trim()->toString();
        $sort = array_key_exists($sort, self::SORTS) ? $sort : 'relevancia';

        $filtering = $search !== '' || $genre !== '' || $price !== '' || $minRating > 0 || $request->filled('sort') || $request->filled('page');

        $genreCounts = SavedStory::query()
            ->published()
            ->whereNotNull('genre')
            ->where('genre', '!=', '')
            ->selectRaw('genre, count(*) as total')
            ->groupBy('genre')
            ->orderByDesc('total')
            ->orderBy('genre')
            ->pluck('total', 'genre');

        if ($filtering) {
            return view('marketplace.index', [
                'filtering' => true,
                'stories' => $this->results($search, $genre, $price, $minRating, $sort),
                'genreCounts' => $genreCounts,
                'search' => $search,
                'genre' => $genre,
                'price' => $price,
                'minRating' => $minRating,
                'sort' => $sort,
                'sorts' => self::SORTS,
            ]);
        }

        $base = fn (): Builder => SavedStory::query()->published()->withCatalogStats();

        $popular = $base()->orderByDesc('purchases_count')->orderByDesc('views_count')->orderByDesc('published_at')->limit(10)->get();
        $spotlight = $popular->first();
        $latest = $base()->orderByDesc('published_at')->orderByDesc('id')->limit(10)->get();
        $topRated = $base()->has('reviews')->orderByDesc('reviews_avg_rating')->orderByDesc('reviews_count')->limit(10)->get();
        $free = $base()->where(fn (Builder $query) => $query->where('offer_type', 'free')->orWhere('price_cents', 0))->orderByDesc('published_at')->limit(10)->get();

        $shelves = $genreCounts->keys()->take(3)->map(fn (string $name): array => [
            'genre' => $name,
            'stories' => $base()->where('genre', $name)->orderByDesc('published_at')->limit(10)->get(),
        ])->filter(fn (array $shelf): bool => $shelf['stories']->isNotEmpty())->values();

        $authors = User::query()
            ->whereHas('stories', fn (Builder $query) => $query->published())
            ->withCount(['stories as published_stories_count' => fn (Builder $query) => $query->published()])
            ->orderByDesc('published_stories_count')
            ->orderBy('name')
            ->limit(6)
            ->get();

        return view('marketplace.index', [
            'filtering' => false,
            'spotlight' => $spotlight,
            'popular' => $popular,
            'latest' => $latest,
            'topRated' => $topRated,
            'free' => $free,
            'shelves' => $shelves,
            'authors' => $authors,
            'genreCounts' => $genreCounts,
            'search' => '',
            'genre' => '',
            'price' => '',
            'minRating' => 0,
            'sort' => 'relevancia',
            'sorts' => self::SORTS,
        ]);
    }

    public function show(Request $request, SavedStory $story): View
    {
        $isAuthor = $request->user()?->id === $story->user_id;
        abort_unless($story->is_published || $isAuthor, 404);

        $story->load(['user:id,name,bio', 'chapters:id,saved_story_id,position,title,is_preview,body'])
            ->loadAvg('reviews', 'rating')
            ->loadCount(['reviews', 'purchases', 'favoritedBy']);

        $sessionKey = 'viewed.'.$story->id;
        if ($story->is_published && ! $isAuthor && ! $request->session()->has($sessionKey)) {
            $request->session()->put($sessionKey, true);
            $story->increment('views_count');
        }

        $reviews = $story->reviews()->with('user:id,name')->latest()->limit(20)->get();
        $distribution = $story->reviews()->selectRaw('rating, count(*) as total')->groupBy('rating')->pluck('total', 'rating');
        $myReview = $request->user() ? $story->reviews()->where('user_id', $request->user()->id)->first() : null;

        $verifiedIds = Purchase::query()
            ->where('saved_story_id', $story->id)
            ->whereIn('user_id', $reviews->pluck('user_id'))
            ->pluck('user_id')
            ->all();

        $related = SavedStory::query()
            ->published()
            ->withCatalogStats()
            ->whereKeyNot($story->id)
            ->where(fn (Builder $query) => $query->where('user_id', $story->user_id)->when($story->genre, fn (Builder $inner) => $inner->orWhere('genre', $story->genre)))
            ->orderByDesc('purchases_count')
            ->orderByDesc('published_at')
            ->limit(6)
            ->get();

        return view('marketplace.show', [
            'story' => $story,
            'reviews' => $reviews,
            'distribution' => $distribution,
            'myReview' => $myReview,
            'verifiedIds' => $verifiedIds,
            'related' => $related,
            'owned' => $story->isOwnedBy($request->user()),
            'isAuthor' => $isAuthor,
        ]);
    }

    public function suggestions(Request $request): JsonResponse
    {
        $term = $request->string('q')->trim()->toString();

        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        $stories = SavedStory::query()
            ->published()
            ->with('user:id,name')
            ->where(function (Builder $query) use ($term): void {
                $query->where('title', 'like', "%{$term}%")
                    ->orWhereHas('user', fn (Builder $author) => $author->where('name', 'like', "%{$term}%"));
            })
            ->orderByDesc('views_count')
            ->limit(6)
            ->get();

        return response()->json($stories->map(fn (SavedStory $story): array => [
            'title' => $story->title,
            'author' => $story->authorName(),
            'genre' => $story->genre,
            'price' => $story->priceLabel(),
            'url' => route('marketplace.show', $story),
        ])->values());
    }

    private function results(string $search, string $genre, string $price, int $minRating, string $sort)
    {
        $query = SavedStory::query()->published()->withCatalogStats();

        if ($genre !== '') {
            $query->where('genre', $genre);
        }

        if ($search !== '') {
            $query->where(function (Builder $inner) use ($search): void {
                $inner->where('title', 'like', "%{$search}%")
                    ->orWhere('genre', 'like', "%{$search}%")
                    ->orWhere('synopsis', 'like', "%{$search}%")
                    ->orWhere('tags', 'like', "%{$search}%")
                    ->orWhere('author_name', 'like', "%{$search}%")
                    ->orWhereHas('user', fn (Builder $author) => $author->where('name', 'like', "%{$search}%"));
            });
        }

        match ($price) {
            'gratis' => $query->where(fn (Builder $inner) => $inner->where('offer_type', 'free')->orWhere('price_cents', 0)),
            'pago' => $query->where('offer_type', 'story')->where('price_cents', '>', 0),
            'ate20' => $query->where('price_cents', '<=', 2000),
            default => null,
        };

        if ($minRating > 0) {
            $query->whereIn('id', fn ($sub) => $sub->select('saved_story_id')->from('reviews')->groupBy('saved_story_id')->havingRaw('avg(rating) >= ?', [$minRating]));
        }

        match ($sort) {
            'recentes' => $query->orderByDesc('published_at')->orderByDesc('id'),
            'populares' => $query->orderByDesc('views_count')->orderByDesc('purchases_count'),
            'avaliados' => $query->orderByDesc('reviews_avg_rating')->orderByDesc('reviews_count'),
            'menor_preco' => $query->orderBy('price_cents')->orderBy('title'),
            'maior_preco' => $query->orderByDesc('price_cents')->orderBy('title'),
            default => $query->orderByDesc('purchases_count')->orderByDesc('views_count')->orderByDesc('published_at'),
        };

        return $query->paginate(12)->withQueryString();
    }
}
