<?php

namespace App\Http\Controllers;

use App\Models\SavedStory;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $entries = [['loc' => route('marketplace.index'), 'lastmod' => null]];

        foreach (SavedStory::query()->published()->orderByDesc('updated_at')->limit(5000)->get(['id', 'user_id', 'updated_at']) as $story) {
            $entries[] = ['loc' => route('marketplace.show', $story), 'lastmod' => $story->updated_at?->toAtomString()];
        }

        $authors = SavedStory::query()->published()->distinct()->pluck('user_id');
        foreach ($authors as $authorId) {
            $entries[] = ['loc' => route('authors.show', $authorId), 'lastmod' => null];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($entries as $entry) {
            $xml .= '  <url><loc>'.htmlspecialchars($entry['loc'], ENT_XML1).'</loc>'.($entry['lastmod'] ? '<lastmod>'.$entry['lastmod'].'</lastmod>' : '').'</url>'."\n";
        }
        $xml .= '</urlset>'."\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
