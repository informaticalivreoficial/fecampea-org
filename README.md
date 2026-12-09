# Fé Campeã

Portal de notícias, artigos e páginas sobre atletas cristãos, com site público e painel administrativo.

- **Site:** https://fecampea.org
- **Painel:** https://fecampea.org/admin
- **Repositório:** https://github.com/informaticalivreoficial/fecampea-org

---

## Sobre o projeto

O Fé Campeã reúne notícias, artigos e páginas institucionais em um único portal. Notícias, artigos e páginas compartilham o mesmo model (`App\Models\Post`) e são diferenciados pelo campo `tipo`.

O painel administrativo usa AdminLTE 3 e permite gerenciar:

- notícias, artigos e páginas;
- categorias;
- slides;
- parceiros;
- usuários e permissões;
- newsletter;
- configurações gerais do site;
- envio de e-mails;
- métricas do Google Analytics 4.

---

## Stack

| Camada | Tecnologia |
| --- | --- |
| Backend | PHP 8.3 + Laravel 10 |
| Banco local | MariaDB 10 |
| Ambiente local | Laravel Sail (Docker) |
| Painel | AdminLTE 3 + Bootstrap 4 |
| Frontend | Blade + jQuery + Chart.js 2.7 |
| Armazenamento | Cloudflare R2 (driver S3) |
| E-mail | Mailtrap Live SMTP |
| Analytics | Google Analytics 4 via `spatie/laravel-analytics` |
| Deploy | Coolify + Railpack |

---

## Requisitos

- Docker e Docker Compose
- PHP 8.3 (se for rodar sem Sail)
- Composer
- Node.js e npm (apenas se for compilar assets)

---

## Instalação local

```bash
# 1. Clone o repositório
git clone git@github.com:informaticalivreoficial/fecampea-org.git
cd fecampea-org

# 2. Crie o arquivo de ambiente
cp .env.example .env

# 3. Suba os containers
./vendor/bin/sail up -d

# 4. Instale as dependências
./vendor/bin/sail composer install

# 5. Gere a chave da aplicação
./vendor/bin/sail artisan key:generate

# 6. Rode as migrations e seeders
./vendor/bin/sail artisan migrate --seed

# 7. Limpe os caches
./vendor/bin/sail artisan optimize:clear
```

Acesse:

- Site: http://localhost
- Painel: http://localhost/admin

---

## Configuração do `.env`

Nunca comite o arquivo `.env`. Use o `.env.example` como base.

### Aplicação

```env
APP_NAME=FECAMPEA
APP_SITE_NAME="Fé Campeã"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost
```

### Banco de dados

```env
DB_CONNECTION=mysql
DB_HOST=mariadb
DB_PORT=3306
DB_DATABASE=fecampea
DB_USERNAME=sail
DB_PASSWORD=password
```

### Cloudflare R2

O bucket é compartilhado entre sites. O prefixo do Fé Campeã fica em `R2_ROOT` (normalmente `fecampea`).

```env
FILESYSTEM_DRIVER=r2
R2_ACCOUNT_ID=
R2_ACCESS_KEY_ID=
R2_SECRET_ACCESS_KEY=
R2_BUCKET=
R2_ROOT=fecampea
R2_URL=
R2_REGION=auto
R2_USE_PATH_STYLE_ENDPOINT=false
```

Os uploads usam `storage_prefix()`, e o caminho salvo no banco já inclui o prefixo (ex.: `fecampea/noticias/...`).

> O `Cropper` local não funciona com o R2. Ele deve ser usado apenas com armazenamento local.

### E-mail

```env
MAIL_MAILER=mailtrap
MAIL_FROM_ADDRESS=atendimento@sportplan.com.br
MAIL_FROM_NAME="${APP_NAME}"
MAILTRAP_HOST=live.smtp.mailtrap.io
MAILTRAP_PORT=587
MAILTRAP_USERNAME=api
MAILTRAP_PASSWORD=
MAILTRAP_ENCRYPTION=tls
```

O remetente precisa pertencer a um domínio verificado no Mailtrap. O e-mail do visitante é enviado em `Reply-To`.

### Google Analytics 4

```env
ANALYTICS_PROPERTY_ID=
ANALYTICS_CREDENTIALS_BASE64=
```

`ANALYTICS_CREDENTIALS_BASE64` deve conter o JSON da conta de serviço codificado em base64. A conta precisa ter acesso de leitura à propriedade GA4.

