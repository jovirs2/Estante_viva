<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use DOMXPath;
use ZipArchive;

/**
 * Lê um arquivo EPUB e devolve metadados, capa e capítulos em texto puro.
 * Não executa nada do arquivo: só abre o zip e interpreta os XMLs/XHTMLs.
 */
class EpubReader
{
    private const MAX_IMAGE_BYTES = 8 * 1024 * 1024;

    private const BLOCK_TAGS = ['p', 'div', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'li', 'blockquote', 'section', 'article', 'tr', 'pre', 'ul', 'ol', 'table', 'dd', 'dt'];

    private const SKIP_TAGS = ['script', 'style', 'head', 'svg', 'img', 'nav', 'title'];

    /** Capítulos pequenos demais (dedicatórias, folhas de rosto) são juntados ao capítulo seguinte. */
    private const MIN_CHAPTER_CHARS = 150;

    /** Capítulos enormes são divididos em partes para a leitura não travar. */
    private const MAX_CHAPTER_CHARS = 30000;

    /**
     * @return array{title: string, authors: string, description: string, subject: string, cover: array{bytes: string, ext: string}|null, chapters: list<array{title: string, body: string}>}|null
     */
    public function read(string $path, bool $withChapters = true): ?array
    {
        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            return null;
        }

        try {
            $container = $zip->getFromName('META-INF/container.xml');

            if ($container === false) {
                return null;
            }

            $containerDom = new DOMDocument;
            if (! @$containerDom->loadXML($container)) {
                return null;
            }

            $rootfile = (string) (new DOMXPath($containerDom))->query('//*[local-name()="rootfile"]/@full-path')->item(0)?->nodeValue;
            $opfXml = $rootfile !== '' ? $zip->getFromName($rootfile) : false;

            if ($opfXml === false) {
                return null;
            }

            $opf = new DOMDocument;
            if (! @$opf->loadXML($opfXml)) {
                return null;
            }

            $xpath = new DOMXPath($opf);
            $baseDir = str_contains($rootfile, '/') ? dirname($rootfile) : '';

            $items = [];
            foreach ($xpath->query('//*[local-name()="manifest"]/*[local-name()="item"]') as $node) {
                $items[$node->getAttribute('id')] = [
                    'href' => $node->getAttribute('href'),
                    'type' => $node->getAttribute('media-type'),
                    'props' => $node->getAttribute('properties'),
                ];
            }

            $subject = $this->metadata($xpath, 'subject');

            return [
                'title' => $this->metadata($xpath, 'title'),
                'authors' => implode(', ', $this->metadataList($xpath, 'creator')),
                'description' => trim(html_entity_decode(strip_tags($this->metadata($xpath, 'description')), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
                'subject' => $subject,
                'cover' => $this->findCover($zip, $xpath, $items, $baseDir),
                'chapters' => $withChapters ? $this->chapters($zip, $xpath, $items, $baseDir) : [],
            ];
        } finally {
            $zip->close();
        }
    }

    private function metadata(DOMXPath $xpath, string $name): string
    {
        return $this->metadataList($xpath, $name)[0] ?? '';
    }

    /** @return list<string> */
    private function metadataList(DOMXPath $xpath, string $name): array
    {
        $values = [];

        foreach ($xpath->query('//*[local-name()="metadata"]/*[local-name()="'.$name.'"]') as $node) {
            $text = trim(preg_replace('/\s+/u', ' ', (string) $node->textContent) ?? '');

            if ($text !== '') {
                $values[] = $text;
            }
        }

        return $values;
    }

    /**
     * @param  array<string, array{href: string, type: string, props: string}>  $items
     * @return array{bytes: string, ext: string}|null
     */
    private function findCover(ZipArchive $zip, DOMXPath $xpath, array $items, string $baseDir): ?array
    {
        $candidates = [];

        foreach ($items as $item) {
            if (str_contains(' '.$item['props'].' ', ' cover-image ')) {
                $candidates[] = $item;
            }
        }

        $coverId = $xpath->query('//*[local-name()="metadata"]/*[local-name()="meta"][@name="cover"]/@content')->item(0)?->nodeValue;
        if ($coverId && isset($items[$coverId])) {
            $candidates[] = $items[$coverId];
        }

        foreach ($items as $id => $item) {
            if (stripos((string) $id, 'cover') !== false || stripos($item['href'], 'cover') !== false) {
                $candidates[] = $item;
            }
        }

        foreach ($candidates as $item) {
            if (! str_starts_with($item['type'], 'image/')) {
                continue;
            }

            $image = $this->extractImage($zip, $baseDir, $item['href']);

            if ($image !== null) {
                return $image;
            }
        }

        return null;
    }

    /**
     * @param  array<string, array{href: string, type: string, props: string}>  $items
     * @return list<array{title: string, body: string}>
     */
    private function chapters(ZipArchive $zip, DOMXPath $xpath, array $items, string $baseDir): array
    {
        $pieces = [];

        foreach ($xpath->query('//*[local-name()="spine"]/*[local-name()="itemref"]') as $ref) {
            $item = $items[$ref->getAttribute('idref')] ?? null;

            if (! $item || ! str_contains($item['type'], 'html') || str_contains(' '.$item['props'].' ', ' nav ')) {
                continue;
            }

            $html = $zip->getFromName($this->resolve($baseDir, $item['href']));

            if ($html === false || trim($html) === '') {
                continue;
            }

            [$heading, $paragraphs] = $this->extractText($html);

            if ($paragraphs !== []) {
                $pieces[] = ['title' => $heading, 'paragraphs' => $paragraphs];
            }
        }

        // Junta pedaços muito curtos: no começo do livro vão para o próximo capítulo, depois dele vão para o anterior.
        $merged = [];
        $carry = [];

        foreach ($pieces as $piece) {
            if (mb_strlen(implode('', $piece['paragraphs'])) < self::MIN_CHAPTER_CHARS) {
                if ($merged !== []) {
                    $last = array_key_last($merged);
                    $merged[$last]['paragraphs'] = [...$merged[$last]['paragraphs'], ...$piece['paragraphs']];
                } else {
                    $carry = [...$carry, ...$piece['paragraphs']];
                }

                continue;
            }

            $merged[] = ['title' => $piece['title'], 'paragraphs' => [...$carry, ...$piece['paragraphs']]];
            $carry = [];
        }

        if ($carry !== []) {
            $merged[] = ['title' => '', 'paragraphs' => $carry];
        }

        $chapters = [];
        $number = 0;

        foreach ($merged as $chapter) {
            $number++;
            $title = $chapter['title'] !== '' ? $chapter['title'] : 'Capítulo '.$number;

            foreach ($this->split($chapter['paragraphs']) as $index => $part) {
                $chapters[] = [
                    'title' => $index === 0 ? $title : $title.' (parte '.($index + 1).')',
                    'body' => implode("\n\n", $part),
                ];
            }
        }

        return $chapters;
    }

    /**
     * @param  list<string>  $paragraphs
     * @return list<list<string>>
     */
    private function split(array $paragraphs): array
    {
        $parts = [];
        $current = [];
        $size = 0;

        foreach ($paragraphs as $paragraph) {
            if ($size > 0 && $size + mb_strlen($paragraph) > self::MAX_CHAPTER_CHARS) {
                $parts[] = $current;
                $current = [];
                $size = 0;
            }

            $current[] = $paragraph;
            $size += mb_strlen($paragraph);
        }

        if ($current !== []) {
            $parts[] = $current;
        }

        return $parts;
    }

    /**
     * @return array{0: string, 1: list<string>} título (primeiro cabeçalho) e parágrafos
     */
    private function extractText(string $html): array
    {
        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_NOWARNING | LIBXML_NOERROR | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $heading = '';
        $xpath = new DOMXPath($dom);
        $first = $xpath->query('//h1|//h2|//h3')->item(0);

        if ($first) {
            $heading = trim(preg_replace('/\s+/u', ' ', (string) $first->textContent) ?? '');
            $heading = mb_strlen($heading) > 120 ? '' : $heading;
        }

        $body = $dom->getElementsByTagName('body')->item(0);
        $paragraphs = [];
        $buffer = '';

        if ($body) {
            $this->walk($body, $paragraphs, $buffer);
            $this->flush($paragraphs, $buffer);
        }

        // O cabeçalho já virou título do capítulo: tira a repetição do início do texto.
        if ($heading !== '' && isset($paragraphs[0]) && $paragraphs[0] === $heading) {
            array_shift($paragraphs);
        }

        return [$heading, $paragraphs];
    }

    /** @param  list<string>  $out */
    private function walk(DOMNode $node, array &$out, string &$buffer): void
    {
        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMText) {
                $buffer .= $child->nodeValue;

                continue;
            }

            if (! $child instanceof DOMElement) {
                continue;
            }

            $name = strtolower($child->nodeName);

            if (in_array($name, self::SKIP_TAGS, true)) {
                continue;
            }

            if ($name === 'br') {
                $buffer .= "\n";

                continue;
            }

            $isBlock = in_array($name, self::BLOCK_TAGS, true);

            if ($isBlock) {
                $this->flush($out, $buffer);
            }

            $this->walk($child, $out, $buffer);

            if ($isBlock) {
                $this->flush($out, $buffer);
            }
        }
    }

    /** @param  list<string>  $out */
    private function flush(array &$out, string &$buffer): void
    {
        $lines = array_map(
            fn (string $line): string => trim(preg_replace('/[ \t\x{00A0}]+/u', ' ', $line) ?? ''),
            explode("\n", $buffer),
        );

        $text = trim(implode("\n", array_filter($lines, fn (string $line): bool => $line !== '')));

        if ($text !== '') {
            $out[] = $text;
        }

        $buffer = '';
    }

    private function resolve(string $baseDir, string $href): string
    {
        $href = rawurldecode(strtok($href, '#') ?: $href);
        $segments = [];

        foreach (explode('/', ($baseDir !== '' ? $baseDir.'/' : '').$href) as $part) {
            if ($part === '..') {
                array_pop($segments);
            } elseif ($part !== '' && $part !== '.') {
                $segments[] = $part;
            }
        }

        return implode('/', $segments);
    }

    /** @return array{bytes: string, ext: string}|null */
    private function extractImage(ZipArchive $zip, string $baseDir, string $href): ?array
    {
        $bytes = $zip->getFromName($this->resolve($baseDir, $href));

        if ($bytes === false || strlen($bytes) > self::MAX_IMAGE_BYTES) {
            return null;
        }

        $info = @getimagesizefromstring($bytes);
        $ext = match ($info[2] ?? null) {
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_GIF => 'gif',
            IMAGETYPE_WEBP => 'webp',
            default => null,
        };

        return $ext ? ['bytes' => $bytes, 'ext' => $ext] : null;
    }
}
