<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChapterRequest;
use App\Models\Chapter;
use App\Models\SavedStory;
use App\Support\Groq;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChapterController extends Controller
{
    public function store(ChapterRequest $request, SavedStory $story): RedirectResponse
    {
        $position = (int) Chapter::where('saved_story_id', $story->id)->max('position') + 1;

        $chapter = $story->chapters()->create([
            'position' => $position,
            'title' => $request->validated('title'),
            'body' => $request->validated('body'),
            'is_preview' => $position === 1 || $request->boolean('is_preview'),
        ]);

        return redirect()->route('capitulos.edit', [$story, $chapter])->with('ok', 'Capítulo criado. Pode escrever.');
    }

    public function edit(SavedStory $story, Chapter $chapter): View
    {
        $this->authorizeChapter($story, $chapter);

        $chapters = $story->chapters()->get(['id', 'saved_story_id', 'position', 'title']);
        $index = $chapters->search(fn (Chapter $item): bool => $item->id === $chapter->id);

        return view('capitulos.edit', [
            'story' => $story,
            'chapter' => $chapter,
            'chapters' => $chapters,
            'next' => $chapters->get($index + 1),
            'previous' => $index > 0 ? $chapters->get($index - 1) : null,
            'aiEnabled' => Groq::enabled(),
        ]);
    }

    public function update(ChapterRequest $request, SavedStory $story, Chapter $chapter): RedirectResponse
    {
        abort_unless($chapter->saved_story_id === $story->id, 404);

        $chapter->update([
            'title' => $request->validated('title'),
            'body' => $request->validated('body'),
            'is_preview' => $request->boolean('is_preview'),
        ]);

        $story->touch();

        if ($request->input('after') === 'next') {
            $next = $story->chapters()->where('position', '>', $chapter->position)->first();

            if ($next) {
                return redirect()->route('capitulos.edit', [$story, $next])->with('ok', 'Capítulo salvo.');
            }

            return redirect()->route('historias.edit', $story)->with('ok', 'Capítulo salvo. Era o último da obra.');
        }

        return redirect()->route('capitulos.edit', [$story, $chapter])->with('ok', 'Capítulo salvo.');
    }

    public function destroy(SavedStory $story, Chapter $chapter): RedirectResponse
    {
        $this->authorizeChapter($story, $chapter);

        $chapter->delete();
        $this->renumber($story);

        return redirect()->route('historias.edit', $story)->with('ok', 'Capítulo removido.');
    }

    public function move(Request $request, SavedStory $story, Chapter $chapter): RedirectResponse
    {
        $this->authorizeChapter($story, $chapter);

        $direction = $request->input('direction') === 'up' ? -1 : 1;
        $ids = $story->chapters()->pluck('id')->all();
        $index = array_search($chapter->id, $ids, true);
        $target = $index + $direction;

        if ($index !== false && isset($ids[$target])) {
            [$ids[$index], $ids[$target]] = [$ids[$target], $ids[$index]];

            foreach ($ids as $position => $id) {
                Chapter::whereKey($id)->update(['position' => $position + 1]);
            }
        }

        return redirect()->route('historias.edit', $story)->withFragment('capitulos');
    }

    private function authorizeChapter(SavedStory $story, Chapter $chapter): void
    {
        abort_unless($story->user_id === auth()->id(), 403);
        abort_unless($chapter->saved_story_id === $story->id, 404);
    }

    private function renumber(SavedStory $story): void
    {
        foreach ($story->chapters()->pluck('id') as $position => $id) {
            Chapter::whereKey($id)->update(['position' => $position + 1]);
        }
    }
}
