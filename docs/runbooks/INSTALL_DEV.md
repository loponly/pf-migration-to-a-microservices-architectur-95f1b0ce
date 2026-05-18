# Local Development Installation Runbook

Audience: developers bringing up the 6amMart microservices platform on a workstation.
Goal: A fully working `central-core` + supporting infrastructure stack running on `localhost` within ~10 minutes.

## Prerequisites

| Tool            | Minimum version | Verify                |
| --------------- | --------------- | --------------------- |
| Docker Engine   | 24.x            | `docker --version`    |
| Docker Compose  | v2 plugin       | `docker compose version` |
| GNU Make        | 3.81+           | `make --version`      |
| Git             | 2.30+           | `git --version`       |

You need at least 8 GB free RAM and 20 GB free disk for Keycloak + Kong + RabbitMQ + the SQLite-backed Laravel core.

## 1. Clone and bootstrap

```bash
git clone git@github.com:6ammart/microservices-platform.git
cd microservices-platform
cp .env.example .env
```

Required environment variables (already defaulted in `.env.example`):

```bash
APP_ENV=local
APP_KEY=                       # filled by artisan key generate
APP_DEBUG=true
DB_CONNECTION=sqlite
DB_DATABASE=/var/www/html/database/database.sqlite
KEYCLOAK_URL=http://keycloak:8080
KONG_ADMIN_URL=http://kong:8001
RABBITMQ_HOST=rabbitmq
RABBITMQ_PORT=5672
RABBITMQ_USER=guest
RABBITMQ_PASSWORD=guest
```

## 2. Bring the stack up

```bash
docker compose -f docker-compose.dev.yml up -d --build
```

This starts:

- `central-core` -- Laravel app on http://localhost:8080
- `keycloak` -- on http://localhost:8081 (admin/admin)
- `kong` -- proxy on http://localhost:8000, admin on http://localhost:8001
- `rabbitmq` -- AMQP on 5672, management UI on http://localhost:15672 (guest/guest)

## 3. Seed and verify

Run schema migrations and seeders inside the container:

```bash
docker compose exec central-core ./run-migrate.sh
docker compose exec central-core ./run-seed.sh
curl -fsS http://localhost:8080/health | jq .
curl -fsS http://localhost:8080/api/v1/runbooks | jq '.runbooks | length'
```

Expected: `/health` returns `{"status":"ok"}`; the runbook listing returns `8`.

## 4. Common issues

- Port 8080/8081 already bound -- stop the offending process or override via `APP_PORT` in `.env`.
- Migration errors with "no such table" -- delete `database/database.sqlite`, recreate, rerun migrate.
- Keycloak boot >2 minutes -- normal on first launch (realm import).

## 5. Tear down

```bash
docker compose -f docker-compose.dev.yml down -v
```

`-v` wipes volumes; omit it if you want to keep Keycloak / RabbitMQ state between sessions.
