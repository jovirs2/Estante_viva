@extends('layouts.app')
@section('title', 'Ateliê de ideias — Estante Viva')
@section('content')
<div class="container page atelier">
    <div class="page-head atelier-head">
        <div><span class="studio-kicker">ATELIÊ DE HISTÓRIAS</span><h1>Toda história começa em algum lugar.</h1><p>Traga uma ideia, mesmo incompleta. O ateliê combina personagem, lugar, anomalia e tabu para abrir caminhos que você desenvolve no seu ritmo.</p></div>
        <div class="row"><a class="btn btn--ghost btn--sm" href="{{ route('elementos.index', 'protagonista') }}">Gerenciar fragmentos</a><a class="btn btn--ghost btn--sm" href="{{ route('historias.index') }}">Estúdio do autor</a></div>
    </div>

    <form method="POST" action="{{ route('gerar') }}" class="stack" style="gap:1.4rem" id="idea-generator">
        @csrf
        <section class="panel step">
            <span class="step__n" aria-hidden="true">1</span>
            <div class="stack" style="gap:.8rem">
                <h2 style="font-size:1.5rem">O que está rondando sua cabeça?</h2>
                <label class="sr-only" for="seed">Sua ideia inicial</label>
                <textarea id="seed" name="seed" rows="3" maxlength="1500" class="textarea" placeholder="Uma lembrança, uma imagem, uma pergunta ou só uma sensação…">{{ old('seed', $seed ?? '') }}</textarea>
                <div class="row row--between small muted"><span>Não precisa estar pronta. Uma frase já serve.</span><span><span data-seed-count>{{ mb_strlen($seed ?? '') }}</span>/1500</span></div>
                @error('seed')<p class="error">{{ $message }}</p>@enderror
            </div>
        </section>

        <section class="panel step">
            <span class="step__n" aria-hidden="true">2</span>
            <div class="stack" style="gap:.8rem">
                <h2 style="font-size:1.5rem">Escolha o terreno da história</h2>
                <div class="form-grid" style="grid-template-columns:repeat(3,minmax(0,1fr))">
                    <label class="field"><span>Gênero</span><select class="select" name="genre">@foreach ($genres as $option)<option value="{{ $option }}" @selected(($genre ?? 'Fantasia') === $option)>{{ $option }}</option>@endforeach</select></label>
                    <label class="field"><span>Clima</span><select class="select" name="tone">@foreach ($tones as $option)<option value="{{ $option }}" @selected(($tone ?? 'Melancólico') === $option)>{{ $option }}</option>@endforeach</select></label>
                    <label class="field"><span>Voz narrativa</span><select class="select" name="voice">@foreach ($voices as $option)<option value="{{ $option }}" @selected(($voice ?? 'Terceira pessoa') === $option)>{{ $option }}</option>@endforeach</select></label>
                </div>
            </div>
        </section>

        @if ($cards)
            <section class="panel step" aria-live="polite">
                <span class="step__n" aria-hidden="true">3</span>
                <div class="stack" style="gap:.8rem">
                    <div><h2 style="font-size:1.5rem">Quatro peças para brincar</h2><p class="muted small">Marque o que deseja manter ao sortear de novo.</p></div>
                    <div class="fragments">@foreach (\App\Support\Categorias::MAP as $key => $config)<x-card :titulo="$config['label']" :chave="$key" :item="$cards[$key]" :travado="isset($locks[$key])" />@endforeach</div>
                </div>
            </section>
        @endif

        <div class="row row--between"><p class="muted small">Cada combinação abre um caminho diferente. Você continua no controle.</p><button class="btn btn--lg" type="submit">{{ $cards ? 'Sortear novos caminhos' : 'Abrir o ateliê' }}</button></div>
    </form>

    @if ($cards)
        <section class="stack" style="margin-top:2.6rem;gap:1.6rem" aria-live="polite">
            <div><h2>Uma premissa para você transformar</h2><p class="muted">Use como está, combine com sua ideia ou sorteie outros elementos.</p></div>
            <blockquote class="premise">{{ $premissa }}</blockquote>

            <div>
                <h3 style="margin-bottom:.4rem">Que história você quer contar?</h3>
                <p class="muted small" style="margin-bottom:.9rem">Escolha um caminho para preencher a sinopse.</p>
                <div class="directions">@foreach ($directions as $direction)<button type="button" class="direction {{ $loop->first ? 'is-selected' : '' }}" data-direction data-synopsis="{{ $direction['synopsis'] }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"><strong>{{ $direction['label'] }}</strong><span>{{ $direction['synopsis'] }}</span></button>@endforeach</div>
            </div>

            <form method="POST" action="{{ route('historias.store') }}" class="panel stack" style="gap:1.1rem">
                @csrf
                <input type="hidden" name="premise" value="{{ $premissa }}">
                <input type="hidden" name="genre" value="{{ in_array($genre, \App\Support\Catalog::genreNames(), true) ? $genre : '' }}">
                <input type="hidden" name="strangeness_level" value="3">
                <input type="hidden" name="protagonist_id" value="{{ $cards['protagonista']->id }}">
                <input type="hidden" name="setting_id" value="{{ $cards['cenario']->id }}">
                <input type="hidden" name="cosmic_anomaly_id" value="{{ $cards['anomalia']->id }}">
                <input type="hidden" name="taboo_id" value="{{ $cards['tabu']->id }}">
                <div><h2 style="font-size:1.5rem">Dê forma ao começo</h2><p class="muted small">Vira um rascunho privado no seu estúdio. Ninguém vê até você publicar.</p></div>
                <div><span class="field__label small">Pontos de partida para o título</span><div class="chips" style="margin-top:.5rem">@foreach ($titleSuggestions as $title)<button type="button" class="chip" data-title="{{ $title }}">{{ $title }} +</button>@endforeach</div></div>
                <label class="field"><span>Título da história</span><input class="input" id="story-title" name="title" required maxlength="255" value="{{ old('title') }}" placeholder="Dê um nome provisório à história">@error('title')<span class="error">{{ $message }}</span>@enderror</label>
                <label class="field"><span>Sinopse <small>você pode editar à vontade</small></span><textarea class="textarea" id="workshop-synopsis" name="synopsis" rows="4" maxlength="1200">{{ old('synopsis', $synopsis) }}</textarea></label>
                <div class="row row--between"><label for="draft-content" class="field__label">Cena de abertura</label><button type="button" class="link-btn small" data-insert-opening data-opening="{{ $opening }}">Usar uma abertura sugerida</button></div>
                <textarea class="textarea" id="draft-content" name="draft" rows="9" maxlength="50000" placeholder="Escreva a primeira cena ou use a sugestão para destravar a página…" style="font-family:var(--font-leitura)">{{ old('draft') }}</textarea>
                <div class="row row--between small muted"><span>Vira o capítulo 1 da sua obra.</span><span><span data-draft-words>0</span> palavras</span></div>
                <div class="row"><button class="btn btn--lg" type="submit">Criar rascunho privado</button></div>
            </form>
        </section>
    @endif
</div>
@endsection
