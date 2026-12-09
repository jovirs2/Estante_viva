@extends('layouts.app')
@section('title', 'Entrar — Estante Viva')
@section('content')
<div class="auth">
    <section class="auth__art">
        <div><h1>Que bom ter você de volta.</h1><p>Sua biblioteca, a lista de desejos e o estúdio de autor estão esperando.</p>
        <ul><li>Retome a leitura do ponto onde parou</li><li>Veja como seus livros estão indo</li><li>Compre e guarde obras para sempre</li></ul></div>
    </section>
    <section class="auth__form">
        <form method="POST" action="{{ route('login') }}">
            @csrf
            <h2>Entrar</h2>
            @if ($errors->any())<div class="errors">@foreach ($errors->all() as $error)<span>{{ $error }}</span>@endforeach</div>@endif
            <label class="field"><span>E-mail</span><input class="input" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"></label>
            <label class="field"><span>Senha</span><input class="input" type="password" name="password" required autocomplete="current-password"></label>
            <label class="check small"><input type="checkbox" name="remember" value="1"><span>Manter conectado neste aparelho</span></label>
            <button class="btn btn--lg btn--block" type="submit">Entrar</button>
            <p class="small muted">Ainda não tem conta? <a href="{{ route('register') }}">Crie uma gratuitamente</a>.</p>
        </form>
    </section>
</div>
@endsection
