@extends('layouts.app')
@section('title', 'Conta — Estante Viva')
@section('content')
<div class="container page" style="max-width:760px">
    <div class="page-head"><div><h1 style="font-size:clamp(2rem,4vw,2.9rem)">Minha conta</h1><p>Seu nome e a apresentação aparecem na página pública de autor.</p></div></div>
    <nav class="subnav" aria-label="Áreas da conta">
        <a href="{{ route('library.index') }}">Biblioteca</a>
        <a href="{{ route('historias.index') }}">Estúdio do autor</a>
        <a href="{{ route('profile.edit') }}" aria-current="page">Conta</a>
    </nav>
    <form method="POST" action="{{ route('profile.update') }}" class="panel stack" style="gap:1.2rem">
        @csrf @method('PUT')
        @if ($errors->any())<div class="errors">@foreach ($errors->all() as $error)<span>{{ $error }}</span>@endforeach</div>@endif
        <label class="field"><span>Nome</span><input class="input" name="name" required maxlength="100" value="{{ old('name', $user->name) }}"></label>
        <label class="field"><span>E-mail</span><input class="input" value="{{ $user->email }}" disabled></label>
        <label class="field"><span>Apresentação do autor <small>(<span data-count-for="bio">0</span>/600)</small></span><textarea class="textarea" id="bio" name="bio" rows="4" maxlength="600" placeholder="Conte em poucas linhas quem você é e o que escreve.">{{ old('bio', $user->bio) }}</textarea></label>
        <hr class="divider" style="margin:.4rem 0">
        <h2 style="font-size:1.3rem">Trocar senha</h2>
        <p class="hint" style="margin-top:-.6rem">Deixe em branco para manter a senha atual.</p>
        <div class="form-grid">
            <label class="field full"><span>Senha atual</span><input class="input" type="password" name="current_password" autocomplete="current-password"></label>
            <label class="field"><span>Nova senha</span><input class="input" type="password" name="password" autocomplete="new-password"></label>
            <label class="field"><span>Confirme a nova senha</span><input class="input" type="password" name="password_confirmation" autocomplete="new-password"></label>
        </div>
        <div class="row"><button class="btn" type="submit">Salvar alterações</button></div>
    </form>
</div>
@endsection
