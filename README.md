# 📚 Estante Viva

> Um espaço para imaginar, escrever, guardar e compartilhar histórias.

A **Estante Viva** é uma aplicação web desenvolvida com Laravel que reúne ferramentas para criação literária e um acervo público de histórias originais. A plataforma oferece um ateliê para transformar ideias em premissas, uma estante pessoal para guardar e editar rascunhos e uma vitrine para descobrir obras publicadas por outros autores.

O projeto também conta com o **Bibliotecário**, um assistente de inteligência artificial integrado à API da xAI (Grok), pensado para apoiar tanto o processo de escrita quanto a exploração do acervo.

---

## ✨ Funcionalidades

### 🪶 Ateliê de criação literária

- Geração de premissas a partir de uma ideia inicial (semente).
- Escolha de gênero literário, atmosfera e voz narrativa.
- Combinação de quatro elementos narrativos: protagonista, cenário, anomalia e tabu.
- Possibilidade de manter elementos escolhidos enquanto os demais são sorteados novamente.
- Sugestões de caminhos narrativos, sinopses, títulos e cenas de abertura.
- Área para desenvolver o rascunho e guardar a história na conta do autor.

### 📖 Estante pessoal

- Cadastro e autenticação de usuários.
- Área privada para consultar as próprias histórias.
- Criação, edição e exclusão de histórias salvas.
- Armazenamento de título, premissa, sinopse, gênero e rascunho.
- Controle de publicação: uma história permanece privada até que o autor decida publicá-la no acervo.

### 🏛️ Vitrine / acervo público

- Listagem de histórias publicadas pelos autores.
- Pesquisa por título, gênero, sinopse ou nome do autor.
- Filtro por gênero literário.
- Página individual para cada obra, com informações e apresentação do autor.
- Informações de modalidade de oferta, como leitura gratuita, obra completa, capítulos ou licenciamento.

> **Estado atual:** a vitrine apresenta as informações e prévias cadastradas pelos autores. A leitura integral e a compra das obras ainda não estão disponíveis; as páginas informam que esses recursos serão disponibilizados futuramente.

### 🧙 Bibliotecário — assistente de IA

O Bibliotecário utiliza a API da **xAI (Grok)** e possui dois contextos de atendimento:

- **Modo de escrita:** auxilia no desenvolvimento de ideias, personagens, conflitos, cenas, diálogos, títulos, estrutura e revisão. Considera informações do ateliê e da história em edição para contextualizar as respostas.
- **Modo acervo:** ajuda leitores a explorar as obras publicadas e orienta autores sobre sinopses, gêneros e formas de oferta. As recomendações são baseadas no catálogo disponibilizado à aplicação.

A integração depende de uma chave da API da xAI configurada no ambiente do servidor. Sem essa chave, as demais áreas da aplicação podem ser exploradas, mas o assistente não consegue responder.

---

## 🛠️ Tecnologias utilizadas

| Tecnologia | Utilização |
|---|---|
| PHP 8.3 ou superior | Linguagem principal do backend |
| Laravel 13 | Framework da aplicação, rotas, controllers, validação e acesso a dados |
| SQLite | Banco de dados padrão para desenvolvimento |
| Eloquent ORM | Modelagem e relacionamento dos dados |
| Blade | Renderização das páginas do servidor |
| JavaScript | Interações da interface e funcionalidades do ateliê |
| CSS | Estilização da aplicação |
| Vite | Compilação dos recursos de frontend |
| Tailwind CSS 4 | Ferramentas de estilização utilizadas no frontend |
| Composer | Gerenciamento das dependências PHP |
| npm | Gerenciamento das dependências JavaScript |
| API xAI (Grok) | Serviço externo utilizado pelo Bibliotecário |

---

## 📋 Requisitos

Antes de instalar, verifique se o ambiente possui:

- PHP **8.3 ou superior**.
- Composer.
- Node.js e npm.
- Extensões PHP exigidas pelo Laravel e pelo driver SQLite (`pdo_sqlite`), além das extensões indicadas pelas dependências do Composer.
- Git (opcional, mas recomendado para clonar o repositório).
- Chave da API xAI, somente se desejar utilizar o Bibliotecário.

---

## 🚀 Instalação e execução local

### 1. Clonar o repositório

```bash
git clone https://github.com/SEU-USUARIO/SEU-REPOSITORIO.git
cd SEU-REPOSITORIO
```

Substitua o endereço de exemplo pelo endereço real do repositório no GitHub.

### 2. Instalar as dependências PHP

```bash
composer install
```

### 3. Criar o arquivo de ambiente

Copie o arquivo de exemplo:

```bash
cp .env.example .env
```

No Windows, você pode copiar `.env.example` e renomear a cópia para `.env` pelo Explorador de Arquivos.

### 4. Configurar a chave da aplicação

```bash
php artisan key:generate
```

### 5. Preparar o banco SQLite

O projeto utiliza SQLite por padrão. Crie o arquivo do banco caso ele ainda não exista:

```bash
 touch database/database.sqlite
```

Depois execute as migrações:

```bash
php artisan migrate
```

