@props(['story'])
@php
    $user = auth()->user();
    $favorited = $user && in_array($story->id, $user->favoriteIds(), true);
    $mine = $user && $story->user_id === $user->id;
    $owned = $user && ! $mine && $story->isOwnedBy($user);
@endphp
<article class="book">
    @if ($story->isFree())<span class="ribbon ribbon--green">Grátis</span>@endif
    <div class="heart">
        @auth
            <form method="POST" action="{{ route('favorites.toggle', $story) }}">
                @csrf
                <button type="submit" class="{{ $favorited ? 'is-on' : '' }}" aria-label="{{ $favorited ? 'Remover de' : 'Adicionar à' }} lista de desejos: {{ $story->title }}" aria-pressed="{{ $favorited ? 'true' : 'false' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M12 20.5s-7.5-4.6-7.5-10.1A4.3 4.3 0 0 1 12 7.7a4.3 4.3 0 0 1 7.5 2.7c0 5.5-7.5 10.1-7.5 10.1Z"/></svg>
                </button>
            </form>
        @else
            <a href="{{ route('login') }}" aria-label="Entre para salvar “{{ $story->title }}” na lista de desejos">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M12 20.5s-7.5-4.6-7.5-10.1A4.3 4.3 0 0 1 12 7.7a4.3 4.3 0 0 1 7.5 2.7c0 5.5-7.5 10.1-7.5 10.1Z"/></svg>
            </a>
        @endauth
    </div>
    <a class="book__cover" href="{{ route('marketplace.show', $story) }}" tabindex="-1" aria-hidden="true"><x-cover :story="$story" /></a>
    <div class="book__body">
        <h3 class="book__title"><a href="{{ route('marketplace.show', $story) }}">{{ $story->title }}</a></h3>
        <p class="book__author">@if ($story->author_name){{ $story->author_name }}@else<a href="{{ route('authors.show', $story->user_id) }}">{{ $story->user->name }}</a>@endif</p>
        <div class="book__meta">
            <x-stars :value="$story->reviews_avg_rating ?? null" :count="$story->reviews_count ?? 0" />
            @if ($mine)
                <span class="price">Sua obra</span>
            @elseif ($owned)
                <span class="price price--free">Na biblioteca</span>
            @else
                <span class="price {{ $story->isFree() ? 'price--free' : '' }}">{{ $story->priceLabel() }}</span>
            @endif
        </div>
    </div>
</article>
