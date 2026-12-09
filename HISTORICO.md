# Histórico do projeto Fé Campeã

Registro das principais decisões, mudanças e pendências do portal **Fé Campeã**.
Mantenha este arquivo atualizado ao concluir tarefas estruturais, correções de infraestrutura ou mudanças de configuração.

## Visão geral

- **Projeto:** portal de notícias e artigos sobre atletas cristãos.
- **Stack:** Laravel 10.48, PHP 8.3, MariaDB 10, Laravel Sail, AdminLTE 3, Blade, Bootstrap 4, jQuery, Chart.js 2.7.
- **Repositório:** `informaticalivreoficial/fecampea-org`.
- **Painel:** `/admin` (middleware `auth`).
- **Conteúdo:** notícias, artigos e páginas no model `Post`, discriminados por `tipo`.
- **Templates:** `Configuracoes::find(1)->template` escolhe a pasta em `resources/views/web`.

## Linha do tempo

| Data | Marco |
| --- | --- |
| 2022-08-20 | Primeiro commit e estrutura inicial do portal. |
| 2022-08-21 | CRUD de parceiros, QR Code e primeiras views do painel. |
| 2022-08-22 | Newsletter, dashboard e views públicas. |
| 2022-08-29 | Integração com S3 e crawler do versículo do dia. |
| 2022-09-11 | Ajustes de upload S3. |
| 2022-09-14 | Sitemap, feed e melhorias de SEO. |
| 2022-09-16 | Troca da tag fixa `G-J7EYSK2TCK` por campo configurável no painel. |
| 2025-01-09 | Atualização para Laravel 10 e PHP 8.3. |
| 2026-12-09 | Revisão de R2, e-mail, analytics, view composers e criação da documentação/agente. |

## Decisões de infraestrutura

### Cloudflare R2

- Disco padrão: `r2` (`FILESYSTEM_DRIVER=r2`).
- Driver S3 com endpoint `https://<ACCOUNT_ID>.r2.cloudflarestorage.com`, região `auto` e URL pública em `R2_URL`.
- O bucket é compartilhado entre sites. O prefixo do site é definido em `R2_ROOT` (ex.: `fecampea`).
- `storage_prefix()` (em `app/Helpers/funcoesGlobais.php`) monta o prefixo usado nos uploads. Os caminhos gravados no banco já incluem `fecampea/`.
- Foi validado upload, leitura, URL pública e exclusão no bucket.
- **Atenção:** o `Cropper` local não funciona com R2; ele só deve ser usado com armazenamento local.

### E-mail

- Provedor: Mailtrap Live SMTP (`MAIL_MAILER=mailtrap`).
- O remetente (`from`) é sempre `config('mail.from.address')`, pois o domínio precisa estar verificado no Mailtrap. O e-mail do visitante vai em `Reply-To`.
- Formulário de contato e newsletter agora usam `POST` com CSRF e `throttle:10,1`.
- Falhas de SMTP retornam JSON amigável e são registradas em log.
- Foi validado o envio pelo formulário público durante a revisão.

### Google Analytics

- O painel usa GA4 via `spatie/laravel-analytics` v5 e `App\Services\AnalyticsService`.
- Credenciais: conta de serviço em base64 em `ANALYTICS_CREDENTIALS_BASE64`.
- Property ID: `ANALYTICS_PROPERTY_ID` (`.env`), com fallback para `Configuracoes::analytics_view`.
- O código antigo usava métricas `ga:` da Universal Analytics (descontinuadas). O novo serviço usa métricas GA4 (`activeUsers`, `screenPageViews`, `sessions`, `engagementRate`, `averageSessionDuration`).
- O dashboard tem cache de 15 minutos, cache de 60 minutos nas respostas do Google, comparação com o período anterior e estados de erro amigáveis.
- O site estava com a tag `UA-64800363-15` no banco, que não coleta mais dados. Em 2026-12-09 o valor local foi corrigido para `G-J7EYSK2TCK` e a property para `328194410`.
- A property `328194410` tem dados até 2022-10-25; a coleta parou quando a tag foi trocada por UA. Com a tag GA4 restaurada, novos acessos passam a aparecer.

## Mudanças de 2026-12-09

### View composers (`AppServiceProvider`)

- Removido o erro `View()->share('versiculo', )`.
- Configurações, categorias, páginas e versículo agora usam cache e `try/catch`.
- O crawler do versículo não roda mais em todas as views do painel; fica restrito ao site público e tem timeout de 5s.
- O layout administrativo continua recebendo `configuracoes`.

### Uploads e helpers

- `app/Helpers/funcoesGlobais.php` movido de `autoload-dev` para `autoload.files`, garantindo `Words()` e `storage_prefix()` em produção.
- Substituído `env('AWS_PASTA')` por `storage_prefix()` em todos os controllers e views.
- Corrigido o teste de existência de avatar no formulário de usuário.

### E-mail

- `SendEmailController` reescrito com validação, honeypot, tratamento de exceções e mensagens em português.
- `EmailController` do painel corrigido (destinatário, validação, anexos e tratamento de falhas).
- Mailables passaram a usar o remetente configurado no `.env` e `Reply-To` do visitante.
- Rotas de envio passaram de `GET` para `POST`.

