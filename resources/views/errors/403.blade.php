@extends('layouts.app')
@section('title', 'Acesso negado — Estante Viva')
@section('content')
<div class="container error-page">
    <p class="code">403</p>
    <h1 style="font-size:clamp(1.8rem,4vw,2.6rem)">Esta área pertence a outra conta.</h1>
    <p class="muted" style="margin:1rem auto 1.6rem;max-width:44ch">Só o autor de uma obra pode editá-la. Você pode voltar para a sua biblioteca ou para o seu estúdio.</p>
    <a class="btn" href="{{ route('library.index') }}">Ir para minha biblioteca</a>
</div>
@endsection
