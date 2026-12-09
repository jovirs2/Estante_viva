<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Leitura') — Estante Viva</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400..700&family=Instrument+Sans:wght@400..700&family=Literata:opsz,wght@7..72,400..700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/estante.css') }}?v={{ filemtime(public_path('css/estante.css')) }}">
    <script>
        (function () {
            try {
                var p = JSON.parse(localStorage.getItem('estante-viva:leitor') || '{}');
                document.documentElement.dataset.readerTheme = p.theme || 'papel';
                document.documentElement.dataset.readerFont = p.font || 'serif';
            } catch (e) { document.documentElement.dataset.readerTheme = 'papel'; }
        })();
    </script>
    <script defer src="{{ asset('js/estante.js') }}?v={{ filemtime(public_path('js/estante.js')) }}"></script>
</head>
<body>
    @yield('content')
</body>
</html>
