@extends('layouts.app')

@section('title', $filtering && ($search !== '' || $genre !== '') ? trim(($search !== '' ? "“{$search}”" : '').' '.$genre).' — Estante Viva' : 'Estante Viva — ebooks de autores independentes')

@section('content')
@php
    $url = function (array $override = []) use ($search, $genre, $price, $minRating, $sort) {
        $params = array_merge([
            'q' => $search,
            'genre' => $genre,
            'price' => $price,
            'rating' => $minRating ?: null,
            'sort' => $sort !== 'relevancia' ? $sort : null,
        ], $override);

        return route('marketplace.index', array_filter($params, fn ($value) => $value !== null && $value !== '' && $value !== 0));
    };
@endphp

@if (! $filtering)
    {{-- ======================= Vitrine ======================= --}}
    <section class="hero" aria-labelledby="hero-title">
        <div class="container hero__inner">
            <div class="hero__copy">
                <h1 id="hero-title">Livros de quem escreve, na estante de quem lê.</h1>
                <p class="hero__lead">Descubra ebooks de autores independentes, leia a amostra de graça no navegador e compre só o que prender você.</p>
                <form class="hero-search" action="{{ route('marketplace.index') }}" method="GET" role="search">
                    <label class="sr-only" for="busca-hero">Buscar por título, autor ou assunto</label>
                    <input id="busca-hero" type="search" name="q" placeholder="Título, autor ou assunto" autocomplete="off">
                    <button class="btn btn--brass" type="submit">Buscar</button>
                </form>
                <p class="hero__facts"><span>Amostra grátis em cada obra</span><span>Leitura no navegador</span><span>Biblioteca sempre com você</span></p>
            </div>

            @if ($popular->isNotEmpty())
                <div class="hero-shelf" aria-label="Livros em alta">
                    @foreach ($popular->take(4) as $heroStory)
                        <a href="{{ route('marketplace.show', $heroStory) }}" aria-label="{{ $heroStory->title }}, por {{ $heroStory->authorName() }}"><x-cover :story="$heroStory" /></a>
                    @endforeach
                </div>
            @else
                <div class="hero-empty">
                    <p><strong>A estante ainda está vazia.</strong></p>
                    <p class="small" style="margin-top:.4rem">Publique a primeira obra e abra a livraria.</p>
                    <a class="btn btn--brass btn--sm" style="margin-top:1rem" href="{{ route('register') }}">Criar conta de autor</a>
                </div>
            @endif
        </div>
    </section>

    <div class="container" style="padding-bottom:clamp(3rem,6vw,5rem)">
        @if ($genreCounts->isNotEmpty())
            <section class="section" aria-labelledby="salas">
                <div class="section__head"><div><h2 id="salas">Explore por gênero</h2><p>Cada lombada leva a uma sala da livraria.</p></div><a class="section__more" href="{{ route('marketplace.index', ['sort' => 'recentes']) }}">Ver todo o acervo</a></div>
                <div class="spines">
                    @foreach ($genreCounts as $name => $total)
                        <a class="spine" href="{{ route('marketplace.index', ['genre' => $name]) }}" aria-label="{{ $name }}, {{ $total }} {{ $total === 1 ? 'obra' : 'obras' }}">
                            <span class="spine__glyph" aria-hidden="true">{{ \App\Support\Catalog::glyph($name) }}</span>
                            <span class="spine__name">{{ $name }}</span>
                            <small>{{ $total }}</small>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($spotlight)
            <section class="section" aria-label="Obra em destaque">
                <div class="spotlight">
                    <a href="{{ route('marketplace.show', $spotlight) }}" tabindex="-1" aria-hidden="true"><x-cover :story="$spotlight" /></a>
                    <div>
                        <span class="spotlight__tag">Em destaque</span>
                        <h2><a href="{{ route('marketplace.show', $spotlight) }}" style="color:inherit;text-decoration:none">{{ $spotlight->title }}</a></h2>
                        <p class="byline">de <a href="{{ route('authors.show', $spotlight->user_id) }}">{{ $spotlight->user->name }}</a> @if ($spotlight->genre)<span class="muted">· {{ $spotlight->genre }}</span>@endif</p>
                        <p style="margin-top:.5rem"><x-stars :value="$spotlight->reviews_avg_rating" :count="$spotlight->reviews_count" /></p>
                        @if ($spotlight->synopsis)<p class="spotlight__syn">{{ $spotlight->synopsis }}</p>@endif
                        <div class="spotlight__actions">
                            <a class="btn" href="{{ route('marketplace.show', $spotlight) }}">Conhecer a obra</a>
                            <a class="btn btn--ghost" href="{{ route('reader.show', $spotlight) }}">Ler amostra</a>
                            <span class="price {{ $spotlight->isFree() ? 'price--free' : '' }}" style="font-size:1.15rem">{{ $spotlight->priceLabel() }}</span>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        <x-shelf title="Os mais lidos" subtitle="O que os leitores estão escolhendo agora." :stories="$popular" :link="route('marketplace.index', ['sort' => 'populares'])" />
        <x-shelf title="Lançamentos" subtitle="Obras recém-chegadas à estante." :stories="$latest" :link="route('marketplace.index', ['sort' => 'recentes'])" />
        <x-shelf title="Melhor avaliados" subtitle="Notas dadas por quem já leu." :stories="$topRated" :link="route('marketplace.index', ['sort' => 'avaliados'])" />
        <x-shelf title="Leituras gratuitas" subtitle="Comece agora, sem gastar nada." :stories="$free" :link="route('marketplace.index', ['price' => 'gratis'])" />
        @foreach ($shelves as $shelf)
            <x-shelf :title="$shelf['genre']" :stories="$shelf['stories']" :link="route('marketplace.index', ['genre' => $shelf['genre']])" link-label="Ver sala completa" />
        @endforeach

        @if ($authors->isNotEmpty())
            <section class="section" aria-labelledby="autores">
                <div class="section__head"><div><h2 id="autores">Quem escreve por aqui</h2><p>Conheça os autores e siga o catálogo de cada um.</p></div></div>
                <div class="authors">
                    @foreach ($authors as $author)
                        <a class="author-card" href="{{ route('authors.show', $author) }}">
                            <span class="avatar-lg" aria-hidden="true">{{ $author->initials() }}</span>
                            <span><strong>{{ $author->name }}</strong><span class="small muted">{{ $author->published_stories_count }} {{ $author->published_stories_count === 1 ? 'obra publicada' : 'obras publicadas' }}</span></span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="section">
            <div class="callout">
                <div style="position:relative;z-index:1">
                    <h2>Tem um livro na gaveta?</h2>
                    <p>Escreva por capítulos, defina o preço e publique quando quiser. Você acompanha leituras, vendas e avaliações pelo estúdio.</p>
                    <div class="row" style="margin-top:1.4rem;position:relative;z-index:1">
                        <a class="btn btn--brass" href="{{ auth()->check() ? route('historias.create') : route('register') }}">{{ auth()->check() ? 'Começar uma nova obra' : 'Criar minha conta de autor' }}</a>
                        <a class="btn btn--ghost" style="color:#f1e1bf;border-color:#6a4d36" href="{{ route('home') }}">Buscar ideias no ateliê</a>
                    </div>
                </div>
                <ul>
                    <li>Editor de capítulos com contador de palavras</li>
                    <li>Capa pronta em um clique ou envie a sua</li>
                    <li>Amostra grátis para convencer novos leitores</li>
                    <li>Controle total: publique e retire quando quiser</li>
                </ul>
            </div>
        </section>
    </div>
