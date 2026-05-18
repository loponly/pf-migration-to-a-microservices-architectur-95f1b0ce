# 6amMart Central Core — Strangler Fig Prototype

Phase 0 prototype of the Central Core for the 6amMart microservices migration
(Strangler Fig). Demonstrates the Core plumbing only — not full module logic.

## Stack

- Laravel 13 / PHP 8.3 (per FAQ #34 — keep existing Laravel stack)
- SQLite for prototype (production = PostgreSQL per JD)
- `firebase/php-jwt` — Keycloak-style HS256 JWT stub
- [`laravel/ai`](https://laravel.com/docs/13.x/ai-sdk) — AI Module endpoint

## Demonstrated capabilities

| Concern (JD §)                   | Endpoint                                  |
| -------------------------------- | ----------------------------------------- |
| Module Registry (F14)            | `GET/POST /api/v1/modules`                |
| Routing Metadata API → Kong      | `GET /api/v1/modules/{slug}/routing`      |
| Keycloak JWT introspection (F2)  | `POST /api/v1/auth/introspect`            |
| Demo token mint (Phase 1 only)   | `POST /api/v1/auth/token`                 |
| Audit log (F16)                  | `GET/POST /api/v1/audit`                  |
| Correlation-ID propagation (F11) | every request — header `X-Correlation-Id` |
| Health / Ready / Live (F45)      | `/health`, `/ready`, `/live`              |
| AI Module via Laravel AI SDK     | `POST /api/v1/ai/catalog/analyze`         |

## Not in this prototype (Phase 1+)

- PostgreSQL — swap `DB_CONNECTION=pgsql`
- Real Keycloak 24+ with RS256 + JWKS rotation
- Kong gateway, RabbitMQ event bus, Redis
- ACL adapter for legacy Passport / Sanctum / Session Guard / auth_token
- MySQL → PostgreSQL data migration (handled by another team per FAQ #8)
- Saga / Outbox for financial events

## Run locally

    docker build -t cc .
    docker run -p 8080:8080 cc
    open http://localhost:8080
