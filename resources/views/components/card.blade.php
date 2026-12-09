<label class="fragment">
    <input type="checkbox" name="locks[{{ $chave }}]" value="{{ $item->id }}" @checked($travado)>
    <article>
        <h3>{{ $titulo }}</h3>
        <p class="name">{{ ucfirst($item->name) }}</p>
        @if ($item->description)<p class="small muted" style="margin-top:.5rem">{{ $item->description }}</p>@endif
        <p class="keep"><span class="off">Marque para manter este ao sortear de novo</span><span class="on">Mantido ✓</span></p>
    </article>
</label>