@else
    {{-- ======================= Resultados ======================= --}}
    <div class="container page">
        <div class="page-head">
            <div>
                <h1 style="font-size:clamp(2rem,4vw,2.9rem)">
                    @if ($search !== '')Resultados para “{{ $search }}”
                    @elseif ($genre !== ''){{ $genre }}
                    @elseif ($price === 'gratis')Leituras gratuitas
                    @else Todo o acervo @endif
                </h1>
                <p>{{ $stories->total() }} {{ $stories->total() === 1 ? 'obra encontrada' : 'obras encontradas' }}@if ($genre !== '' && $search !== '') em {{ $genre }}@endif.</p>
            </div>
            <a class="btn btn--ghost btn--sm" href="{{ route('marketplace.index') }}">Voltar para a vitrine</a>
        </div>

        <div class="catalog">
            <aside>
                <button type="button" class="btn btn--ghost btn--sm filters-toggle" data-filters-toggle aria-expanded="false" aria-controls="filters" style="margin-bottom:1rem">Filtrar resultados</button>
                <div class="filters" id="filters">
                    <div>
                        <h3>Gênero</h3>
                        <ul class="filter-list">
                            <li><a href="{{ $url(['genre' => null, 'page' => null]) }}" class="{{ $genre === '' ? 'is-on' : '' }}">Todos</a></li>
                            @foreach ($genreCounts as $name => $total)
                                <li><a href="{{ $url(['genre' => $name]) }}" class="{{ $genre === $name ? 'is-on' : '' }}">{{ $name }} <span>{{ $total }}</span></a></li>
                            @endforeach
                        </ul>
                    </div>
                    <div>
                        <h3>Preço</h3>
                        <ul class="filter-list">
                            <li><a href="{{ $url(['price' => null]) }}" class="{{ $price === '' ? 'is-on' : '' }}">Qualquer preço</a></li>
                            <li><a href="{{ $url(['price' => 'gratis']) }}" class="{{ $price === 'gratis' ? 'is-on' : '' }}">Gratuitos</a></li>
                            <li><a href="{{ $url(['price' => 'ate20']) }}" class="{{ $price === 'ate20' ? 'is-on' : '' }}">Até R$ 20</a></li>
                            <li><a href="{{ $url(['price' => 'pago']) }}" class="{{ $price === 'pago' ? 'is-on' : '' }}">Somente pagos</a></li>
                        </ul>
                    </div>
                    <div>
                        <h3>Avaliação</h3>
                        <ul class="filter-list">
                            <li><a href="{{ $url(['rating' => null]) }}" class="{{ $minRating === 0 ? 'is-on' : '' }}">Todas</a></li>
                            <li><a href="{{ $url(['rating' => 4]) }}" class="{{ $minRating === 4 ? 'is-on' : '' }}">4 estrelas ou mais</a></li>
                            <li><a href="{{ $url(['rating' => 3]) }}" class="{{ $minRating === 3 ? 'is-on' : '' }}">3 estrelas ou mais</a></li>
                        </ul>
                    </div>
                </div>
            </aside>

            <section aria-label="Resultados">
                <div class="results-bar">
                    <div class="chips">
                        @if ($search !== '')<a class="chip chip--on" href="{{ $url(['q' => null]) }}" aria-label="Remover busca">“{{ $search }}” ×</a>@endif
                        @if ($genre !== '')<a class="chip chip--on" href="{{ $url(['genre' => null]) }}" aria-label="Remover gênero">{{ $genre }} ×</a>@endif
                        @if ($price !== '')<a class="chip chip--on" href="{{ $url(['price' => null]) }}" aria-label="Remover filtro de preço">{{ ['gratis' => 'Gratuitos', 'ate20' => 'Até R$ 20', 'pago' => 'Pagos'][$price] ?? $price }} ×</a>@endif
                        @if ($minRating > 0)<a class="chip chip--on" href="{{ $url(['rating' => null]) }}" aria-label="Remover filtro de avaliação">{{ $minRating }}+ estrelas ×</a>@endif
                    </div>
                    <form method="GET" action="{{ route('marketplace.index') }}" class="row">
                        @foreach (['q' => $search, 'genre' => $genre, 'price' => $price] as $key => $value)
                            @if ($value !== '')<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
                        @endforeach
                        @if ($minRating > 0)<input type="hidden" name="rating" value="{{ $minRating }}">@endif
                        <label class="small muted" for="ordenar">Ordenar por</label>
                        <select class="select" id="ordenar" name="sort" data-autosubmit>
                            @foreach ($sorts as $key => $label)<option value="{{ $key }}" @selected($sort === $key)>{{ $label }}</option>@endforeach
                        </select>
                        <noscript><button class="btn btn--sm" type="submit">Aplicar</button></noscript>
                    </form>
                </div>

                @if ($stories->isEmpty())
                    <div class="empty">
                        <span class="glyph" aria-hidden="true">✦</span>
                        <h2>Nada por aqui ainda.</h2>
                        <p>Não encontramos obras com esses filtros. Tente outro termo, remova um filtro ou volte para a vitrine.</p>
                        <a class="btn" href="{{ route('marketplace.index') }}">Ver a vitrine</a>
                    </div>
                @else
                    <div class="grid-books">
                        @foreach ($stories as $story)<x-book-card :story="$story" />@endforeach
                    </div>
                    {{ $stories->links() }}
                @endif
            </section>
        </div>
    </div>
@endif
@endsection
