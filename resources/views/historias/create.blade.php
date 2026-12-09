@extends('layouts.app')
@section('title', 'Nova obra — Estante Viva')
@section('content')
<div class="container page creation-start">
    <a class="btn btn--ghost btn--sm back-link" href="{{ route('historias.index') }}">‹ Voltar ao estúdio</a>
    <header class="creation-hero">
        <div><span class="studio-kicker">UM NOVO COMEÇO</span><h1>Vamos dar forma à sua obra.</h1><p>Escolha um título e um gênero para abrir seu espaço de escrita. O rascunho fica privado; capa, sinopse e capítulos podem ser ajustados depois.</p></div>
        <span class="creation-hero__mark" aria-hidden="true">01</span>
    </header>
    <form method="POST" action="{{ route('historias.store') }}" class="panel stack creation-form">
        @csrf
        @if ($errors->any())<div class="errors">@foreach ($errors->all() as $error)<span>{{ $error }}</span>@endforeach</div>@endif
        <div class="creation-form__intro"><span class="studio-kicker">IDENTIDADE DA OBRA</span><p>Não precisa estar definitivo. Você poderá mudar tudo no estúdio.</p></div>
        <label class="field"><span>Título provisório</span><input class="input" name="title" required maxlength="255" value="{{ old('title') }}" autofocus placeholder="O nome provisório da sua obra"></label>
        <label class="field"><span>Gênero</span>
            <select class="select" name="genre"><option value="">Escolher depois</option>@foreach ($genres as $name => $glyph)<option value="{{ $name }}" @selected(old('genre') === $name)>{{ $glyph }} {{ $name }}</option>@endforeach</select>
        </label>
        <label class="field"><span>Sinopse <small>(opcional agora)</small></span><textarea class="textarea" name="synopsis" rows="4" maxlength="1200" placeholder="Apresente a história sem entregar o final.">{{ old('synopsis') }}</textarea></label>
        <div class="creation-form__footer"><span class="small muted">Sua obra começa como um rascunho privado.</span><div class="row"><a class="btn btn--ghost" href="{{ route('historias.index') }}">Cancelar</a><button class="btn btn--lg" type="submit">Criar meu espaço de escrita <span aria-hidden="true">→</span></button></div></div>
    </form>
</div>
@endsection
