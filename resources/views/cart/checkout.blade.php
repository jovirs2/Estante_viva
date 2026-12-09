@extends('layouts.app')
@section('title', 'Pagamento — Estante Viva')
@section('content')
<div class="container page">
    <div class="page-head"><div><h1 style="font-size:clamp(2rem,4vw,2.9rem)">Pagamento</h1><p>Escolha como pagar. Depois da confirmação, as obras entram direto na sua biblioteca.</p></div></div>
    <form method="POST" action="{{ route('checkout.store') }}" class="cart-layout">
        @csrf
        <div class="stack" style="gap:1.4rem">
            <div class="panel">
                <h2 class="panel__title">Forma de pagamento</h2>
                <div class="pay-options" role="radiogroup">
                    @foreach ($methods as $key => $label)
                        <label class="pay-option"><input type="radio" name="payment_method" value="{{ $key }}" @checked(old('payment_method', 'pix') === $key) required><span>{{ $label }}</span></label>
                    @endforeach
                </div>
                @error('payment_method')<p class="error">{{ $message }}</p>@enderror
                <p class="demo-note" style="margin-top:1rem"><strong>Modo demonstração.</strong> Nenhuma cobrança real é feita: a compra é registrada para você testar o fluxo completo.</p>
            </div>
            <div class="panel">
                <h2 class="panel__title">Itens do pedido</h2>
                <ul class="line-items">
                    @foreach ($stories as $story)
                        <li class="line-item" style="grid-template-columns:64px 1fr auto"><x-cover :story="$story" :small="true" /><div><h3>{{ $story->title }}</h3><p class="small muted">de {{ $story->authorName() }}</p></div><strong class="price">{{ $story->priceLabel() }}</strong></li>
                    @endforeach
                </ul>
            </div>
        </div>
        <aside class="panel summary">
            <div class="summary__row"><span>Total</span><span class="summary__total">{{ $totalLabel }}</span></div>
            <button class="btn btn--lg btn--block" type="submit">Confirmar compra</button>
            <a class="small" href="{{ route('cart.index') }}" style="text-align:center">Voltar ao carrinho</a>
        </aside>
    </form>
</div>
@endsection
