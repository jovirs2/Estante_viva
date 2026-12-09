@extends('layouts.app')
@section('title', 'Carrinho — Estante Viva')
@section('content')
<div class="container page">
    <div class="page-head"><div><h1 style="font-size:clamp(2rem,4vw,2.9rem)">Seu carrinho</h1><p>Revise as obras antes de finalizar. Você só paga pelo que escolher.</p></div></div>

    @if ($stories->isEmpty())
        <div class="empty">
            <span class="glyph" aria-hidden="true">❦</span>
            <h2>Seu carrinho está vazio.</h2>
            <p>Explore a vitrine, leia as amostras gratuitas e adicione aqui o que quiser levar.</p>
            <a class="btn" href="{{ route('marketplace.index') }}">Explorar a vitrine</a>
        </div>
    @else
        <div class="cart-layout">
            <ul class="line-items">
                @foreach ($stories as $story)
                    <li class="line-item">
                        <a href="{{ route('marketplace.show', $story) }}" tabindex="-1" aria-hidden="true"><x-cover :story="$story" :small="true" /></a>
                        <div>
                            <h3><a href="{{ route('marketplace.show', $story) }}">{{ $story->title }}</a></h3>
                            <p class="small muted">de {{ $story->authorName() }}@if ($story->genre) · {{ $story->genre }}@endif</p>
                            <form method="POST" action="{{ route('cart.remove', $story) }}" style="margin-top:.5rem">@csrf @method('DELETE')<button class="link-btn link-btn--danger small" type="submit">Remover</button></form>
                        </div>
                        <strong class="price">{{ $story->priceLabel() }}</strong>
                    </li>
                @endforeach
            </ul>
            <aside class="panel summary">
                <h2 class="panel__title" style="margin:0">Resumo</h2>
                <div class="summary__row"><span>{{ $stories->count() }} {{ $stories->count() === 1 ? 'obra' : 'obras' }}</span><span>{{ $totalLabel }}</span></div>
                <hr class="divider" style="margin:0">
                <div class="summary__row"><span>Total</span><span class="summary__total">{{ $totalLabel }}</span></div>
                @auth
                    <a class="btn btn--lg btn--block" href="{{ route('checkout.show') }}">Ir para o pagamento</a>
                @else
                    <a class="btn btn--lg btn--block" href="{{ route('checkout.show') }}">Entrar e finalizar</a>
                    <p class="small muted">Você será levado ao login e volta direto para o pagamento.</p>
                @endauth
                <a class="small" href="{{ route('marketplace.index') }}" style="text-align:center">Continuar explorando</a>
            </aside>
        </div>
    @endif
</div>
@endsection
