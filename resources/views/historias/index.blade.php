@extends('layouts.app')
@section('title', 'Estúdio do autor — Estante Viva')
@section('content')
<div class="container page studio-page">
    <div class="page-head studio-head">
        <div class="studio-head__copy"><span class="studio-kicker">SEU ESPAÇO DE CRIAÇÃO</span><h1>Estúdio do autor</h1><p>Escreva por capítulos, cuide da apresentação da obra e acompanhe cada etapa até a publicação.</p></div>
        <div class="row studio-head__actions"><a class="btn btn--ghost" href="{{ route('home') }}">Ateliê de ideias</a><a class="btn btn--brass" href="{{ route('historias.create') }}">Nova obra <span aria-hidden="true">↗</span></a></div>
    </div>
    <nav class="subnav" aria-label="Áreas da conta">
        <a href="{{ route('library.index') }}">Biblioteca</a>
        <a href="{{ route('historias.index') }}" aria-current="page">Estúdio do autor</a>
        <a href="{{ route('profile.edit') }}">Conta</a>
    </nav>

    @if ($stories->isNotEmpty())
        <div class="stat-row">
            <div class="stat"><strong>{{ $totals['published'] }}/{{ $totals['works'] }}</strong><span>obras na vitrine</span></div>
            <div class="stat"><strong>{{ number_format($totals['views'], 0, ',', '.') }}</strong><span>visitas às páginas</span></div>
            <div class="stat"><strong>{{ $totals['sales'] }}</strong><span>leitores conquistados</span></div>
            <div class="stat"><strong>{{ \App\Support\Money::format($totals['revenue']) }}</strong><span>em vendas registradas</span></div>
        </div>
    @endif

    <div class="works">
        @forelse ($stories as $story)
            <article class="work">
                <x-cover :story="$story" :small="true" />
                <div>
                    <div class="row"><h3><a href="{{ route('historias.edit', $story) }}">{{ $story->title }}</a></h3><span class="status {{ $story->is_published ? 'status--on' : '' }}">{{ $story->is_published ? 'Na vitrine' : 'Rascunho privado' }}</span></div>
                    <p class="small muted">{{ $story->genre ?: 'Sem gênero' }} · {{ $story->chapters_count }} {{ $story->chapters_count === 1 ? 'capítulo' : 'capítulos' }} · {{ $story->priceLabel() }} · editada {{ $story->updated_at->diffForHumans() }}</p>
                    <div class="work__stats">
                        <span>{{ $story->views_count }} visitas</span>
                        <span>{{ $story->purchases_count }} {{ $story->purchases_count === 1 ? 'leitor' : 'leitores' }}</span>
                        <span>{{ $story->favorited_by_count }} {{ $story->favorited_by_count === 1 ? 'desejo' : 'desejos' }}</span>
                        <span>{{ $story->reviews_count > 0 ? number_format((float) $story->reviews_avg_rating, 1, ',', '.').' ★ ('.$story->reviews_count.')' : 'sem avaliações' }}</span>
                    </div>
                </div>
                <div class="work__actions">
                    <a class="btn btn--sm" href="{{ route('historias.edit', $story) }}">Editar</a>
                    <a class="btn btn--sm btn--ghost" href="{{ route('marketplace.show', $story) }}">{{ $story->is_published ? 'Ver na vitrine' : 'Ver prévia' }}</a>
                </div>
            </article>
        @empty
            <div class="empty">
                <span class="glyph" aria-hidden="true">✎</span>
                <h2>Sua primeira obra começa aqui.</h2>
                <p>Crie um rascunho privado, escreva os capítulos e publique quando estiver pronto. Sem ideia ainda? O ateliê sugere pontos de partida.</p>
                <div class="row" style="justify-content:center"><a class="btn" href="{{ route('historias.create') }}">Começar uma obra</a><a class="btn btn--ghost" href="{{ route('home') }}">Buscar ideias</a></div>
            </div>
        @endforelse
    </div>
</div>
@endsection
