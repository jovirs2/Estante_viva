@extends('layouts.app')

@section('title', $story->title.' — '.$story->user->name.' | Estante Viva')
@section('description', \Illuminate\Support\Str::limit(strip_tags((string) ($story->synopsis ?: $story->premise)), 155))

@push('head')
    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'Book',
        'name' => $story->title,
        'author' => ['@type' => 'Person', 'name' => $story->user->name],
        'genre' => $story->genre,
        'description' => $story->synopsis,
        'inLanguage' => 'pt-BR',
        'url' => route('marketplace.show', $story),
        'offers' => ['@type' => 'Offer', 'price' => number_format($story->isFree() ? 0 : $story->price_cents / 100, 2, '.', ''), 'priceCurrency' => 'BRL'],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
@php
    $user = auth()->user();
    $chapters = $story->chapters;
    $firstReadable = $chapters->first(fn ($chapter) => $story->canBeReadBy($user, $chapter));
    $inCart = \App\Support\Cart::has($story->id);
    $favorited = $user && in_array($story->id, $user->favoriteIds(), true);
    $avg = $story->reviews_avg_rating;
@endphp
<div class="container page">
    <nav class="crumbs" aria-label="Você está em">
        <a href="{{ route('marketplace.index') }}">Vitrine</a><span aria-hidden="true">/</span>
        @if ($story->genre)<a href="{{ route('marketplace.index', ['genre' => $story->genre]) }}">{{ $story->genre }}</a><span aria-hidden="true">/</span>@endif
        <span>{{ $story->title }}</span>
    </nav>

    @unless ($story->is_published)
        <div class="draft-banner"><strong>Prévia privada.</strong> Só você vê esta página enquanto a obra não estiver na vitrine. <a href="{{ route('historias.edit', $story) }}">Voltar para a edição</a>.</div>
    @endunless

    <article class="book-page">
        <div class="book-page__side">
            <x-cover :story="$story" />
            <div class="row" style="justify-content:center;margin-top:1.2rem">
                @auth
                    <form method="POST" action="{{ route('favorites.toggle', $story) }}">@csrf
                        <button class="btn btn--ghost btn--sm" type="submit" aria-pressed="{{ $favorited ? 'true' : 'false' }}">{{ $favorited ? '♥ Na lista de desejos' : '♡ Lista de desejos' }}</button>
                    </form>
                @else
                    <a class="btn btn--ghost btn--sm" href="{{ route('login') }}">♡ Lista de desejos</a>
                @endauth
                <button class="btn btn--ghost btn--sm" type="button" data-copy="{{ route('marketplace.show', $story) }}">Compartilhar</button>
            </div>
        </div>

        <div>
            <h1>{{ $story->title }}</h1>
            <p class="byline">de <a href="{{ route('authors.show', $story->user_id) }}">{{ $story->user->name }}</a></p>
            <p style="margin-top:.8rem"><x-stars :value="$avg" :count="$story->reviews_count" /></p>

            <div class="facts">
                @if ($story->genre)<span><strong>{{ $story->genre }}</strong></span>@endif
                <span><strong>{{ $chapters->count() }}</strong> {{ $chapters->count() === 1 ? 'capítulo' : 'capítulos' }}</span>
                @if ($chapters->isNotEmpty())<span>cerca de <strong>{{ $story->readingMinutes() }} min</strong> de leitura</span>@endif
                @if ($story->purchases_count > 0)<span><strong>{{ $story->purchases_count }}</strong> {{ $story->purchases_count === 1 ? 'leitor' : 'leitores' }}</span>@endif
                @if ($story->published_at)<span>publicado em {{ $story->published_at->translatedFormat('d \d\e F \d\e Y') }}</span>@endif
            </div>

            @if (! empty($story->tags))
                <div class="chips" style="margin-top:1rem">
                    @foreach ($story->tags as $tag)<a class="chip chip--tag" href="{{ route('marketplace.index', ['q' => $tag]) }}">{{ $tag }}</a>@endforeach
                </div>
            @endif

            <div class="buybox">
                @if ($isAuthor)
                    <div class="owned-banner">Esta é a sua obra.</div>
                    <div class="buybox__actions">
                        <a class="btn" href="{{ route('historias.edit', $story) }}">Editar obra</a>
                        @if ($chapters->isNotEmpty())<a class="btn btn--ghost" href="{{ route('reader.show', $story) }}">Ler como leitor</a>@endif
                    </div>
                @elseif ($owned)
                    <div class="owned-banner">✓ Esta obra está na sua biblioteca.</div>
                    <div class="buybox__actions">
                        @if ($chapters->isNotEmpty())<a class="btn btn--lg" href="{{ route('reader.show', $story) }}">Continuar lendo</a>@endif
                        <a class="btn btn--ghost" href="{{ route('library.index') }}">Ver biblioteca</a>
                    </div>
                @elseif ($story->isFree())
                    <div class="buybox__price price--free">Gratuito</div>
                    <div class="buybox__actions">
                        @auth
                            <form method="POST" action="{{ route('library.store', $story) }}">@csrf<button class="btn btn--lg btn--green" type="submit">Adicionar à biblioteca</button></form>
                        @else
                            <a class="btn btn--lg btn--green" href="{{ route('login') }}">Entrar para adicionar</a>
                        @endauth
                        @if ($chapters->isNotEmpty())<a class="btn btn--ghost btn--lg" href="{{ route('reader.show', $story) }}">Ler agora</a>@endif
                    </div>
                    <ul class="buybox__notes"><li>Leitura completa e sem custo</li><li>Fica salva na sua biblioteca, com progresso de leitura</li></ul>
                @else
                    <div class="buybox__price">{{ $story->priceLabel() }}<small>ebook · leitura no navegador</small></div>
                    <div class="buybox__actions">
                        <form method="POST" action="{{ route('cart.add', $story) }}">@csrf<input type="hidden" name="next" value="cart"><button class="btn btn--lg" type="submit">{{ $inCart ? 'Ir para o pagamento' : 'Comprar agora' }}</button></form>
                        @if (! $inCart)
                            <form method="POST" action="{{ route('cart.add', $story) }}">@csrf<button class="btn btn--ghost btn--lg" type="submit">Adicionar ao carrinho</button></form>
                        @else
                            <a class="btn btn--ghost btn--lg" href="{{ route('cart.index') }}">Ver carrinho</a>
                        @endif
                        @if ($firstReadable)<a class="btn btn--ghost btn--lg" href="{{ route('reader.show', [$story, $firstReadable]) }}">Ler amostra grátis</a>@endif
                    </div>
                    <ul class="buybox__notes"><li>Acesso imediato depois da compra</li><li>Leia no celular, tablet ou computador</li><li>O livro fica na sua biblioteca para sempre</li></ul>
                @endif
            </div>

            <nav class="tabs" aria-label="Seções da página">
                <a href="#sinopse">Sinopse</a>
                @if ($chapters->isNotEmpty())<a href="#sumario">Sumário</a>@endif
                <a href="#avaliacoes">Avaliações ({{ $story->reviews_count }})</a>
                <a href="#autor">Sobre o autor</a>
            </nav>

            <section class="book-section" id="sinopse">
                <h2>Sinopse</h2>
                <div class="prose">
                    @php($text = trim((string) ($story->synopsis ?: $story->premise)))
                    @forelse (preg_split('/\R{2,}/u', $text, -1, PREG_SPLIT_NO_EMPTY) as $paragraph)<p>{{ $paragraph }}</p>@empty<p class="muted">O autor ainda não escreveu a sinopse.</p>@endforelse
                </div>
            </section>

            @if ($chapters->isNotEmpty())
                <section class="book-section" id="sumario">
                    <h2>Sumário</h2>
                    <ol class="toc">
                        @foreach ($chapters as $chapter)
                            @php($readable = $story->canBeReadBy($user, $chapter))
                            <li>
                                @if ($readable)
                                    <a href="{{ route('reader.show', [$story, $chapter]) }}"><span class="toc__n">{{ $loop->iteration }}</span><span class="toc__t">{{ $chapter->title }}</span>@if ($chapter->is_preview && ! $owned && ! $isAuthor && ! $story->isFree())<span class="toc__s toc__s--free">Amostra grátis</span>@else<span class="toc__s">{{ $chapter->wordCount() }} palavras</span>@endif</a>
                                @else
                                    <div class="is-locked"><span class="toc__n">{{ $loop->iteration }}</span><span class="toc__t">{{ $chapter->title }}</span><span class="toc__s">🔒 Obra completa</span></div>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif

            <section class="book-section" id="avaliacoes">
                <h2>Avaliações dos leitores</h2>
                @if ($story->reviews_count > 0)
                    <div class="review-summary">
                        <div class="review-summary__score"><strong>{{ number_format((float) $avg, 1, ',', '.') }}</strong><span class="stars" style="--rating: {{ round((float) $avg, 2) }}" aria-hidden="true">★★★★★</span><p class="small muted" style="margin-top:.3rem">{{ $story->reviews_count }} {{ $story->reviews_count === 1 ? 'avaliação' : 'avaliações' }}</p></div>
                        <div class="bars" aria-label="Distribuição das notas">
                            @foreach ([5, 4, 3, 2, 1] as $star)
                                @php($total = (int) ($distribution[$star] ?? 0))
                                <div><span>{{ $star }}★</span><i><b style="width: {{ round($total / max($story->reviews_count, 1) * 100) }}%"></b></i><span>{{ $total }}</span></div>
                            @endforeach
                        </div>
                    </div>
                @else
                    <p class="muted">Ninguém avaliou esta obra ainda. Seja a primeira pessoa a contar o que achou.</p>
                @endif

                @auth
                    @unless ($isAuthor)
                        <form method="POST" action="{{ route('reviews.store', $story) }}" class="panel panel--flat" style="margin-top:1.4rem">
                            @csrf
                            <h3 style="margin-bottom:.8rem">{{ $myReview ? 'Atualizar sua avaliação' : 'Deixe sua avaliação' }}</h3>
                            <fieldset style="border:0;padding:0;margin:0 0 1rem">
                                <legend class="sr-only">Sua nota</legend>
                                <div class="star-picker">
                                    @foreach ([5, 4, 3, 2, 1] as $star)
                                        <input type="radio" name="rating" id="nota-{{ $star }}" value="{{ $star }}" @checked((int) old('rating', $myReview?->rating) === $star) required>
                                        <label for="nota-{{ $star }}" title="{{ $star }} {{ $star === 1 ? 'estrela' : 'estrelas' }}"><span aria-hidden="true">★</span><span class="sr-only">{{ $star }} {{ $star === 1 ? 'estrela' : 'estrelas' }}</span></label>
                                    @endforeach
                                </div>
                                @error('rating')<p class="error">{{ $message }}</p>@enderror
                            </fieldset>
                            <label class="field"><span>Comentário <small>(opcional)</small></span><textarea class="textarea" name="body" rows="3" maxlength="2000" placeholder="O que você achou? Sem spoilers, por favor.">{{ old('body', $myReview?->body) }}</textarea></label>
                            @error('body')<p class="error">{{ $message }}</p>@enderror
                            <div class="row" style="margin-top:1rem"><button class="btn" type="submit">{{ $myReview ? 'Salvar avaliação' : 'Publicar avaliação' }}</button></div>
                        </form>
                    @endunless
                @else
                    <p style="margin-top:1.2rem"><a href="{{ route('login') }}">Entre</a> para avaliar esta obra.</p>
                @endauth

                @foreach ($reviews as $review)
                    <div class="review">
                        <header>
                            <strong>{{ $review->user->name }}</strong>
                            <span class="stars" style="--rating: {{ $review->rating }}" aria-hidden="true">★★★★★</span>
                            <span class="sr-only">{{ $review->rating }} de 5 estrelas</span>
                            @if (in_array($review->user_id, $verifiedIds, true))<span class="verified">✓ Leitor verificado</span>@endif
                            <span class="small muted">{{ $review->created_at->diffForHumans() }}</span>
                        </header>
                        @if ($review->body)<p>{{ $review->body }}</p>@endif
                        @if ($user && $review->user_id === $user->id)
                            <form method="POST" action="{{ route('reviews.destroy', $review) }}" data-confirm="Remover a sua avaliação?">@csrf @method('DELETE')<button class="link-btn link-btn--danger small" type="submit">Remover minha avaliação</button></form>
                        @endif
                    </div>
                @endforeach
            </section>

            <section class="book-section" id="autor">
                <h2>Sobre o autor</h2>
                <div class="author-card" style="max-width:none">
                    <span class="avatar-lg" aria-hidden="true">{{ $story->user->initials() }}</span>
                    <div>
                        <strong>{{ $story->user->name }}</strong>
                        <p class="muted" style="margin-top:.3rem">{{ $story->user->bio ?: 'Este autor ainda não escreveu uma apresentação.' }}</p>
                        <a class="small" href="{{ route('authors.show', $story->user_id) }}" style="display:inline-block;margin-top:.5rem;font-weight:600">Ver todas as obras do autor</a>
                    </div>
                </div>
            </section>
        </div>
    </article>

    <x-shelf title="Você também pode gostar" subtitle="Do mesmo autor ou do mesmo gênero." :stories="$related" />
</div>
@endsection
