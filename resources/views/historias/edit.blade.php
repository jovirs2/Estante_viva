@extends('layouts.app')
@section('title', 'Editar '.$story->title.' — Estante Viva')
@section('content')
@php
    $selectedTone = old('cover_tone', $story->cover_tone ?: $story->tone());
    $offer = old('offer_type', $story->isFree() ? 'free' : 'story');
    $priceValue = old('price', $story->price_cents ? number_format($story->price_cents / 100, 2, ',', '') : '');
    $publishErrors = $errors->get('is_published');
@endphp
<div class="container page">
    <a class="btn btn--ghost btn--sm back-link" href="{{ route('historias.index') }}">‹ Voltar ao estúdio</a>
    <div class="page-head" style="margin-top:1rem">
        <div><h1 style="font-size:clamp(2rem,4vw,2.9rem)">{{ $story->title }}</h1><p><span class="status {{ $story->is_published ? 'status--on' : '' }}">{{ $story->is_published ? 'Na vitrine' : 'Rascunho privado' }}</span></p></div>
        <div class="row">@if ($story->chapters->isNotEmpty() && ! $story->isImported())<a class="btn btn--ghost" href="{{ route('historias.exportar', $story) }}">Baixar EPUB</a>@endif<a class="btn btn--ghost" href="{{ route('marketplace.show', $story) }}">{{ $story->is_published ? 'Ver na vitrine' : 'Ver prévia' }}</a></div>
    </div>

    <div class="editor-layout">
        <div class="stack" style="gap:1.6rem">
            @if ($errors->any() && $publishErrors === [])<div class="errors">@foreach ($errors->all() as $error)<span>{{ $error }}</span>@endforeach</div>@endif
            @if ($publishErrors !== [])<div class="errors"><strong>Ainda falta para publicar:</strong>@foreach ($publishErrors as $error)<span>• {{ $error }}</span>@endforeach</div>@endif

            <section class="panel" id="capitulos">
                <div class="row row--between" style="margin-bottom:1rem"><h2 class="panel__title" style="margin:0">Capítulos</h2><span class="small muted">{{ $story->chapters->count() }} {{ $story->chapters->count() === 1 ? 'capítulo' : 'capítulos' }}</span></div>
                @if ($story->chapters->isEmpty())
                    <p class="muted" style="margin-bottom:1rem">Nenhum capítulo ainda. Dê um título ao primeiro e comece a escrever.</p>
                @else
                    <ol class="chapter-list" style="margin-bottom:1.2rem">
                        @foreach ($story->chapters as $chapter)
                            <li class="chapter-item">
                                <span class="chapter-item__n">{{ $loop->iteration }}</span>
                                <div><strong>{{ $chapter->title }}</strong><span class="small muted">{{ $chapter->wordCount() }} palavras @if ($chapter->is_preview)· <span style="color:var(--garrafa)">amostra grátis</span>@endif</span></div>
                                <div class="chapter-item__actions">
                                    <form method="POST" action="{{ route('capitulos.mover', [$story, $chapter]) }}">@csrf<input type="hidden" name="direction" value="up"><button class="mini-btn" type="submit" aria-label="Mover para cima" @disabled($loop->first)>↑</button></form>
                                    <form method="POST" action="{{ route('capitulos.mover', [$story, $chapter]) }}">@csrf<input type="hidden" name="direction" value="down"><button class="mini-btn" type="submit" aria-label="Mover para baixo" @disabled($loop->last)>↓</button></form>
                                    <a class="btn btn--sm" href="{{ route('capitulos.edit', [$story, $chapter]) }}">Escrever</a>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
                <form method="POST" action="{{ route('capitulos.store', $story) }}" class="row" style="align-items:flex-end">
                    @csrf
                    <label class="field" style="flex:1;min-width:200px"><span>Novo capítulo</span><input class="input" name="title" required maxlength="160" placeholder="Ex.: Capítulo {{ $story->chapters->count() + 1 }}: O farol"></label>
                    <button class="btn" type="submit">Adicionar e escrever</button>
                </form>
            </section>

            <form method="POST" action="{{ route('historias.update', $story) }}" enctype="multipart/form-data" class="panel stack" style="gap:1.3rem">
                @csrf @method('PUT')
                <h2 class="panel__title" style="margin:0">Detalhes da obra</h2>
                <div class="form-grid">
                    <label class="field"><span>Título</span><input class="input" name="title" required maxlength="255" value="{{ old('title', $story->title) }}" data-bind="title"></label>
                    <label class="field"><span>Gênero</span>
                        <select class="select" name="genre" data-bind="genre"><option value="">Escolha um gênero</option>
                            @foreach ($genres as $name => $glyph)<option value="{{ $name }}" @selected(old('genre', $story->genre) === $name)>{{ $name }}</option>@endforeach
                            @if ($story->genre && ! isset($genres[$story->genre]))<option value="{{ $story->genre }}" selected>{{ $story->genre }}</option>@endif
                        </select>
                    </label>
                    <label class="field full"><span>Sinopse <small>(<span data-count-for="synopsis">0</span>/1200) · é o que convence o leitor a abrir a obra</small></span><textarea class="textarea" id="synopsis" name="synopsis" rows="5" maxlength="1200" placeholder="Apresente a história sem revelar o essencial.">{{ old('synopsis', $story->synopsis) }}</textarea></label>
                    @if ($aiEnabled)
                    <div class="assistant assistant--inline full" data-assistant data-url="{{ route('assistant.ask') }}" data-story="{{ $story->id }}" data-target="#synopsis">
                        <div class="row row--between"><strong>Pergunte ao Bibliotecário</strong><span class="small muted">usa os capítulos já escritos</span></div>
                        <div class="assistant__actions">
                            <button type="button" class="btn btn--ghost btn--sm" data-ai="sinopse">Sugerir sinopse</button>
                            <button type="button" class="btn btn--ghost btn--sm" data-ai="titulos">Sugerir títulos</button>
                            <button type="button" class="btn btn--ghost btn--sm" data-ai="ideias">Ideias para continuar</button>
                        </div>
                        <div class="assistant__out" data-ai-out hidden>
                            <p class="small muted" data-ai-status></p>
                            <div class="assistant__text" data-ai-text></div>
                            <div class="row">
                                <button type="button" class="btn btn--sm" data-ai-use hidden>Usar como sinopse</button>
                                <button type="button" class="btn btn--ghost btn--sm" data-ai-copy>Copiar</button>
                            </div>
                        </div>
                        <p class="hint">Os trechos que você enviar ao assistente serão processados pela API da Groq. Evite enviar textos privados ou sensíveis.</p>
                    </div>
                    @endif
                    <label class="field full"><span>Etiquetas <small>separadas por vírgula, até 6</small></span><input class="input" name="tags" maxlength="200" value="{{ old('tags', implode(', ', $story->tags ?? [])) }}" placeholder="mistério, faróis, família"></label>
                </div>

                <fieldset style="border:0;margin:0;padding:0">
                    <legend class="field__label" style="margin-bottom:.6rem">Capa</legend>
                    <div class="tone-picker" role="radiogroup" aria-label="Cor da capa gerada">
                        @foreach ($tones as $key => $label)
                            <label title="{{ $label }}"><input type="radio" name="cover_tone" value="{{ $key }}" @checked($selectedTone === $key)><span class="cover" data-tone="{{ $key }}" style="aspect-ratio:1;width:2rem;padding:0;container-type:normal;box-shadow:0 0 0 1px var(--linha-forte)"></span><span class="sr-only">{{ $label }}</span></label>
                        @endforeach
                    </div>
                    <div class="form-grid" style="margin-top:1rem">
                        <label class="field"><span>Ou envie a sua capa <small>JPG, PNG ou WebP, até 3 MB, proporção 2:3</small></span><input class="input" type="file" name="cover" accept="image/jpeg,image/png,image/webp" data-cover-file></label>
                        @if ($story->cover_path)<label class="check" style="align-self:end"><input type="checkbox" name="remove_cover" value="1"><span>Remover a capa enviada e usar a gerada</span></label>@endif
                    </div>
                </fieldset>

                <fieldset style="border:0;margin:0;padding:0">
                    <legend class="field__label" style="margin-bottom:.6rem">Como o leitor acessa</legend>
                    <div class="pay-options">
                        <label class="pay-option"><input type="radio" name="offer_type" value="free" @checked($offer === 'free')><span><strong>Leitura gratuita</strong><br><small class="muted">Qualquer pessoa lê a obra inteira.</small></span></label>
                        <label class="pay-option"><input type="radio" name="offer_type" value="story" @checked($offer === 'story')><span><strong>À venda</strong><br><small class="muted">O leitor lê a amostra e compra a obra completa.</small></span></label>
                    </div>
                    <div class="field" id="price-field" style="margin-top:1rem;max-width:240px">
                        <label for="preco"><span class="field__label">Preço em reais</span></label>
                        <div class="money"><span>R$</span><input class="input" id="preco" name="price" inputmode="decimal" value="{{ $priceValue }}" placeholder="19,90"></div>
                        <small>Mínimo de R$ 1,00. Use vírgula para os centavos.</small>
                    </div>
                </fieldset>

                <label class="field" style="max-width:360px"><span>Nível de estranheza: <strong id="nivel">{{ old('strangeness_level', $story->strangeness_level) }}</strong>/5</span><input type="range" name="strangeness_level" min="1" max="5" value="{{ old('strangeness_level', $story->strangeness_level) }}" oninput="document.getElementById('nivel').textContent=this.value" style="accent-color:var(--bordo)"><small>Um aviso para o leitor sobre o tom da história.</small></label>

                <label class="check panel panel--flat" style="background:var(--papel-3)">
                    <input type="hidden" name="is_published" value="0">
                    <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $story->is_published))>
                    <span><strong>Publicar na vitrine</strong><br><small class="muted">A obra fica visível para todos os leitores. Você pode retirá-la quando quiser desmarcando esta opção.</small></span>
                </label>
                <div class="row"><button class="btn btn--lg" type="submit">Salvar alterações</button></div>
            </form>

            <section class="panel panel--flat">
                <h2 class="panel__title">Zona de risco</h2>
                <p class="muted small" style="margin-bottom:1rem">Apagar remove a obra, os capítulos e as avaliações. Quem já comprou perde o acesso.</p>
                <form method="POST" action="{{ route('historias.destroy', $story) }}" data-confirm="Apagar esta obra e todos os capítulos? Não dá para desfazer.">@csrf @method('DELETE')<button class="btn btn--danger" type="submit">Apagar obra</button></form>
            </section>
        </div>

        <aside class="editor-side">
            <div class="panel">
                <h2 class="panel__title" style="font-size:1.1rem">Prévia da capa</h2>
                <div class="cover-preview"><div class="cover {{ $story->cover_path ? 'cover--img' : '' }}" data-cover-preview data-tone="{{ $selectedTone }}" data-glyphs='@json(collect($genres)->all())'>
                    @if ($story->cover_path)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($story->cover_path) }}" alt="">@endif
                    <span class="cover__glyph" aria-hidden="true">{{ \App\Support\Catalog::glyph($story->genre) }}</span>
                    <span class="cover__genre" data-preview-genre>{{ $story->genre ?: 'Sem gênero' }}</span>
                    <span class="cover__title">{{ $story->title }}</span>
                    <span><span class="cover__rule"></span><span class="cover__author">{{ auth()->user()->name }}</span></span>
                </div></div>
            </div>
            <div class="panel">
                <h2 class="panel__title" style="font-size:1.1rem">Pronta para publicar?</h2>
                @php
                    $ok = [
                        'Sinopse escrita' => filled($story->synopsis),
                        'Gênero escolhido' => filled($story->genre),
                        'Ao menos um capítulo com texto' => $story->chapters->contains(fn ($c) => filled(trim((string) $c->body))),
                        'Capítulo de amostra grátis' => $story->isFree() || $story->chapters->contains(fn ($c) => $c->is_preview),
                    ];
                @endphp
                <ul class="checklist">@foreach ($ok as $label => $done)<li class="{{ $done ? 'is-done' : '' }}">{{ $label }}</li>@endforeach</ul>
            </div>
            <div class="panel">
                <h2 class="panel__title" style="font-size:1.1rem">Desempenho</h2>
                <ul class="checklist" style="gap:.4rem"><li style="display:flex;justify-content:space-between"><span>Visitas</span><strong>{{ $story->views_count }}</strong></li><li style="display:flex;justify-content:space-between"><span>Leitores</span><strong>{{ $story->purchases_count }}</strong></li><li style="display:flex;justify-content:space-between"><span>Desejos</span><strong>{{ $story->favorited_by_count }}</strong></li><li style="display:flex;justify-content:space-between"><span>Nota</span><strong>{{ $story->reviews_count ? number_format((float) $story->reviews_avg_rating, 1, ',', '.') : '–' }}</strong></li></ul>
            </div>
        </aside>
    </div>
</div>
@endsection