O script de tag do site está em `resources/views/web/default/master/master.blade.php`. O painel usa `ANALYTICS_PROPERTY_ID` (com fallback para `configuracoes.analytics_view`) para consultar os dados.

---

## Comandos úteis

```bash
# Subir os containers
./vendor/bin/sail up -d

# Parar os containers
./vendor/bin/sail down

# Logs da aplicação
tail -f storage/logs/laravel.log

# Rotas
./vendor/bin/sail artisan route:list

# Limpar caches
./vendor/bin/sail artisan optimize:clear

# Rodar migrations
./vendor/bin/sail artisan migrate

# Rodar testes
./vendor/bin/sail artisan test

# Regenerar autoload
./vendor/bin/sail composer dump-autoload
```

Smoke test rápido:

```bash
curl -s -o /dev/null -w "%{http_code}\n" http://localhost/
```

---

## Estrutura principal

```text
app/
├── Helpers/                  # funções globais (Words, storage_prefix, cidade, WhatsApp)
├── Http/
│   ├── Controllers/
│   │   ├── Admin/            # painel administrativo
│   │   └── Web/              # site público
│   └── Requests/             # validações
├── Mail/                     # mailables do site e do painel
├── Models/                   # Post, CatPost, Configuracoes, Parceiro, Newsletter, User...
├── Providers/                # view composers e configurações globais
├── Repositories/             # acesso a dados
├── Services/                 # ConfigService, AnalyticsService, UserService...
└── Support/                  # Seo, Cropper, Message

database/
├── migrations/
└── seeders/

resources/views/
├── admin/                    # views do painel
├── web/default/              # layout e views públicas
└── vendor/adminlte/          # customizações do AdminLTE

routes/web.php                # rotas públicas e do painel
```

---

## Conteúdo e domínio

- `posts.tipo` aceita `noticia`, `artigo` ou `pagina`.
- `status = 1` significa publicado; `status = 0`, rascunho.
- Use os scopes `postson()` e `postsoff()`.
- Categorias ficam em `cat_post` e usam `tipo` (`noticia` ou `artigo`).
- O template público é escolhido por `Configuracoes::find(1)->template` (hoje: `default`).

---

## Endereços com ViaCEP

O projeto não mantém mais tabelas locais de cidades e estados.

- `users`, `parceiros` e `configuracoes` guardam `uf` (sigla) e `cidade` (nome).
- Os formulários do painel consultam o ViaCEP automaticamente ao informar o CEP.
- A rota interna é `GET /admin/cep/{cep}`, com cache de 30 dias.
- Os campos usam os atributos `data-cep`, `data-cep-rua`, `data-cep-bairro`, `data-cep-cidade` e `data-cep-uf`.

---

## Painel e Analytics

O dashboard usa `App\Services\AnalyticsService` para consultar a GA4 Data API.

- O serviço tem cache próprio de 15 minutos e trata falhas de permissão/API sem derrubar o painel.
- Se a propriedade não estiver compartilhada com a conta de serviço, o painel mostra uma mensagem orientando o ajuste.
- O seletor de período inclui 7, 30, 90, 180, 365 dias e histórico completo.

---

## Deploy

O deploy de produção é feito pelo Coolify, usando Railpack.

Configuração importante no ambiente do Coolify:

```env
RAILPACK_PHP_EXTENSIONS=exif,gd,zip
```

Essas extensões são necessárias para:

- `gd`: `coffeecode/cropper` e `phpoffice/phpspreadsheet`;
- `zip`: `phpoffice/phpspreadsheet`;
- `exif`: processamento de imagens.

Sem elas, o `composer install` falha durante o build.

O start do container roda as migrations automaticamente. Para desativar:

```env
RAILPACK_SKIP_MIGRATIONS=true
```

---

## Testes e checklist

Antes de abrir um PR ou concluir uma alteração:

- [ ] `php -l` nos arquivos PHP alterados
- [ ] `./vendor/bin/sail artisan optimize:clear`
- [ ] `./vendor/bin/sail artisan test`
- [ ] smoke test HTTP da home e das páginas alteradas
- [ ] conferir `storage/logs/laravel.log`
- [ ] registrar mudanças estruturais em `HISTORICO.md`

---

## Documentação adicional

- `AGENTS.md`: guia rápido para agentes e desenvolvedores
- `HISTORICO.md`: histórico de decisões, mudanças e pendências
- `.opencode/agents/fecampea.md`: agente especializado do projeto
