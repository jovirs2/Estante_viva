<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReviewRequest;
use App\Models\Review;
use App\Models\SavedStory;
use Illuminate\Http\RedirectResponse;

class ReviewController extends Controller
{
    public function store(ReviewRequest $request, SavedStory $story): RedirectResponse
    {
        abort_unless($story->is_published, 404);

        if ($story->user_id === $request->user()->id) {
            return back()->with('erro', 'Você não pode avaliar a própria obra.');
        }

        Review::updateOrCreate(
            ['user_id' => $request->user()->id, 'saved_story_id' => $story->id],
            ['rating' => $request->validated('rating'), 'body' => $request->validated('body')],
        );

        return redirect(route('marketplace.show', $story).'#avaliacoes')->with('ok', 'Obrigado! Sua avaliação já está na página da obra.');
    }

    public function destroy(Review $review): RedirectResponse
    {
        abort_unless($review->user_id === auth()->id(), 403);

        $story = $review->story;
        $review->delete();

        return redirect(route('marketplace.show', $story).'#avaliacoes')->with('ok', 'Avaliação removida.');
    }
}
