@extends('layouts.app')
@section('title', 'Termos de uso — Estante Viva')
@section('content')
<div class="container page" style="max-width:780px">
    <div class="page-head"><div><h1 style="font-size:clamp(2rem,4vw,2.9rem)">Termos de uso</h1><p>Regras simples para manter a livraria justa com quem escreve e com quem lê.</p></div></div>
    <div class="prose" style="max-width:none">
        <h2 style="font-size:1.4rem;margin:1.4rem 0 .5rem">O que é a Estante Viva</h2>
        <p>Uma plataforma onde autores publicam ebooks e leitores descobrem, leem amostras, compram e guardam obras numa biblioteca.</p>

        <h2 style="font-size:1.4rem;margin:1.6rem 0 .5rem">Direitos autorais</h2>
        <p>Só publique na vitrine obras que sejam suas, que você tenha autorização expressa para distribuir, que estejam em domínio público ou que tenham licença que permita o compartilhamento. A Lei nº 9.610/1998 reserva ao titular o direito de autorizar a reprodução e a disponibilização da obra; ter uma cópia de um livro não dá, por si só, esse direito.</p>
        <p>Arquivos que você guarda apenas para uso pessoal na sua biblioteca privada não são exibidos a outras pessoas.</p>

        <h2 style="font-size:1.4rem;margin:1.6rem 0 .5rem">Remoção de conteúdo</h2>
        <p>Se você acredita que uma obra publicada aqui viola seus direitos, avise-nos informando a obra, o endereço da página e como comprovar a titularidade. Obras sob suspeita podem ser retiradas da vitrine enquanto o caso é analisado.@if (config('services.contact.email')) Contato: <a href="mailto:{{ config('services.contact.email') }}">{{ config('services.contact.email') }}</a>.@endif</p>

        <h2 style="font-size:1.4rem;margin:1.6rem 0 .5rem">Contas e conduta</h2>
        <p>Você é responsável pelo que publica e pela segurança da sua senha. Conteúdo ilegal, que incentive violência ou que exponha dados de terceiros pode ser removido.</p>

        <h2 style="font-size:1.4rem;margin:1.6rem 0 .5rem">Pagamentos</h2>
        <p>Enquanto o site estiver em modo de demonstração, as compras são registradas sem cobrança real.</p>

        <h2 style="font-size:1.4rem;margin:1.6rem 0 .5rem">O Bibliotecário (IA)</h2>
        <p>As sugestões do Bibliotecário são geradas por inteligência artificial e podem conter erros. Você decide o que usar no seu texto e é responsável pelo que publica.</p>
    </div>
</div>
@endsection
