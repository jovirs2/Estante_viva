@extends('layouts.reader')
@section('title', $chapter->title.' · '.$story->title)
@section('content')
<div class="reader">
    <header class="reader-bar">
        <a class="reader-btn" href="{{ route('marketplace.show', $story) }}" aria-label="Voltar para a página da obra">‹ Obra</a>
        <button class="reader-btn" type="button" data-open-toc>Sumário</button>
        <div class="title">{{ $story->title }}<small>{{ $chapter->title }} · {{ $position }} de {{ $chapters->count() }}</small></div>
        <button class="reader-btn" type="button" data-open-panel aria-expanded="false" aria-controls="reader-panel" aria-label="Ajustes de leitura">Aa</button>
    </header>
    <div class="reader-progress" aria-hidden="true"><i></i></div>

    <div class="reader-panel" id="reader-panel" hidden>
        <div><h2>Tema</h2><div class="seg"><button type="button" data-pref="theme:papel" aria-pressed="true">Papel</button><button type="button" data-pref="theme:sepia" aria-pressed="false">Sépia</button><button type="button" data-pref="theme:noite" aria-pressed="false">Noite</button></div></div>
        <div><h2>Tamanho do texto</h2><div class="seg"><button type="button" data-pref="size:down" aria-label="Diminuir texto">A−</button><button type="button" data-pref="size:up" aria-label="Aumentar texto">A+</button></div></div>
        <div><h2>Fonte</h2><div class="seg"><button type="button" data-pref="font:serif" aria-pressed="true">Com serifa</button><button type="button" data-pref="font:sans" aria-pressed="false">Sem serifa</button></div></div>
        <div><h2>Largura da coluna</h2><div class="seg"><button type="button" data-pref="width:narrow">Estreita</button><button type="button" data-pref="width:normal">Média</button><button type="button" data-pref="width:wide">Larga</button></div></div>
    </div>

    <div class="reader-scrim" id="reader-scrim" hidden></div>
    <aside class="reader-toc" id="reader-toc" hidden aria-label="Sumário">
        <div class="row row--between"><strong style="font-family:var(--font-display);font-size:1.2rem">{{ $story->title }}</strong><button class="reader-btn" type="button" data-close-toc>Fechar</button></div>
        <ol>
            @foreach ($chapters as $item)
                @if ($story->canBeReadBy($user, $item))
                    <li><a href="{{ route('reader.show', [$story, $item]) }}" @if ($item->id === $chapter->id) aria-current="page" @endif>{{ $loop->iteration }}. {{ $item->title }}</a></li>
                @else
                    <li><span class="locked">🔒 {{ $loop->iteration }}. {{ $item->title }}</span></li>
                @endif
            @endforeach
        </ol>
    </aside>

    <article class="reader-article">
        <h1>{{ $chapter->title }}</h1>
        <p class="kicker">{{ $story->title }}, de {{ $story->authorName() }} · cerca de {{ max(1, (int) ceil($chapter->wordCount() / 200)) }} min de leitura</p>
        <div class="reader-text">
            @forelse ($chapter->paragraphs() as $paragraph)<p>{!! nl2br(e($paragraph)) !!}</p>@empty<p>Este capítulo ainda não tem texto.</p>@endforelse
        </div>

        <div class="reader-end">
            @if ($next && $canReadNext)
                <p class="muted">Fim do capítulo.</p>
            @elseif ($next)
                <div class="reader-lock">
                    <p><strong>Fim da amostra gratuita.</strong></p>
                    <p class="small muted" style="margin:.4rem 0 1rem">O próximo capítulo faz parte da obra completa.</p>
                    <a class="btn" href="{{ route('marketplace.show', $story) }}">{{ $story->isFree() ? 'Adicionar à biblioteca' : 'Ver opções de compra' }}</a>
                </div>
            @else
                <p><strong>Fim da obra.</strong></p>
                <a class="btn btn--ghost" href="{{ route('marketplace.show', $story) }}#avaliacoes">Avaliar esta obra</a>
            @endif
            <div class="nav">
                @if ($previous)<a class="reader-btn" data-prev-chapter href="{{ route('reader.show', [$story, $previous]) }}">‹ {{ $previous->title }}</a>@endif
                @if ($next && $canReadNext)<a class="reader-btn" data-next-chapter href="{{ route('reader.show', [$story, $next]) }}">{{ $next->title }} ›</a>@endif
            </div>
        </div>
    </article>
</div>
@endsection