### Analytics

- Criado `App\Services\AnalyticsService`.
- `AdminController` e `resources/views/admin/dashboard.blade.php` refatorados.
- Dashboard agora mostra: usuários ativos, visualizações, sessões, tempo médio, engajamento, usuários em tempo real, gráfico do período, navegadores, países, origens de tráfego, páginas mais visitadas e resumo de conteúdo/newsletter/usuários.
- Adicionado seletor de período (7/30/90/180/365 dias e histórico completo).
- Campos de configuração do GA4 no painel foram renomeados e documentados.

### Correções adicionais

- Corrigido erro na listagem do blog quando não há posts (`$posts[0]` em coleção vazia).
- A tela de configurações não quebra mais quando as tabelas `estados`/`cidades` não existem na base local.
- Smoke tests HTTP validaram home, blog, atendimento, dashboard, configurações e formulário de e-mail do painel.

### Documentação e agente

- Criado `.opencode/agents/fecampea.md` com instruções especializadas do projeto.
- Criado `AGENTS.md` com o guia rápido para qualquer agente.
- Criado este `HISTORICO.md`.

### Endereços com ViaCEP (substituição de estados/cidades)

- As migrations, seeders, models, repositórios e services de `estados`/`cidades` foram removidos.
- As colunas `uf` e `cidade` de `users`, `parceiros` e `configuracoes` passaram de inteiros (IDs) para `VARCHAR` (sigla e nome).
- Os formulários do painel agora usam `uf` (2 letras) e `cidade` (texto livre), preenchidos automaticamente pela API do ViaCEP.
- Criado `Admin\CepController` com validação, cache de 30 dias e tratamento de indisponibilidade. A rota é `admin/cep/{cep}`.
- Criado o parcial `resources/views/admin/partials/cep-script.blade.php`, carregado pelo layout do AdminLTE. Qualquer campo com `data-cep` dispara a consulta; os campos com `data-cep-rua`, `data-cep-bairro`, `data-cep-cidade` e `data-cep-uf` são preenchidos.
- Endereços antigos com IDs numéricos foram limpos pela migration, pois as tabelas de referência não existem mais.

### Correções de frontend, SEO e desempenho

- Rotas públicas que apontavam para métodos inexistentes (`noticias`, `parceiros`, `parceiro`, `searchBlog`) foram corrigidas.
- Slugs inválidos de artigo, notícia, página e categoria agora retornam `404` em vez de `500`.
- Criadas as views públicas de listagem e detalhe de parceiros.
- A busca passou a usar `OR` entre título e conteúdo e uma única consulta; o link "Ver Mais" dos resultados foi corrigido.
- A listagem de categorias agora usa a rota correta para notícias e artigos.
- O layout público agora usa o ID `G-...` de `Configuracoes::tagmanager_id` no `gtag('config')`; antes havia um ID fixo e o Google Analytics não coletava.
- O `Seo` deixou de usar o nome fixo "Super Passeios" e só inclui `fb:app_id` quando o valor é numérico. O nome do site vem de `config('app.site_name')`.
- Imagens de capa não fazem mais um `HEAD` no R2 a cada exibição, e as relações `images`, `user` e `categoriaObject` são carregadas antecipadamente nas listagens.
- As páginas de artigo, notícia e página não quebram mais quando o autor foi removido.
- A tela de status de slides ganhou o método `slideSetStatus`, que estava faltando.

### Reparo de banco local

- A base local havia sido importada sem chaves primárias e sem `AUTO_INCREMENT` na maioria das tabelas, o que fazia os CRUDs do painel falharem ao inserir registros.
- Criada a migration `2026_12_09_180000_repara_chaves_primarias`, que verifica cada tabela e recria a chave primária somente quando necessário.

## Pendências e observações

1. **Produção:** conferir se `Configuracoes::tagmanager_id` está com o ID `G-...` e se `analytics_view` aponta para a property GA4 correta.
2. **Produção:** garantir `ANALYTICS_PROPERTY_ID`, `ANALYTICS_CREDENTIALS_BASE64`, `R2_*` e `MAILTRAP_*` no `.env`.
3. **Produção:** rodar `composer dump-autoload` após a mudança do helper para `autoload.files`.
4. **Banco local:** a base foi reparada com a migration de chaves primárias. Se `post_gb` ou outra tabela ainda estiver ausente, rode `php artisan migrate`; a galeria de imagens depende dela.
5. **Mailtrap:** o remetente precisa pertencer a um domínio verificado na conta. Hoje o projeto usa `atendimento@sportplan.com.br`.
6. **Analytics:** a conta de serviço precisa ter acesso de leitura à property GA4. O erro de permissão é exibido no painel com orientação.
7. **Segurança:** as credenciais do `.env` não devem ser comitadas. O `.gitignore` já protege o arquivo; revise antes de publicar o repositório.

## Como atualizar este histórico

- Adicione uma seção com a data (`AAAA-MM-DD`) e um resumo objetivo.
- Registre o que mudou, por que mudou, como foi validado e o que ficou pendente.
- Evite colar segredos, tokens ou chaves.
