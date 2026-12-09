<?php

namespace App\Http\Controllers;

use App\Models\SavedStory;
use App\Support\EpubBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExportController extends Controller
{
    /** O autor baixa a própria obra em EPUB. */
    public function epub(SavedStory $story, EpubBuilder $builder): BinaryFileResponse|RedirectResponse
    {
        abort_unless($story->user_id === auth()->id() && ! $story->isImported(), 403);

        try {
            $path = $builder->build($story);
        } catch (RuntimeException $exception) {
            return redirect()->route('historias.edit', $story)->with('erro', $exception->getMessage());
        }

        return response()
            ->download($path, Str::slug($story->title ?: 'obra').'.epub', ['Content-Type' => 'application/epub+zip'])
            ->deleteFileAfterSend(true);
    }
}
