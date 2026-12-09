@extends('layouts.app')
@section('title', 'Escrevendo: '.$chapter->title.' — Estante Viva')
@section('content')
<div class="container page chapter-workspace">
    <div class="chapter-toolbar">
        <a class="btn btn--ghost btn--sm back-link" href="{{ route('historias.edit', $story) }}#capitulos">‹ {{ $story->title }}</a>
        <span class="chapter-toolbar__count"><span>ESTÚDIO DE ESCRITA</span>Capítulo {{ $chapter->position }} de {{ $chapters->count() }}</span>
    </div>
    @if ($errors->any())<div class="errors" style="margin-bottom:1rem">@foreach ($errors->all() as $error)<span>{{ $error }}</span>@endforeach</div>@endif
    <div class="writer-layout">
    <form method="POST" action="{{ route('capitulos.update', [$story, $chapter]) }}" class="writer" data-writer>
        @csrf @method('PUT')
        <div class="writer__masthead"><span>RASCUNHO PRIVADO</span><span>{{ $story->genre ?: 'Sua história' }}</span></div>
        <label class="sr-only" for="titulo-cap">Título do capítulo</label>
        <input class="writer__title" id="titulo-cap" name="title" required maxlength="160" value="{{ old('title', $chapter->title) }}" placeholder="Título do capítulo">
        <label class="sr-only" for="texto-cap">Texto do capítulo</label>
        <textarea class="writer__body" id="texto-cap" name="body" data-writer-body placeholder="Comece a escrever. Separe os parágrafos com uma linha em branco.">{{ old('body', $chapter->body) }}</textarea>
        <div class="writer__bar">
            <span class="small"><strong data-word-count>0</strong> palavras · <span data-read-time>1</span> min de leitura</span>
            <label class="check small"><input type="checkbox" name="is_preview" value="1" @checked(old('is_preview', $chapter->is_preview))><span>Amostra grátis</span></label>
            <span class="right row">
                @if ($previous)<a class="btn btn--ghost btn--sm" href="{{ route('capitulos.edit', [$story, $previous]) }}">‹ Anterior</a>@endif
                <button class="btn btn--ghost btn--sm" type="submit">Salvar</button>
                <button class="btn btn--sm" type="submit" name="after" value="next">{{ $next ? 'Salvar e próximo' : 'Salvar e concluir' }}</button>
            </span>
        </div>
    </form>
    <aside class="assistant" data-assistant data-url="{{ route('assistant.ask') }}" data-story="{{ $story->id }}" data-source="#texto-cap" aria-label="O Bibliotecário, assistente de escrita">
        <div class="assistant__heading"><span class="studio-kicker">OFICINA DE TEXTO</span><h2>O Bibliotecário</h2></div>
        <p class="small muted">Selecione palavras ou um trecho do capítulo para criar um parágrafo, desenvolver uma descrição ou melhorar o texto. Nada é inserido sem sua escolha.</p>
        @if (! $aiEnabled)
            <p class="demo-note">O Bibliotecário está desligado. Para ativá-lo, crie uma chave no <a href="https://console.groq.com/keys" target="_blank" rel="noreferrer">console da Groq</a> e configure <code>GROQ_API_KEY</code> no arquivo <code>.env</code>.</p>
        @else
            <div class="assistant__actions">
                <button type="button" class="btn btn--ghost btn--sm" data-ai="continuar">Continuar o texto</button>
                <button type="button" class="btn btn--ghost btn--sm" data-ai="paragrafo">Criar parágrafo com seleção</button>
                <button type="button" class="btn btn--ghost btn--sm" data-ai="descricao">Criar descrição com seleção</button>
                <button type="button" class="btn btn--ghost btn--sm" data-ai="melhorar">Melhorar seleção</button>
                <button type="button" class="btn btn--ghost btn--sm" data-ai="ideias">Ideias para a próxima cena</button>
                <button type="button" class="btn btn--ghost btn--sm" data-ai="revisar">Revisar o capítulo</button>
            </div>
            <label class="field" for="ai-instruction"><span>Escreva o que você quer que o Bibliotecário faça <small>(opcional)</small></span></label>
            <textarea class="textarea assistant__instruction" id="ai-instruction" name="instruction" rows="3" maxlength="600" data-ai-instruction placeholder="Ex.: crie um parágrafo sobre a chuva, com clima melancólico e em terceira pessoa"></textarea>
            <button type="button" class="btn btn--sm" data-ai="livre">Perguntar ao Bibliotecário</button>
            <div class="assistant__out" data-ai-out hidden>
                <p class="small muted" data-ai-status></p>
                <div class="assistant__text" data-ai-text></div>
                <div class="row">
                    <button type="button" class="btn btn--sm" data-ai-insert hidden>Inserir no texto</button>
                    <button type="button" class="btn btn--sm" data-ai-replace hidden>Substituir seleção</button>
                    <button type="button" class="btn btn--ghost btn--sm" data-ai-copy>Copiar</button>
                </div>
            </div>
            <p class="hint">Os trechos que você enviar ao assistente serão processados pela API da Groq. Evite enviar textos privados ou sensíveis.</p>
        @endif
    </aside>
    </div>
    <form method="POST" action="{{ route('capitulos.destroy', [$story, $chapter]) }}" data-confirm="Apagar este capítulo?" style="margin-top:1.4rem">@csrf @method('DELETE')<button class="link-btn link-btn--danger small" type="submit">Apagar este capítulo</button></form>
</div>
@endsection
