# Instruções do projeto Fé Campeã

Portal de notícias e artigos sobre atletas cristãos, feito em Laravel 10 com painel AdminLTE. Leia este arquivo antes de alterar o código.

## Contexto rápido

- **Aplicação:** site público + painel administrativo (`/admin`).
- **Conteúdo:** notícias, artigos e páginas no mesmo model (`App\Models\Post`), separados por `tipo`.
- **Ambiente local:** Laravel Sail, MariaDB 10, PHP 8.3.
- **Armazenamento:** Cloudflare R2 (disco `r2`), com prefixo do site (`R2_ROOT`).
- **E-mail:** Mailtrap Live SMTP (`MAIL_MAILER=mailtrap`).
- **Analytics:** Google Analytics 4 via `spatie/laravel-analytics`.
- **Frontend:** Blade, Bootstrap 4, jQuery, AdminLTE 3, Chart.js 2.7.

## Comandos

```bash
./vendor/bin/sail up -d
./vendor/bin/sail artisan optimize:clear
./vendor/bin/sail artisan route:list
./vendor/bin/sail artisan test
./vendor/bin/sail composer dump-autoload
```

Smoke test: `curl -s -o /dev/null -w "%{http_code}\n" http://localhost/`.
Logs: `storage/logs/laravel.log`.

## Estrutura

```
app/Http/Controllers/Web/     # site público
app/Http/Controllers/Admin/   # painel
app/Models/                   # Post, PostGb, CatPost, Configuracoes, Newsletter, Parceiro...
app/Services/                 # ConfigService, AnalyticsService, UserService...
app/Support/                  # Seo, Cropper, Message
app/Helpers/                  # funções globais (Words, storage_prefix, cidade, WhatsApp)
resources/views/web/default/  # layout público
resources/views/admin/        # views do painel
routes/web.php                # rotas públicas e do painel
```

## Regras importantes

1. **Nunca comite segredos.** Atualize apenas `.env.example`.
2. **Use `config()` em vez de `env()`** fora de arquivos de configuração.
3. **Uploads no R2** usam `storage_prefix()`; o caminho salvo no banco já inclui o prefixo (`fecampea/...`). Não use `env('AWS_PASTA')`.
4. **E-mails** usam `config('mail.from.address')` como remetente (domínio verificado no Mailtrap) e `Reply-To` com o e-mail do visitante. Rotas de envio são `POST` com CSRF e `throttle`.
5. **Analytics** não pode derrubar o painel: use `App\Services\AnalyticsService` e trate erros de permissão/API desativada.
6. **View composers** fornecem `configuracoes`, `catnoticias`, `Paginas` e `versiculo`; confira os layouts antes de removê-los.
7. **Helpers globais** (`app/Helpers/funcoesGlobais.php`) precisam continuar em `autoload.files` para funcionar em produção.
8. **Chart.js é a versão 2.7**; use a sintaxe antiga (`xAxes`, `yAxes`, `legend`, `tooltips`).
9. **Formulários públicos** usam honeypot (`bairro`/`cidade`) e respostas JSON com `error` ou `success`.
10. Textos de interface em **português do Brasil**.

## Checklist antes de concluir

- [ ] `php -l` nos arquivos PHP alterados.
- [ ] `php artisan optimize:clear` após mexer em config/views/rotas.
- [ ] Smoke test HTTP da home e da página alterada.
- [ ] `php artisan test` quando houver testes aplicáveis.
- [ ] Registrar mudanças estruturais em `HISTORICO.md`.

O agente especializado do projeto está em `.opencode/agents/fecampea.md`; use-o para tarefas de desenvolvimento neste repositório.
