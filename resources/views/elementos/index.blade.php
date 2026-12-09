@extends('layouts.app')
@section('title', $cfg['plural'].' — Ateliê')
@section('content')
<div class="container page">
    <a class="btn btn--ghost btn--sm back-link" href="{{ route('home') }}">‹ Voltar ao ateliê</a>
    <div class="page-head" style="margin-top:1rem"><div><h1 style="font-size:clamp(2rem,4vw,2.9rem)">{{ $cfg['plural'] }}</h1><p>Peças reutilizáveis para ajudar a semear novas histórias.</p></div></div>
    <form method="POST" action="{{ route('elementos.store', $categoria) }}" class="panel stack" style="margin-bottom:2rem;gap:1rem">
        @csrf
        <label class="field"><span>Novo fragmento</span><textarea class="textarea" name="name" rows="2" required placeholder="{{ $cfg['dica'] }}">{{ old('name') }}</textarea></label>
        @error('name')<p class="error">{{ $message }}</p>@enderror
        <label class="field"><span>Nota <small>(opcional)</small></span><input class="input" name="description" value="{{ old('description') }}"></label>
        <div class="row"><button class="btn" type="submit">Adicionar ao ateliê</button></div>
    </form>
    <ul class="item-list">
        @forelse ($itens as $item)
            <li>
                <div><p class="name">{{ ucfirst($item->name) }}</p>@if ($item->description)<p class="small muted" style="margin-top:.2rem">{{ $item->description }}</p>@endif</div>
                <form method="POST" action="{{ route('elementos.destroy', [$categoria, $item->id]) }}" data-confirm="Apagar este fragmento?">@csrf @method('DELETE')<button class="link-btn link-btn--danger small" type="submit">Apagar</button></form>
            </li>
        @empty
            <li class="empty" style="grid-column:1/-1;display:block">Nenhum fragmento por aqui ainda.</li>
        @endforelse
    </ul>
    {{ $itens->links() }}
</div>
@endsection
