<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStoryRequest;
use App\Http\Requests\UpdateStoryRequest;
use App\Models\SavedStory;
use App\Support\Catalog;
use App\Support\Groq;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Estúdio do autor: tudo o que a pessoa escreve e publica a partir da própria conta.
 */
class SavedStoryController extends Controller
{
    public function index(): View
    {
        $stories = SavedStory::query()
            ->where('user_id', auth()->id())
            ->authored()
            ->withCount(['chapters', 'purchases', 'reviews', 'favoritedBy'])
            ->withAvg('reviews', 'rating')
            ->withSum('purchases', 'price_cents')
            ->latest('updated_at')
            ->get();

        return view('historias.index', [
            'stories' => $stories,
            'totals' => [
                'works' => $stories->count(),
                'published' => $stories->where('is_published', true)->count(),
                'views' => $stories->sum('views_count'),
                'sales' => $stories->sum('purchases_count'),
                'revenue' => (int) $stories->sum('purchases_sum_price_cents'),
            ],
        ]);
    }

    public function create(): View
    {
        return view('historias.create', ['genres' => Catalog::GENRES]);
    }

    public function store(StoreStoryRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $opening = $data['draft'] ?? null;
        unset($data['draft']);

        $data['premise'] = $data['premise'] ?? '';
        $data['strangeness_level'] = $data['strangeness_level'] ?? 3;

        $story = $request->user()->stories()->create($data);

        if (filled($opening)) {
            $story->chapters()->create(['position' => 1, 'title' => 'Capítulo 1', 'body' => $opening, 'is_preview' => true]);
        }

        return redirect()->route('historias.edit', $story)->with('ok', 'Obra criada. Agora é só continuar escrevendo: ela fica privada até você publicar.');
    }

    public function edit(SavedStory $story): View
    {
        $this->authorizeStory($story);

        $story->load('chapters')->loadCount(['purchases', 'reviews', 'favoritedBy'])->loadAvg('reviews', 'rating');

        return view('historias.edit', [
            'story' => $story,
            'genres' => Catalog::GENRES,
            'tones' => Catalog::TONES,
            'blockers' => $story->publishBlockers(),
            'aiEnabled' => Groq::enabled(),
        ]);
    }

    public function update(UpdateStoryRequest $request, SavedStory $story): RedirectResponse
    {
        $data = $request->validated();
        unset($data['cover'], $data['remove_cover']);

        $data['tags'] = $this->parseTags((string) ($data['tags'] ?? ''));
        $data['is_published'] = $request->boolean('is_published');

        if ($data['offer_type'] === 'free') {
            $data['price_cents'] = 0;
        }

        if ($request->hasFile('cover')) {
            $this->deleteCover($story);
            $data['cover_path'] = $request->file('cover')->store('covers', 'public');
        } elseif ($request->boolean('remove_cover')) {
            $this->deleteCover($story);
            $data['cover_path'] = null;
        }

        $wasPublished = $story->is_published;
        $story->fill($data);

        if ($story->is_published) {
            $blockers = $story->publishBlockers();

            if ($blockers !== []) {
                $story->is_published = false;
                $story->save();

                return redirect()->route('historias.edit', $story)
                    ->withErrors(['is_published' => $blockers])
                    ->with('erro', 'Salvamos suas alterações, mas a obra ainda não pode ir para a vitrine.');
            }

            $story->published_at ??= now();
        }

        $story->save();

        $message = match (true) {
            $story->is_published && ! $wasPublished => 'Sua obra está na vitrine! Leitores já podem encontrá-la.',
            ! $story->is_published && $wasPublished => 'Obra retirada da vitrine. Ela voltou a ser privada.',
            default => 'Alterações salvas.',
        };

        return redirect()->route('historias.edit', $story)->with('ok', $message);
    }

    public function destroy(SavedStory $story): RedirectResponse
    {
        $this->authorizeStory($story);

        $this->deleteCover($story);
        $story->delete();

        return redirect()->route('historias.index')->with('ok', 'Obra apagada.');
    }

    private function authorizeStory(SavedStory $story): void
    {
        abort_unless($story->user_id === auth()->id(), 403);
    }

    private function deleteCover(SavedStory $story): void
    {
        if ($story->cover_path) {
            Storage::disk('public')->delete($story->cover_path);
        }
    }

    /**
     * @return list<string>
     */
    private function parseTags(string $input): array
    {
        return collect(explode(',', $input))
            ->map(fn (string $tag): string => mb_substr(trim($tag), 0, 24))
            ->filter()
            ->unique(fn (string $tag): string => mb_strtolower($tag))
            ->take(6)
            ->values()
            ->all();
    }
}
