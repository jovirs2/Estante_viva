<?php

namespace App\Http\Controllers;

use App\Support\Categorias;
use App\Support\StoryWorkshop;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PremiseController extends Controller
{
    public function index(): View
    {
        return $this->workshopView([
            'cards' => null,
            'premissa' => null,
            'locks' => [],
            'seed' => '',
            'genre' => 'Fantasia',
            'tone' => 'Melancólico',
            'voice' => 'Terceira pessoa',
            'directions' => [],
            'opening' => '',
            'titleSuggestions' => [],
            'synopsis' => '',
        ]);
    }

    public function gerar(Request $request, StoryWorkshop $workshop): View|RedirectResponse
    {
        $validated = $request->validate([
            'seed' => ['nullable', 'string', 'max:1500'],
            'genre' => ['required', 'string', 'in:'.implode(',', StoryWorkshop::GENRES)],
            'tone' => ['required', 'string', 'in:'.implode(',', StoryWorkshop::TONES)],
            'voice' => ['required', 'string', 'in:'.implode(',', StoryWorkshop::VOICES)],
            'locks' => ['sometimes', 'array:protagonista,cenario,anomalia,tabu'],
            'locks.protagonista' => ['nullable', 'integer', 'exists:protagonists,id'],
            'locks.cenario' => ['nullable', 'integer', 'exists:settings,id'],
            'locks.anomalia' => ['nullable', 'integer', 'exists:cosmic_anomalies,id'],
            'locks.tabu' => ['nullable', 'integer', 'exists:taboos,id'],
        ]);

        $locks = $validated['locks'] ?? [];
        $cards = [];

        foreach (Categorias::MAP as $key => $config) {
            $cards[$key] = $config['model']::sortearOuManter(isset($locks[$key]) ? (int) $locks[$key] : null);
        }

        if (collect($cards)->contains(null)) {
            return redirect()->route('home')->with('erro', 'O ateliê ainda precisa de ao menos um item em cada categoria.');
        }

        $genre = $validated['genre'];
        $tone = $validated['tone'];
        $voice = $validated['voice'];
        $seed = trim($validated['seed'] ?? '');
        $composition = $workshop->compose($cards, $seed, $genre, $tone, $voice);
        $premissa = $composition['premise'];
        $directions = $composition['directions'];
        $opening = $composition['opening'];
        $titleSuggestions = $composition['titleSuggestions'];
        $synopsis = $composition['synopsis'];

        return $this->workshopView(compact(
            'cards',
            'premissa',
            'locks',
            'seed',
            'genre',
            'tone',
            'voice',
            'directions',
            'opening',
            'titleSuggestions',
            'synopsis',
        ));
    }

    /**
     * @param array<string, mixed> $data
     */
    private function workshopView(array $data): View
    {
        return view('home', $data + [
            'genres' => StoryWorkshop::GENRES,
            'tones' => StoryWorkshop::TONES,
            'voices' => StoryWorkshop::VOICES,
        ]);
    }
}
