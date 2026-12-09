@extends('layouts.app')
@section('title', 'Privacidade — Estante Viva')
@section('content')
<div class="container page" style="max-width:780px">
    <div class="page-head"><div><h1 style="font-size:clamp(2rem,4vw,2.9rem)">Privacidade</h1><p>Que dados usamos, para quê e quais são os seus direitos.</p></div></div>
    <div class="prose" style="max-width:none">
        <h2 style="font-size:1.4rem;margin:1.4rem 0 .5rem">O que guardamos</h2>
        <p>Nome, e-mail e senha (armazenada de forma criptografada), além do que você faz na plataforma: biblioteca, lista de desejos, progresso de leitura, compras, avaliações e as obras que escreve.</p>

        <h2 style="font-size:1.4rem;margin:1.6rem 0 .5rem">Cookies</h2>
        <p>Usamos cookies essenciais para manter você conectado e proteger formulários. A preferência de leitura (tema, fonte) fica só no seu navegador.</p>

        <h2 style="font-size:1.4rem;margin:1.6rem 0 .5rem">O Bibliotecário e a Groq</h2>
        <p>Quando você usa o Bibliotecário, o pedido e o texto necessário para a ação escolhida — que pode incluir o capítulo atual — são enviados à API da Groq para gerar a resposta. Ao criar um parágrafo ou descrição a partir da seleção, somente o trecho selecionado é enviado. Evite incluir conteúdo privado ou sensível. As recomendações usam somente obras publicadas na vitrine; sua biblioteca pessoal não é enviada.</p>

        <h2 style="font-size:1.4rem;margin:1.6rem 0 .5rem">Seus direitos</h2>
        <p>Pela LGPD (Lei nº 13.709/2018) você pode pedir acesso, correção ou exclusão dos seus dados.@if (config('services.contact.email')) Escreva para <a href="mailto:{{ config('services.contact.email') }}">{{ config('services.contact.email') }}</a>.@endif</p>
    </div>
</div>
@endsection
