@props(['value' => null, 'count' => 0])
@if ($count > 0 && $value)
    <span class="rating-line" title="Nota média {{ number_format((float) $value, 1, ',', '.') }} de 5">
        <span class="stars" style="--rating: {{ round((float) $value, 2) }}" aria-hidden="true">★★★★★</span>
        <strong>{{ number_format((float) $value, 1, ',', '.') }}</strong>
        <span>({{ $count }})</span>
        <span class="sr-only">Nota média {{ number_format((float) $value, 1, ',', '.') }} de 5, com {{ $count }} {{ $count === 1 ? 'avaliação' : 'avaliações' }}</span>
    </span>
@else
    <span class="rating-line">Ainda sem avaliações</span>
@endif
