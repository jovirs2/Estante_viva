@extends('layouts.app')
@section('title', 'O Bibliotecário — Estante Viva')
@section('description', 'Conte o que você tem vontade de ler e o Bibliotecário indica obras da vitrine.')

@section('content')
<div class="container page">
    <section class="librarian-hero">
        <div class="librarian-hero__mark" aria-hidden="true">❦</div>
        <div>
            <h1>O Bibliotecário</h1>
            <p class="lead">Não sabe o que ler? Descreva o clima, o assunto ou a última história que você amou, e ele procura na vitrine o que combina.</p>
        </div>
    </section>

    @if ($errors->any())<div class="errors" style="margin-bottom:1rem">@foreach ($errors->all() as $error)<span>{{ $error }}</span>@endforeach</div>@endif

    @auth
        <form method="POST" action="{{ route('librarian.recommend') }}" class="panel stack" style="gap:1rem">
            @csrf
            <label class="field"><span>O que você está com vontade de ler?</span>
                <textarea class="textarea" id="wish" name="wish" rows="3" maxlength="500" required placeholder="Ex.: algo curto e misterioso, com atmosfera de mar e solidão">{{ old('wish', $wish) }}</textarea>
            </label>
            <div class="chips" aria-label="Exemplos de pedido">
                <button type="button" class="chip" data-fill="#wish" data-text="Uma história de mistério para ler numa noite só">Mistério para uma noite</button>
                <button type="button" class="chip" data-fill="#wish" data-text="Um romance leve e acolhedor, com comida e recomeços">Romance acolhedor</button>
                <button type="button" class="chip" data-fill="#wish" data-text="Ficção científica com ideias estranhas e finais abertos">Ficção estranha</button>
                <button type="button" class="chip" data-fill="#wish" data-text="Algo gratuito e curto para começar a ler hoje">Leitura gratuita e curta</button>
            </div>
            <div class="row row--between">
                <p class="hint">O Bibliotecário só vê as obras da vitrine. Sua biblioteca pessoal não é enviada a ninguém.</p>
                <button class="btn btn--lg" type="submit" @disabled(! $aiEnabled)>Pedir uma indicação</button>
            </div>
            @unless ($aiEnabled)<p class="demo-note">O Bibliotecário está desligado. Para ativá-lo, crie uma chave no <a href="https://console.groq.com/keys" target="_blank" rel="noreferrer">console da Groq</a> e configure <code>GROQ_API_KEY</code> no arquivo <code>.env</code>.</p>@endunless
        </form>
    @else
        <div class="panel" style="text-align:center">
            <p style="margin-bottom:1rem">Entre na sua conta para pedir uma indicação ao Bibliotecário.</p>
            <a class="btn" href="{{ route('login') }}">Entrar</a> <a class="btn btn--ghost" href="{{ route('register') }}">Criar conta</a>
        </div>
    @endauth

    @if ($message)
        <section class="section" aria-live="polite" style="margin-top:2.4rem">
            <blockquote class="premise" style="font-size:clamp(1.15rem,2.2vw,1.5rem)">{{ $message }}</blockquote>
        </section>
    @endif

    @if ($picks !== null && $picks->isNotEmpty())
        <section class="section" style="margin-top:1.6rem" aria-label="Indicações do Bibliotecário">
            <div class="picks">
                @foreach ($picks as $pick)
                    <div class="pick">
                        <x-book-card :story="$pick['story']" />
                        @if ($pick['reason'] !== '')<p class="pick__reason">“{{ $pick['reason'] }}”</p>@endif
                    </div>
                @endforeach
            </div>
        </section>
    @elseif ($picks !== null)
        <p class="muted" style="margin-top:1.4rem">Nenhuma obra da vitrine combinou de verdade. Tente descrever de outro jeito ou <a href="{{ route('marketplace.index') }}">explore a vitrine</a>.</p>
    @endif
</div>
@endsection
