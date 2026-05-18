# Production Deployment Runbook

Audience: release engineers performing a production release.
Goal: Zero-downtime promotion of a previously-validated staging build into production with full audit trail and secret rotation discipline.

Production deploys MUST originate from a tagged release (vX.Y.Z) that has spent at least 24 hours green in staging.

## 1. Approval gates (manual)

| Gate                        | Owner            | Evidence                          |
| --------------------------- | ---------------- | --------------------------------- |
| Change Advisory Board ack   | Engineering Lead | CAB ticket number                 |
| Staging soak 24h            | SRE on-call      | Grafana dashboard link            |
| Database migration reviewed | DBA              | DDL diff in PR description        |
| Security sign-off           | SecOps           | Penetration test report link      |

Without all four, abort.

## 2. Secret management

All production secrets live in Google Secret Manager under project 6ammart-prod:

- keycloak-admin-password
- kong-admin-jwt-secret
- rabbitmq-password
- database-url
- jwt-signing-key

Cloud Run services consume secrets via flag "--set-secrets=NAME=secret-name:latest". NEVER put production secrets in .env, Git, or Slack.

Rotate every 90 days using "gcloud secrets versions add" for the new payload, then redeploy the Cloud Run service so it picks up the new secret reference.

## 3. Deploy procedure

```
TAG=v1.4.7
git tag -l "$TAG"
gh workflow run deploy-production.yml -f tag=$TAG
gh run watch
```

The workflow uses the same logic as staging plus:

- Canary at 5 percent traffic for 10 minutes before 100 percent.
- Cloud Monitoring SLO alerts gate the canary to 100 percent promotion.
- A deployment.created row is written with environment=production.

## 4. Database migrations

Migrations run as a one-shot Cloud Run Job BEFORE the service traffic flip:

```
gcloud run jobs execute db-migrate --region=europe-west1 --wait
```

Forward-only migrations only. Schema-breaking changes must be rolled out via the expand-contract pattern documented in ROLLBACK.md section 2.

## 5. Rollback

See ROLLBACK.md. The on-call operator has standing authority to roll back without further approval.

## 6. Post-deploy

- [ ] Verify /api/v1/health/aggregate returns 200.
- [ ] Confirm synthetic checkout PASS in production Playwright project.
- [ ] Post in channel release-prod with the deployment URL and tag.
- [ ] Archive the CAB ticket.
