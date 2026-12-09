@extends('layouts.app')
@section('title', $author->name.' — autor na Estante Viva')
@section('description', \Illuminate\Support\Str::limit($author->bio ?: 'Obras de '.$author->name.' na Estante Viva.', 155))

@section('content')
<div class="container page">
    <header class="page-head" style="align-items:center">
        <div class="row" style="gap:1.4rem;flex-wrap:nowrap;align-items:flex-start">
            <span class="avatar-lg" style="width:5rem;height:5rem;font-size:1.9rem" aria-hidden="true">{{ $author->initials() }}</span>
            <div>
                <h1 style="font-size:clamp(2rem,4vw,2.9rem)">{{ $author->name }}</h1>
                <p>{{ $author->bio ?: 'Autor da Estante Viva.' }}</p>
                @if ($genres->isNotEmpty())
                    <div class="chips" style="margin-top:.9rem">@foreach ($genres as $genreName)<a class="chip chip--tag" href="{{ route('marketplace.index', ['genre' => $genreName]) }}">{{ $genreName }}</a>@endforeach</div>
                @endif
            </div>
        </div>
        @if (auth()->id() === $author->id)
            <div class="row"><a class="btn btn--ghost btn--sm" href="{{ route('profile.edit') }}">Editar perfil</a><a class="btn btn--sm" href="{{ route('historias.index') }}">Abrir estúdio</a></div>
        @endif
    </header>

    <div class="stat-row">
        <div class="stat"><strong>{{ $stories->count() }}</strong><span>{{ $stories->count() === 1 ? 'obra publicada' : 'obras publicadas' }}</span></div>
        <div class="stat"><strong>{{ $readers }}</strong><span>{{ $readers === 1 ? 'leitor' : 'leitores' }} nas obras</span></div>
        <div class="stat"><strong>{{ $reviewsCount }}</strong><span>{{ $reviewsCount === 1 ? 'avaliação recebida' : 'avaliações recebidas' }}</span></div>
    </div>

    @if ($stories->isEmpty())
        <div class="empty"><span class="glyph" aria-hidden="true">❦</span><h2>Nenhuma obra publicada ainda.</h2><p>Quando você publicar uma obra pelo estúdio, ela aparece aqui para os leitores.</p><a class="btn" href="{{ route('historias.create') }}">Começar uma obra</a></div>
    @else
        <div class="grid-books">@foreach ($stories as $story)<x-book-card :story="$story" />@endforeach</div>
    @endif
</div>
@endsection
