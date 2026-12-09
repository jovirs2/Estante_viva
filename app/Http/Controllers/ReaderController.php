<?php

namespace App\Http\Controllers;

use App\Models\Chapter;
use App\Models\ReadingProgress;
use App\Models\SavedStory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReaderController extends Controller
{
    public function show(Request $request, SavedStory $story, ?Chapter $chapter = null): View|RedirectResponse
    {
        $user = $request->user();
        abort_unless($story->is_published || $user?->id === $story->user_id, 404);

        $story->load('user:id,name');
        $chapters = $story->chapters()->get();

        if ($chapters->isEmpty()) {
            return redirect()->route('marketplace.show', $story)->with('erro', 'Esta obra ainda não tem capítulos para ler.');
        }

        if ($chapter === null) {
            $resumeId = $user ? ReadingProgress::where('user_id', $user->id)->where('saved_story_id', $story->id)->value('chapter_id') : null;
            $target = $chapters->firstWhere('id', $resumeId) ?? $chapters->first();

            return redirect()->route('reader.show', [$story, $target]);
        }

        abort_unless($chapter->saved_story_id === $story->id, 404);

        if (! $story->canBeReadBy($user, $chapter)) {
            return redirect()->route('marketplace.show', $story)
                ->with('erro', 'Este capítulo faz parte da obra completa. Adquira-a para continuar a leitura.');
        }

        if ($user && ($user->id !== $story->user_id || $story->isImported())) {
            ReadingProgress::updateOrCreate(
                ['user_id' => $user->id, 'saved_story_id' => $story->id],
                ['chapter_id' => $chapter->id],
            );
        }

        $index = $chapters->search(fn (Chapter $item): bool => $item->id === $chapter->id);
        $previous = $index > 0 ? $chapters->get($index - 1) : null;
        $next = $chapters->get($index + 1);

        return view('reader.show', [
            'story' => $story,
            'chapter' => $chapter,
            'chapters' => $chapters,
            'previous' => $previous,
            'next' => $next,
            'position' => $index + 1,
            'canReadNext' => $next ? $story->canBeReadBy($user, $next) : false,
            'user' => $user,
        ]);
    }
}
