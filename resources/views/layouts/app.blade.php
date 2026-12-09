<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#2a1a11">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('description', 'Estante Viva: ebooks de autores independentes para comprar, ler no navegador e guardar na sua biblioteca.')">
    <title>@yield('title', 'Estante Viva')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400..700&family=Instrument+Sans:wght@400..700&family=Literata:opsz,wght@7..72,400..700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/estante.css') }}?v={{ filemtime(public_path('css/estante.css')) }}">
    <script defer src="{{ asset('js/estante.js') }}?v={{ filemtime(public_path('js/estante.js')) }}"></script>
    @stack('head')
</head>
<body>
    <a href="#conteudo" class="skip-link">Pular para o conteúdo</a>

    <header class="site-header">
        <div class="container header-inner">
            <a href="{{ route('marketplace.index') }}" class="brand" aria-label="Estante Viva, página inicial">
                <svg viewBox="0 0 32 32" aria-hidden="true"><rect x="3" y="6" width="6" height="21" rx="1" fill="#e0b565"/><rect x="11" y="3" width="6" height="24" rx="1" fill="#a03f29"/><rect x="19" y="8" width="6" height="19" rx="1" fill="#4a6b49" transform="rotate(8 22 27)"/><rect x="2" y="27" width="28" height="2.4" rx="1" fill="#8a5a35"/></svg>
                <span>Estante Viva</span>
            </a>

            <form class="header-search" action="{{ route('marketplace.index') }}" method="GET" role="search" data-suggest-url="{{ route('marketplace.suggestions') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <label class="sr-only" for="busca-topo">Buscar livros, autores ou assuntos</label>
                <input id="busca-topo" type="search" name="q" value="{{ request()->is('/', 'vitrine') ? request('q') : '' }}" placeholder="Buscar livros, autores ou assuntos" autocomplete="off" role="combobox" aria-expanded="false">
            </form>

            <nav class="main-nav" id="main-nav" aria-label="Navegação principal">
                <a href="{{ route('marketplace.index') }}" @if (request()->is('/', 'vitrine') && ! request()->hasAny(['q', 'genre', 'price', 'sort', 'rating', 'page'])) aria-current="page" @endif>Vitrine</a>
                <a href="{{ route('marketplace.index', ['price' => 'gratis']) }}">Gratuitos</a>
                <a href="{{ route('marketplace.index', ['sort' => 'recentes']) }}">Lançamentos</a>
                <a href="{{ route('librarian.show') }}" @if (request()->routeIs('librarian.*')) aria-current="page" @endif>Bibliotecário</a>
                @auth
                    <a href="{{ route('historias.index') }}" @if (request()->routeIs('historias.*', 'capitulos.*')) aria-current="page" @endif>Estúdio do autor</a>
                @else
                    <a href="{{ route('register') }}">Publique seu livro</a>
                @endauth
            </nav>

            <div class="header-actions">
                @auth
                    <a href="{{ route('library.index') }}#desejos" class="icon-btn" aria-label="Lista de desejos">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true"><path d="M12 20.5s-7.5-4.6-7.5-10.1A4.3 4.3 0 0 1 12 7.7a4.3 4.3 0 0 1 7.5 2.7c0 5.5-7.5 10.1-7.5 10.1Z"/></svg>
                    </a>
                @endauth
                <a href="{{ route('cart.index') }}" class="icon-btn" aria-label="Carrinho, {{ \App\Support\Cart::count() }} {{ \App\Support\Cart::count() === 1 ? 'item' : 'itens' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h2.4l2.1 11h10l2-8H6.2"/><circle cx="9" cy="19.5" r="1.3"/><circle cx="17" cy="19.5" r="1.3"/></svg>
                    @if (\App\Support\Cart::count() > 0)<span class="badge">{{ \App\Support\Cart::count() }}</span>@endif
                </a>
                @auth
                    <details class="menu">
                        <summary aria-label="Menu da conta"><span class="avatar">{{ auth()->user()->initials() }}</span></summary>
                        <div class="menu__panel">
                            <header><strong>{{ auth()->user()->name }}</strong><span class="small muted">{{ auth()->user()->email }}</span></header>
                            <a href="{{ route('library.index') }}">Minha biblioteca</a>
                            <a href="{{ route('historias.index') }}">Estúdio do autor</a>
                            <a href="{{ route('home') }}">Ateliê de ideias</a>
                            <a href="{{ route('authors.show', auth()->user()) }}">Meu perfil público</a>
                            <a href="{{ route('profile.edit') }}">Configurações da conta</a>
                            <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Sair</button></form>
                        </div>
                    </details>
                @else
                    <a href="{{ route('login') }}" class="btn btn--brass btn--sm">Entrar</a>
                @endauth
                <button class="icon-btn nav-toggle" id="nav-toggle" type="button" aria-controls="main-nav" aria-expanded="false" aria-label="Abrir menu">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                </button>
            </div>
        </div>
    </header>

    @if (session('ok') || session('erro'))
        <div class="flash-wrap" role="status" aria-live="polite">
            @if (session('ok'))<div class="flash"><span>{{ session('ok') }}</span><button type="button" aria-label="Fechar aviso">×</button></div>@endif
            @if (session('erro'))<div class="flash flash--erro"><span>{{ session('erro') }}</span><button type="button" aria-label="Fechar aviso">×</button></div>@endif
        </div>
    @endif

    <main id="conteudo">
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container footer-grid">
            <div class="footer-brand">
                <a href="{{ route('marketplace.index') }}" class="brand"><span>Estante Viva</span></a>
                <p>Uma livraria de autores independentes. Leia a amostra, compre o que gostou e guarde tudo na sua biblioteca.</p>
            </div>
            <div>
                <h2>Para ler</h2>
                <ul>
                    <li><a href="{{ route('marketplace.index', ['sort' => 'recentes']) }}">Lançamentos</a></li>
                    <li><a href="{{ route('marketplace.index', ['sort' => 'avaliados']) }}">Melhor avaliados</a></li>
                    <li><a href="{{ route('marketplace.index', ['price' => 'gratis']) }}">Leituras gratuitas</a></li>
                    <li><a href="{{ route('library.index') }}">Minha biblioteca</a></li>
                    <li><a href="{{ route('librarian.show') }}">Peça uma indicação</a></li>
                </ul>
            </div>
            <div>
                <h2>Para escrever</h2>
                <ul>
                    <li><a href="{{ route('historias.index') }}">Estúdio do autor</a></li>
                    <li><a href="{{ route('home') }}">Ateliê de ideias</a></li>
                    <li><a href="{{ route('register') }}">Criar conta de autor</a></li>
                </ul>
            </div>
            <div>
                <h2>Gêneros</h2>
                <ul>
                    @foreach (array_slice(\App\Support\Catalog::genreNames(), 0, 5) as $footerGenre)
                        <li><a href="{{ route('marketplace.index', ['genre' => $footerGenre]) }}">{{ $footerGenre }}</a></li>
                    @endforeach
                </ul>
            </div>
        </div>
        <div class="container footer-bottom"><span>© {{ date('Y') }} Estante Viva · <a href="{{ route('pages.terms') }}">Termos</a> · <a href="{{ route('pages.privacy') }}">Privacidade</a></span><span>Histórias de quem escreve, para quem lê.</span></div>
    </footer>
</body>
</html>
