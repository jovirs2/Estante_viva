# Estante Viva

Marketplace de ebooks de autores independentes, feito em Laravel. Leitores descobrem, leem a amostra, compram e guardam obras numa biblioteca. Autores escrevem por capítulos, definem capa e preço e publicam pelo próprio estúdio.

## O que tem

- **Vitrine**: destaque, prateleiras (mais lidos, lançamentos, melhor avaliados, gratuitos, por gênero), lombadas de gênero, busca com sugestões, filtros (gênero, preço, avaliação) e ordenação.
- **Página da obra**: capa, sinopse, sumário com capítulos de amostra, avaliações com nota e comentário, perfil do autor e obras relacionadas.
- **Leitor no navegador**: temas papel/sépia/noite, tamanho e tipo de fonte, largura da coluna, barra de progresso, sumário lateral e retomada do ponto onde parou.
- **Compra**: carrinho (funciona para visitantes), pagamento e biblioteca. O pagamento está em modo demonstração: o ponto de integração com um gateway (Pix, cartão) está marcado em `CheckoutController::store()`.
- **Conta do leitor**: biblioteca, "continue lendo", lista de desejos e perfil.
- **Estúdio do autor**: obras, capítulos (criar, reordenar, apagar, marcar amostra grátis), editor com contador de palavras, capa gerada ou enviada, preço em reais, lista de pendências para publicar e métricas (visitas, leitores, desejos, nota).
- **O Bibliotecário (assistente de escrita com Groq)**: no editor de capítulos continua o texto, melhora um trecho selecionado, sugere próximas cenas e revisa; na tela da obra sugere sinopse e títulos. Nada é aplicado sem o autor clicar. Crie uma chave no console da Groq e configure `GROQ_API_KEY` no `.env`; o modelo padrão é `openai/gpt-oss-20b`.
- **Recomendações do Bibliotecário** (`/bibliotecario`): o leitor descreve o que quer ler e ele indica até 4 obras da vitrine, com o motivo. Só obras publicadas são enviadas à IA, e os ids devolvidos são validados no servidor.
- **Biblioteca com capas**: estante de madeira com busca, ordenação, filtro por andamento (em leitura / não iniciados) e paginação, feita para acervos grandes.
- **Baixar EPUB** (Estúdio do autor): o autor exporta a própria obra em EPUB 3 com capa e sumário.
- **Termos, privacidade e sitemap** (`/termos`, `/privacidade`, `/sitemap.xml`) e limite de tentativas no login.
- **Ateliê de ideias**: gerador de premissas que agora cria o capítulo 1 da obra.

## Como rodar

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link     # necessário para exibir capas enviadas
php artisan serve
```

O visual usa `public/css/estante.css` e `public/js/estante.js`, carregados direto: não precisa de `npm run build`.

O seeder cria um catálogo de demonstração. Contas de teste (senha `senha1234`): `helena@estanteviva.test` (autora) e `leitor1@estanteviva.test` (leitor).

## Importar EPUBs para a biblioteca privada

```bash
php artisan livros:importar /caminho/dos/epubs --usuario=voce@email.com --simular
php artisan livros:importar /caminho/dos/epubs --usuario=voce@email.com
```

Lê título, autor, sinopse, capa e capítulos de cada EPUB e coloca o livro em "Minha biblioteca" da conta informada. Duplicatas (mesmo arquivo ou mesmo título e autor) são ignoradas, arquivos que não são EPUB (MOBI, PDF) são contados à parte, e capítulos muito longos são divididos em partes. Livros importados são **sempre privados**: não aparecem na vitrine, não entram no Estúdio do autor e não podem ser publicados.

## Capas dos EPUBs importados

```bash
php artisan livros:capas /caminho/da/pasta/com/os/epubs --simular   # só mostra o que seria feito
php artisan livros:capas /caminho/da/pasta/com/os/epubs --usuario=voce@email.com
```

O comando lê a capa de dentro de cada EPUB e aplica nas obras já existentes, casando pelo título (sem acento nem pontuação). Não publica nada, não troca capas já definidas (use `--forcar` para trocar) e exige a extensão PHP `zip`.

## Testes

```bash
php artisan test
```
