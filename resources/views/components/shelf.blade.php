@props(['title', 'subtitle' => null, 'stories', 'link' => null, 'linkLabel' => 'Ver todos'])
@if ($stories->isNotEmpty())
<section class="section" aria-labelledby="shelf-{{ \Illuminate\Support\Str::slug($title) }}">
    <div class="section__head">
        <div>
            <h2 id="shelf-{{ \Illuminate\Support\Str::slug($title) }}">{{ $title }}</h2>
            @if ($subtitle)<p>{{ $subtitle }}</p>@endif
        </div>
        @if ($link)<a class="section__more" href="{{ $link }}">{{ $linkLabel }}</a>@endif
    </div>
    <div class="shelf-row">
        <button type="button" class="shelf-nav shelf-nav--prev" aria-label="Voltar na prateleira" hidden><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg></button>
        <div class="shelf-track" tabindex="0" role="group" aria-label="{{ $title }}">
            @foreach ($stories as $shelfStory)<x-book-card :story="$shelfStory" />@endforeach
        </div>
        <button type="button" class="shelf-nav shelf-nav--next" aria-label="Avançar na prateleira"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg></button>
    </div>
</section>
@endif
