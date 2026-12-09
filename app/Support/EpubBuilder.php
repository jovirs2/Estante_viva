<?php

namespace App\Support;

use App\Models\SavedStory;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

/**
 * Gera um arquivo EPUB 3 a partir de uma obra do estúdio, para o autor baixar e levar para onde quiser.
 */
class EpubBuilder
{
    /** Devolve o caminho de um arquivo temporário .epub (quem chama deve apagá-lo depois). */
    public function build(SavedStory $story): string
    {
        $story->loadMissing(['chapters', 'user']);
        $chapters = $story->chapters->filter(fn ($chapter): bool => trim((string) $chapter->body) !== '')->values();

        if ($chapters->isEmpty()) {
            throw new RuntimeException('A obra ainda não tem capítulos com texto.');
        }

        $path = tempnam(sys_get_temp_dir(), 'epub');
        $zip = new ZipArchive;

        if ($path === false || $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Não foi possível criar o arquivo EPUB.');
        }

        // O "mimetype" precisa ser o primeiro arquivo e ficar sem compressão.
        $zip->addFromString('mimetype', 'application/epub+zip');
        $zip->setCompressionName('mimetype', ZipArchive::CM_STORE);

        $zip->addFromString('META-INF/container.xml', '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<container version="1.0" xmlns="urn:oasis:names:tc:opendocument:xmlns:container"><rootfiles><rootfile full-path="OEBPS/content.opf" media-type="application/oebps-package+xml"/></rootfiles></container>');
        $zip->addFromString('OEBPS/style.css', "body{font-family:serif;line-height:1.6;margin:5%}h1{text-align:center;margin:2em 0 1.2em}p{margin:0;text-indent:1.4em;text-align:justify}p+p{margin-top:.2em}p.first{text-indent:0}\n");

        $cover = $this->cover($story);
        $manifest = [
            '<item id="nav" href="nav.xhtml" media-type="application/xhtml+xml" properties="nav"/>',
            '<item id="css" href="style.css" media-type="text/css"/>',
        ];
        $spine = [];
        $toc = [];

        if ($cover) {
            $zip->addFromString('OEBPS/cover.'.$cover['ext'], $cover['bytes']);
            $manifest[] = '<item id="cover-image" href="cover.'.$cover['ext'].'" media-type="'.$cover['mime'].'" properties="cover-image"/>';
        }

        foreach ($chapters as $index => $chapter) {
            $id = 'c'.($index + 1);
            $zip->addFromString("OEBPS/{$id}.xhtml", $this->chapterHtml($story, $chapter->title, (string) $chapter->body));
            $manifest[] = '<item id="'.$id.'" href="'.$id.'.xhtml" media-type="application/xhtml+xml"/>';
            $spine[] = '<itemref idref="'.$id.'"/>';
            $toc[] = '<li><a href="'.$id.'.xhtml">'.$this->e($chapter->title).'</a></li>';
        }

        $zip->addFromString('OEBPS/nav.xhtml', $this->wrap($story, 'Sumário', '<nav xmlns:epub="http://www.idpf.org/2007/ops" epub:type="toc" id="toc"><h1>Sumário</h1><ol>'.implode('', $toc).'</ol></nav>'));

        $author = $story->authorName();
        $opf = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<package xmlns="http://www.idpf.org/2007/opf" version="3.0" unique-identifier="bookid" xml:lang="pt-BR">'
            .'<metadata xmlns:dc="http://purl.org/dc/elements/1.1/">'
            .'<dc:identifier id="bookid">urn:estante-viva:obra-'.$story->id.'</dc:identifier>'
            .'<dc:title>'.$this->e($story->title).'</dc:title>'
            .'<dc:creator>'.$this->e($author).'</dc:creator>'
            .'<dc:language>pt-BR</dc:language>'
            .($story->synopsis ? '<dc:description>'.$this->e($story->synopsis).'</dc:description>' : '')
            .($story->genre ? '<dc:subject>'.$this->e($story->genre).'</dc:subject>' : '')
            .'<meta property="dcterms:modified">'.gmdate('Y-m-d\TH:i:s\Z').'</meta>'
            .($cover ? '<meta name="cover" content="cover-image"/>' : '')
            .'</metadata><manifest>'.implode('', $manifest).'</manifest><spine>'.implode('', $spine).'</spine></package>';

        $zip->addFromString('OEBPS/content.opf', $opf);
        $zip->close();

        return $path;
    }

    private function chapterHtml(SavedStory $story, string $title, string $body): string
    {
        $paragraphs = preg_split('/\R{2,}/u', trim($body)) ?: [];
        $html = '<h1>'.$this->e($title).'</h1>';

        foreach (array_values(array_filter(array_map('trim', $paragraphs))) as $index => $paragraph) {
            $html .= '<p'.($index === 0 ? ' class="first"' : '').'>'.nl2br($this->e($paragraph), true).'</p>';
        }

        return $this->wrap($story, $title, $html);
    }

    private function wrap(SavedStory $story, string $title, string $inner): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<!DOCTYPE html>'."\n"
            .'<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="pt-BR"><head><meta charset="utf-8"/><title>'.$this->e($title).'</title><link rel="stylesheet" type="text/css" href="style.css"/></head><body>'.$inner.'</body></html>';
    }

    /** @return array{bytes: string, ext: string, mime: string}|null */
    private function cover(SavedStory $story): ?array
    {
        if (! $story->cover_path || ! Storage::disk('public')->exists($story->cover_path)) {
            return null;
        }

        $bytes = Storage::disk('public')->get($story->cover_path);
        $info = @getimagesizefromstring((string) $bytes);

        $map = [IMAGETYPE_JPEG => ['jpg', 'image/jpeg'], IMAGETYPE_PNG => ['png', 'image/png'], IMAGETYPE_GIF => ['gif', 'image/gif'], IMAGETYPE_WEBP => ['webp', 'image/webp']];
        $type = $map[$info[2] ?? 0] ?? null;

        return $type ? ['bytes' => (string) $bytes, 'ext' => $type[0], 'mime' => $type[1]] : null;
    }

    private function e(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
