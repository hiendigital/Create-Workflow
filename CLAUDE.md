# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

`taon8n` is a Laravel 12 web app that generates [n8n](https://n8n.io) automation
workflows from a plain-language idea using an LLM, then sells each generation
against a per-user VND credit balance. Users top up that balance via SEPAY
VietQR bank transfers. The UI text is in Vietnamese.

## Commands

The app runs under XAMPP on Windows; PHP/Composer/Node are expected on PATH.

- `composer dev` — run everything at once (concurrently): `php artisan serve`, the
  queue listener, `php artisan pail` logs, and `npm run dev` (Vite).
- `php artisan serve` — app server only.
- `npm run dev` / `npm run build` — Vite dev server / production asset build.
- `composer test` — clears config then runs `php artisan test`.
- `php artisan test --filter=SomeTest` — run a single test class/method.
- `php artisan test tests/Feature/ExampleTest.php` — run one test file.
- `./vendor/bin/pint` — format PHP to Laravel's style (run before considering work done).
- `php artisan migrate` — apply migrations (DB is SQLite at `database/database.sqlite`).
- `composer setup` — one-shot bootstrap (install, key:generate, migrate, npm build).

## Architecture

Three feature areas sit on a stock Laravel 12 skeleton (`bootstrap/app.php` is
unmodified — no custom global middleware). Routes carry their own auth/throttle.

### 1. Workflow generation (the product) — two-phase, pay-per-use

`routes/web.php` → `WorkflowController` drives a deliberate two-step flow:

1. **`analyze`** (`POST /workflows/analyze`): calls the LLM to classify the idea
   as `easy|medium|hard` and quotes a price. **No balance is deducted here.**
2. **`generate`** (`POST /workflows/generate`): runs inside a single
   `DB::transaction`. It locks the user row (`lockForUpdate`), re-checks the
   balance, **deducts the fee first**, then calls the LLM. If the LLM call throws,
   the whole transaction rolls back, so the charge is reversed automatically. The
   generated workflow JSON + Markdown guide are saved to the `workflows` table.

Pricing is fixed per tier in `PricingService::PRICING` (easy/medium/hard =
100000/300000/500000 VND). The client passes back the `complexity` from phase 1;
the cost is always recomputed server-side from that tier.

**AI provider abstraction** (`app/Services/AI/`): `AIProviderFactory` picks a
provider from `config('services.ai.provider')` (`anthropic` default, or `openai`).
Both extend `AbstractAIProvider`, which owns the prompts and the JSON-parsing
logic (`analyzeComplexity`, `generateWorkflow`, plus `decodeJsonObject`, which
tolerates ```json fences and surrounding prose). Subclasses only implement
`complete()` — the per-provider HTTP wire format. To add a provider: implement
`complete()`, register it in the factory's `match`, add config keys. Any failure
path throws `WorkflowGenerationException`.

### 2. Deposits / balance top-up via SEPAY (VietQR)

`DepositController` creates a `pending` `PaymentTransaction` with a unique,
hard-to-guess code (`NAP` + 8 random chars) and returns a VietQR image URL built
by `SepayService::vietQrUrl`. The transaction code is embedded as the transfer
description so SEPAY can match the incoming bank transfer back to the row.

The bank transfer is confirmed **asynchronously**: `routes/api.php` →
`SepayWebhookController` (`POST /api/v1/sepay/webhook`) receives SEPAY's callback.
`SepayService::handleWebhook` extracts the `NAP...` code from the transfer
content, locks the matching transaction, and — if not already `completed` and the
amount matches — marks it `completed` and increments the user's `balance`. It is
**idempotent** (already-completed transactions are a no-op) and guards against
underpayment. The deposit page polls `GET /deposit/{transaction}/status` to detect
completion.

Webhook auth: the controller compares `Authorization: Apikey <token>` (also
accepts bare/Bearer) against `services.sepay.webhook_token` via `hash_equals`. It
always returns 200 on a processed payload so SEPAY does not retry endlessly.

### 3. Authentication

Session auth (`AuthController`) plus social login via Laravel Socialite
(`SocialAuthController`, Google + Facebook only — the provider list is
whitelisted). On social callback, accounts are matched by `social_accounts`
(provider + provider_id), then by email, otherwise a new `User` is created; all
in one transaction. New social users may get a synthetic `@social.local` email.

## Data model

`User` (has `balance` decimal, `hasMany` workflows/transactions/socialAccounts) →
`Workflow`, `PaymentTransaction`, `SocialAccount`. Monetary columns are
`decimal(15,2)` and cast to `decimal:2` — compare/round in PHP, never assume int.

## Configuration

Custom config lives in `config/services.php`, all driven by `.env` (`.env.example`
is stock Laravel and does **not** list these — the real `.env` does):

- `AI_PROVIDER`, `ANTHROPIC_API_KEY` / `ANTHROPIC_MODEL`, `OPENAI_API_KEY` / `OPENAI_MODEL`
- `SEPAY_WEBHOOK_TOKEN`, `SEPAY_BANK_CODE`, `SEPAY_BANK_ACCOUNT`, `SEPAY_ACCOUNT_NAME`
- `GOOGLE_*` / `FACEBOOK_*` client id/secret/redirect

SQLite is the default DB; the queue, cache, and sessions all use the `database`
driver, so `composer dev`'s queue worker matters for any queued work.

## Conventions

- User-facing strings (validation messages, errors, the LLM's `reason`/`guide`
  output) are written in **Vietnamese**; keep new ones consistent.
- Throttling is declared per-route in the route files (e.g. login 6/min,
  generate 20/min, webhook 60/min) rather than centrally.
- LLM models are configurable; the Anthropic default is `claude-sonnet-4-6`. When
  touching AI code, prefer the latest Claude models — see the `/claude-api` skill.
