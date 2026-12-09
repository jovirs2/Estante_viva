@extends('layouts.app')
@section('title', 'Página não encontrada — Estante Viva')
@section('content')
<div class="container error-page">
    <p class="code">404</p>
    <h1 style="font-size:clamp(1.8rem,4vw,2.6rem)">Esta página não está na estante.</h1>
    <p class="muted" style="margin:1rem auto 1.6rem;max-width:44ch">O livro pode ter sido retirado pelo autor ou o endereço mudou. Que tal procurar pelo título?</p>
    <a class="btn" href="{{ route('marketplace.index') }}">Voltar para a vitrine</a>
</div>
@endsection
