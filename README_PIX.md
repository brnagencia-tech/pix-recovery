# Pix Recovery Platform

Sistema completo para recuperação de carrinhos via Pix com funil de WhatsApp orquestrado por n8n. Inclui API em Laravel 12 + Sanctum, dashboards em Blade/Tailwind e workflow de mensageria integrado com WhatsApp Cloud API.

## Stack

- **Backend**: Laravel 12 (PHP 8.2+), Sanctum, MySQL
- **Frontend**: Blade + Tailwind (Vite)
- **Mensageria**: WhatsApp Cloud API
- **Orquestração**: n8n (workflow JSON incluso em `n8n/cart_recovery_workflow.json`)

## Requisitos

- PHP 8.2+
- MySQL 8+
- Composer 2.6+
- Node.js 18+

## Setup Rápido

```bash
cp .env.example .env
php artisan key:generate

# configure variáveis de banco e tokens no .env
php artisan migrate --seed

npm install
npm run build # ou npm run dev para ambiente local

php artisan serve
```

Seeds criam:

| Usuário             | Papel   | Senha    |
|---------------------|---------|----------|
| master@pixrecovery.test | master | password |
| admin@pixrecovery.test  | admin  | password |
| staff@pixrecovery.test  | staff  | password |

## Variáveis Importantes (`.env`)

```
PIX_WEBHOOK_SECRET=shared-token-gerado
WHATSAPP_API_VERSION=v20.0
FRONTEND_URL=https://sualoja.com/retomar
```

Cada cliente deve ter o token da WhatsApp Cloud API configurado na área Master (ver Dashboard > Credenciais Meta).

## Execução de Webhooks

- `POST /api/webhook/cart-created` — recebe carrinhos criados (necessita header `X-Webhook-Token` com o segredo definido em `PIX_WEBHOOK_SECRET`).
- `POST /api/webhook/pix` — recebe atualizações de pagamento Pix.

Ambos exigem HTTPS (validação automática em produção).

## Fluxo n8n

Arquivo `n8n/cart_recovery_workflow.json`:

1. Cron a cada 2 minutos consulta `GET /api/recovery-pending?due=true&limit=20`.
2. Split In Batches processa cada job.
3. Dispara WhatsApp Cloud API com template `cart_reminder_template_v1`.
4. Registra log (`POST /api/log-whatsapp`).
5. Atualiza job (`PATCH /api/jobs/:id`) — em caso de falha incrementa `attempts` e grava `last_error`.

Atualize os placeholders de `Authorization` com tokens gerados via `POST /api/auth/login` ou via UI Master.

## Dashboards Web

- `/login` — autenticação (usa guard web).
- `/master` — visão global; CRUD de clientes, credenciais WhatsApp e criação de usuários.
- `/admin` — gestão de carrinhos, configuração do funil (checkbox 1h/2h/24h/48h) e controle de campanha.
- `/staff` — fila diária com ações “Reenviar”, “Marcar contatado” e notas.

## Segurança

- Tokens de WhatsApp armazenados criptografados via `Crypt::encryptString`.
- Rate limit dedicado (`webhooks` = 30 req/min) para endpoints públicos.
- RBAC com roles `master|admin|staff` aplicados em API e Blade.
- Sanitização de telefones (E.164) e validação de valores.

## Testes

Use `php artisan test` para garantir integridade das rotas principais.

## Scripts Úteis

```bash
# gerar token de API via Sanctum
php artisan tinker
>>> $user = App\Models\User::whereEmail('master@pixrecovery.test')->first();
>>> $user->createToken('n8n')->plainTextToken;
```

Use o token acima nos headers `Authorization: Bearer <token>` para chamadas do n8n e integrações externas.
