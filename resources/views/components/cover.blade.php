@props(['story', 'small' => false])
@php
    $tone = $story->tone();
    $hasImage = filled($story->cover_path);
@endphp
<div {{ $attributes->class(['cover', 'cover--img' => $hasImage, 'cover--sm' => $small]) }} data-tone="{{ $tone }}" @if (! $hasImage) role="img" aria-label="Capa de {{ $story->title }}, por {{ $story->authorName() }}" @endif>
    @if ($hasImage)
        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($story->cover_path) }}" alt="Capa de {{ $story->title }}" loading="lazy">
    @else
        <span class="cover__glyph" aria-hidden="true">{{ \App\Support\Catalog::glyph($story->genre) }}</span>
        <span class="cover__genre">{{ $story->genre ?: ($story->isImported() ? 'Livro' : 'Obra autoral') }}</span>
        <span class="cover__title">{{ $story->title }}</span>
        <span><span class="cover__rule"></span><span class="cover__author">{{ $story->authorName() }}</span></span>
    @endif
</div>