As migrações criam as tabelas de usuários, sessões, cache, filas, elementos narrativos e histórias salvas.

### 6. Instalar as dependências do frontend

```bash
npm install
```

### 7. Compilar os arquivos do frontend

```bash
npm run build
```

### 8. Iniciar o servidor local

```bash
php artisan serve
```

Acesse no navegador o endereço informado pelo Artisan, normalmente:

```text
http://127.0.0.1:8000
```

Para desenvolver alterações no frontend com atualização automática, abra outro terminal e execute:

```bash
npm run dev
```

---

## 🔑 Configuração do Bibliotecário (xAI / Grok)

A integração com o assistente é opcional. Para ativá-la:

1. Crie ou acesse sua conta na plataforma da xAI.
2. Gere uma chave de API em [console.x.ai](https://console.x.ai).
3. Abra o arquivo `.env` na raiz do projeto.
4. Preencha a variável `XAI_API_KEY` com sua chave.

Exemplo de configuração:

```env
XAI_API_KEY=sua-chave-aqui
XAI_MODEL=grok-4.5
XAI_REASONING_EFFORT=low
XAI_TIMEOUT=45
XAI_MAX_TOKENS=900
```

O projeto também permite configurar a URL base da API por `XAI_BASE_URL`; por padrão, utiliza `https://api.x.ai/v1`.

Depois de alterar configurações do ambiente, limpe o cache de configuração:

```bash
php artisan config:clear
```

**Segurança:** nunca publique sua chave da xAI, o arquivo `.env`, senhas ou outros segredos no GitHub. O `.env` deve permanecer apenas no ambiente local/servidor. Se uma chave for exposta acidentalmente, revogue-a e gere outra na plataforma do provedor.

---

## 🗂️ Estrutura principal do projeto

```text
Estante-Viva/
├── app/
│   ├── Http/Controllers/     # Controladores da aplicação
│   ├── Http/Requests/        # Validação das requisições
│   ├── Models/               # Modelos Eloquent
│   └── Support/              # Regras de negócio e serviços auxiliares
├── config/                   # Configurações do Laravel e serviços
├── database/
│   ├── migrations/           # Estrutura e evolução do banco de dados
│   ├── seeders/              # Dados iniciais para desenvolvimento
│   └── factories/            # Fábricas para testes
├── public/                   # Ponto de entrada e arquivos públicos
│   └── img/                  # Imagens públicas
├── resources/
│   ├── css/                  # Estilos
│   ├── js/                   # JavaScript do frontend
│   └── views/                # Templates Blade
├── routes/                   # Rotas web e de console
├── tests/                    # Testes automatizados
├── .env.example              # Modelo de variáveis de ambiente
├── composer.json             # Dependências e scripts PHP
├── package.json              # Dependências e scripts frontend
└── vite.config.js            # Configuração do Vite
```

---

## 🧪 Testes

Para executar a suíte de testes automatizados:

```bash
php artisan test
```

Os testes do projeto incluem verificações relacionadas ao Bibliotecário e à vitrine de histórias, além dos testes de exemplo do Laravel.

---

## 🔒 Observações de segurança e publicação

- Não envie o arquivo `.env` para o repositório.
- Não inclua chaves de API, tokens, senhas ou dados pessoais nos commits.
- Antes de disponibilizar a aplicação publicamente, configure `APP_ENV=production` e `APP_DEBUG=false` no ambiente de produção.
- Configure corretamente o banco de dados, o domínio, HTTPS, permissões de `storage` e `bootstrap/cache` e a chave da API, caso utilize o Bibliotecário.
- O servidor web deve apontar para a pasta `public` da aplicação, e não para a raiz do projeto.
- Avalie as configurações de autenticação, limites de requisição e serviços externos antes de abrir o sistema ao público.

---

## 🌱 Possíveis evoluções

Algumas funcionalidades que podem ampliar o projeto futuramente:

- Implementar leitura integral e compra das obras pela vitrine.
- Desenvolver leitura por capítulos e mecanismos de licenciamento.
- Criar perfis públicos de autores e páginas de acompanhamento.
- Adicionar avaliações, comentários e listas de leitura.
- Aprimorar ferramentas de revisão e organização dos rascunhos.

Esses itens são sugestões de evolução, não funcionalidades já implementadas.

---

## 🤝 Contribuição

Contribuições, sugestões e relatos de problemas são bem-vindos.

1. Faça um fork do repositório.
2. Crie uma branch para sua alteração: `git checkout -b minha-melhoria`.
3. Faça as modificações e registre um commit: `git commit -m "Descreve a melhoria"`.
4. Envie sua branch: `git push origin minha-melhoria`.
5. Abra um Pull Request explicando o que foi alterado.

---

## 📄 Licença

Nenhuma licença específica do projeto foi identificada nos arquivos fornecidos. Se a intenção for permitir reutilização, modificação ou distribuição por outras pessoas, escolha e adicione uma licença ao repositório antes de declarar os termos de uso aqui.

---

<p align="center">
  Feito para dar espaço às ideias e às histórias que merecem existir. ✨
</p>
