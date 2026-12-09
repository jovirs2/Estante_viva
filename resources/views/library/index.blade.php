@extends('layouts.app')
@section('title', 'Minha biblioteca — Estante Viva')
@section('content')
<div class="container page">
    <div class="page-head">
        <div><h1 style="font-size:clamp(2rem,4vw,2.9rem)">Minha biblioteca</h1><p>Tudo o que você comprou ou adicionou, com o ponto onde parou a leitura.</p></div>
        <a class="btn" href="{{ route('marketplace.index') }}">Descobrir novos livros</a>
    </div>
    <nav class="subnav" aria-label="Áreas da conta">
        <a href="{{ route('library.index') }}" aria-current="page">Biblioteca</a>
        <a href="{{ route('historias.index') }}">Estúdio do autor</a>
        <a href="{{ route('profile.edit') }}">Conta</a>
    </nav>

    @if ($reading->isNotEmpty())
        <section class="section" style="margin-top:0" aria-labelledby="lendo">
            <div class="section__head"><h2 id="lendo">Continue lendo</h2></div>
            <div class="continue">
                @foreach ($reading as $progress)
                    @php($total = max($progress->story->chapters()->count(), 1))
                    <article class="continue-card">
                        <x-cover :story="$progress->story" :small="true" />
                        <div>
                            <h3><a href="{{ route('marketplace.show', $progress->story) }}">{{ $progress->story->title }}</a></h3>
                            <p class="small muted">{{ $progress->chapter ? 'Parou em: '.$progress->chapter->title : 'Comece pelo primeiro capítulo' }}</p>
                            <div class="progress" aria-hidden="true"><i style="width: {{ $progress->chapter ? round($progress->chapter->position / $total * 100) : 0 }}%"></i></div>
                            <a class="btn btn--sm" href="{{ route('reader.show', $progress->story) }}">Retomar leitura</a>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <section class="section" aria-labelledby="comprados">
        <div class="section__head">
            <div><h2 id="comprados">Minhas obras</h2><p>{{ $totalOwned }} {{ $totalOwned === 1 ? 'obra' : 'obras' }}@if ($spent > 0) · {{ \App\Support\Money::format($spent) }} investidos em leitura @endif</p></div>
        </div>

        @if ($totalOwned > 0)
            <form method="GET" action="{{ route('library.index') }}#comprados" class="library-tools">
                <label class="sr-only" for="busca-biblioteca">Buscar na biblioteca</label>
                <input class="input" id="busca-biblioteca" type="search" name="q" value="{{ $term }}" placeholder="Buscar por título, autor ou gênero">
                <label class="sr-only" for="ordem-biblioteca">Ordenar</label>
                <select class="select" id="ordem-biblioteca" name="ordem" data-autosubmit>
                    <option value="recentes" @selected($order === 'recentes')>Mais recentes</option>
                    <option value="titulo" @selected($order === 'titulo')>Título (A a Z)</option>
                </select>
                <button class="btn btn--sm" type="submit">Buscar</button>
                @if ($term !== '')<a class="link-btn small" href="{{ route('library.index', array_filter(['status' => $status, 'ordem' => $order !== 'recentes' ? $order : null])) }}#comprados">Limpar busca</a>@endif
                @if ($status !== '')<input type="hidden" name="status" value="{{ $status }}">@endif
            </form>
            <div class="chips" style="margin-bottom:1.4rem" aria-label="Filtrar por andamento">
                @foreach (['' => 'Todos', 'lendo' => 'Em leitura', 'novos' => 'Ainda não iniciados'] as $key => $label)
                    <a class="chip {{ $status === $key ? 'chip--on' : '' }}" href="{{ route('library.index', array_filter(['q' => $term, 'ordem' => $order !== 'recentes' ? $order : null, 'status' => $key])) }}#comprados">{{ $label }}</a>
                @endforeach
            </div>
        @endif

        @if ($totalOwned === 0)
            <div class="empty"><span class="glyph" aria-hidden="true">❦</span><h3>Sua estante está vazia.</h3><p>Comece por uma leitura gratuita ou compre a obra que mais chamou sua atenção.</p><a class="btn" href="{{ route('marketplace.index', ['price' => 'gratis']) }}">Ver leituras gratuitas</a></div>
        @elseif ($purchases->isEmpty())
            <div class="empty"><h3>Nada encontrado.</h3><p>Nenhuma obra da sua biblioteca combina com “{{ $term }}”.</p><a class="btn" href="{{ route('library.index') }}#comprados">Mostrar tudo</a></div>
        @else
            <div class="grid-books grid-books--shelf">
                @foreach ($purchases as $purchase)
                    <article class="book">
                        <a class="book__cover" href="{{ route('reader.show', $purchase->story) }}" aria-label="Ler {{ $purchase->story->title }}"><x-cover :story="$purchase->story" /></a>
                        <div class="book__body">
                            <h3 class="book__title"><a href="{{ route('marketplace.show', $purchase->story) }}">{{ $purchase->story->title }}</a></h3>
                            <p class="book__author">{{ $purchase->story->authorName() }}</p>
                            <a class="btn btn--sm btn--ghost" style="margin-top:.5rem" href="{{ route('reader.show', $purchase->story) }}">Ler</a>
                        </div>
                    </article>
                @endforeach
            </div>
            {{ $purchases->links() }}
        @endif
    </section>

    <section class="section" id="desejos" aria-labelledby="desejos-t">
        <div class="section__head"><div><h2 id="desejos-t">Lista de desejos</h2><p>Obras que você quer ler depois.</p></div></div>
        @if ($favorites->isEmpty())
            <p class="muted">Toque no coração de uma obra para guardá-la aqui.</p>
        @else
            <div class="grid-books">@foreach ($favorites as $story)<x-book-card :story="$story" />@endforeach</div>
        @endif
    </section>
</div>
@endsection
