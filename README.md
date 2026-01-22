# FinTech Wallet Backend (Laravel 11)

## Project Overview
This project is a **production‑grade FinTech wallet backend** built with **Laravel 11, PHP 8.2+, PostgreSQL, and Redis**. It models real‑world financial systems using **double‑entry ledger accounting**, strong idempotency guarantees, database‑level concurrency control, and asynchronous processing.

The system supports:
- Multi‑currency wallets (fiat & crypto)
- Ledger‑based balance management (no direct mutation)
- Wallet‑to‑wallet transfers
- Bill payments
- Crypto deposits via webhooks
- Withdrawals
- Safe retries and reversals

The focus is **correctness, auditability, and safety under concurrency**, not UI or business rules.

---

## Architecture Explanation

### High‑Level Design

```
HTTP / Webhooks
   ↓
Controllers (thin)
   ↓
Domain Services
   ↓
Database Transactions
   ↓
Double‑Entry Ledger
```

### Key Principles

- **Double‑entry accounting**: Every movement creates a debit and a credit entry
- **Wallets are explicit entities**: user wallets and system wallets are first‑class rows
- **Balances are derived** from ledger entries (stored for performance, reconstructible)
- **Database transactions & row locks** enforce correctness
- **Queues** handle long‑running and external operations

### Important Components

- **Wallets** – represent ownership of funds
- **Transactions** – high‑level financial intent
- **Ledger entries** – immutable debit/credit records
- **System wallets** – holding, settlement, clearing accounts
- **Jobs** – async processing with retry & overlap prevention

---

## Setup Instructions

### Requirements
- PHP 8.2+
- Composer
- PostgreSQL 14+
- Redis

### Installation
- Ensure you have Docker and Docker Compose installed.

NB: At build stage, the composer will install PHP extensions required by Laravel.
    In the docker-comose.yml file, there's a queue service. It depends on the 
    redis service. The entrypoint script will ensure that the app key exists.
    If does not exists, it will generate it. It also wait for the PostgreSql 
    and the redis services to be ready before starting the php-fpm service.

```bash
docker compose up --build
```

### Database & Cache
#### Bash into the container and run the migrations and seeders

```bash
$ docker compose exec app bash
$ php artisan migrate --seed
```

### Health Check

```http
GET /api/health
```

Returns:
```json
{
    "status": "ok",
    "services": {
        "database": "ok",
        "redis": "ok"
    },
    "timestamp": "2026-01-21T18:37:15+00:00"
}
```

---

## Environment Variables

```env
APP_NAME=Laravel
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_TIMEZONE=UTC
APP_URL=http://localhost

APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US

APP_MAINTENANCE_DRIVER=file
# APP_MAINTENANCE_STORE=database

PHP_CLI_SERVER_WORKERS=4

BCRYPT_ROUNDS=12

DB_CONNECTION=pgsql
DB_HOST=db
DB_PORT=5432
DB_DATABASE=laravel
DB_USERNAME=root
DB_PASSWORD=secret

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=redis

CACHE_STORE=redis
CACHE_PREFIX=

MEMCACHED_HOST=redis

REDIS_CLIENT=phpredis
REDIS_HOST=redis
REDIS_PASSWORD=null
REDIS_PORT=6379

```

---

## How Idempotency Is Handled

Idempotency is enforced at **multiple layers**:

1. **Client‑provided idempotency keys**
   - Stored on `transactions`
   - Reused requests return the original result

2. **Database uniqueness constraints**
   - Crypto webhooks: `(provider, external_reference)`

3. **Row‑level locking**
   - Prevents double spending under concurrency

4. **Processed flags**
   - Ensures webhooks and jobs run once

5. **Queue retry safety**
   - Jobs are safe to re‑execute

This combination ensures **exactly‑once financial effects**, even with retries and crashes.

---

## Trade‑offs & Assumptions

### Trade‑offs
- Balances are stored for performance but always reconstructible
- Simpler signature verification (mocked) for crypto providers
- No FX conversion or pricing engine
- No fraud or limits engine

### Assumptions
- Single database (no sharding)
- Trusted internal services
- External providers may replay requests
- Ledger is the source of truth

These choices keep the system focused on **core financial correctness**.

---

## What I Would Improve in Production

1. **Ledger Invariant Enforcement**
   - Automated checks: Σ debits = Σ credits

2. **Balance Reconstruction Service**
   - Scheduled reconciliation & drift detection

3. **Fraud & Risk Engine**
   - Velocity limits, AML rules, sanctions screening

4. **Observability**
   - Distributed tracing
   - Structured audit logs

5. **Multi‑region & HA**
   - Read replicas
   - Queue failover

6. **Security Hardening**
   - Provider‑specific webhook signing
   - HSM‑backed secrets

7. **Testing**
   - Property‑based tests
   - Concurrency & chaos testing

---

## Final Note

This codebase is intentionally designed to 
reflect **real FinTech engineering constraints**. 
Every flow prioritizes **financial safety, 
auditability, and determinism**.

