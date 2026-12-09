@extends('layouts.app')
@section('title', 'Criar conta — Estante Viva')
@section('content')
<div class="auth">
    <section class="auth__art">
        <div><h1>Uma conta para ler e para escrever.</h1><p>Leitores montam a biblioteca. Autores publicam e vendem. É a mesma conta, e é grátis.</p>
        <ul><li>Amostra gratuita em todas as obras</li><li>Editor de capítulos e capas prontas</li><li>Você define o preço e o momento de publicar</li></ul></div>
    </section>
    <section class="auth__form">
        <form method="POST" action="{{ route('register') }}">
            @csrf
            <h2>Criar conta</h2>
            @if ($errors->any())<div class="errors">@foreach ($errors->all() as $error)<span>{{ $error }}</span>@endforeach</div>@endif
            <label class="field"><span>Como devemos te chamar?</span><input class="input" name="name" value="{{ old('name') }}" required maxlength="100" autocomplete="name" autofocus></label>
            <label class="field"><span>E-mail</span><input class="input" type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label>
            <label class="field"><span>Senha <small>mínimo de 8 caracteres</small></span><input class="input" type="password" name="password" required autocomplete="new-password"></label>
            <label class="field"><span>Confirme a senha</span><input class="input" type="password" name="password_confirmation" required autocomplete="new-password"></label>
            <button class="btn btn--lg btn--block" type="submit">Criar minha conta</button>
            <p class="small muted">Já tem conta? <a href="{{ route('login') }}">Entrar</a>.</p>
        </form>
    </section>
</div>
@endsection
