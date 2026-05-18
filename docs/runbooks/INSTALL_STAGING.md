# Staging Deployment Runbook

Audience: release engineers promoting a green PR build to the staging environment.
Goal: A reproducible, audit-logged deploy of `central-core` and all module-* services to staging from GitHub Actions.

Staging mirrors production topology but runs on smaller Cloud Run revisions and a non-prod Keycloak realm.

## 1. Pre-flight

- Confirm the target commit SHA passes CI (unit + integration green on `main`).
- Confirm `infra/staging.tfvars` reflects the desired image tag.
- Confirm the on-call channel (#release-staging) is staffed.

## 2. Trigger the deploy workflow

The `.github/workflows/deploy-staging.yml` workflow is dispatched manually:

```bash
gh workflow run deploy-staging.yml -f commit_sha=<sha> -f tag=staging-<yyyymmdd>-<short-sha>
```

The workflow performs, in order:

1. Build and push the `central-core` image to Artifact Registry.
2. Build and push each `module-*` image in parallel.
3. `gcloud run deploy central-core --image=... --tag=staging-...` for every service.
4. POST a `deployment.created` audit log row to `central-core` via `/api/v1/deployments`.
5. Smoke test: hit `/health`, `/ready`, and `/api/v1/health/aggregate` -- abort and roll back on any non-200.

## 3. Promotion gates

- Smoke tests pass within 90 seconds of revision becoming Ready.
- Aggregate health endpoint returns `all=ok` for the 7 registered modules.
- Latency P95 over the next 5 minutes stays under 750 ms (Cloud Monitoring alert).

If any gate fails the workflow automatically calls `POST /api/v1/deployments/{id}/rollback` -- see `ROLLBACK.md`.

## 4. Manual deploy (break-glass)

If GitHub Actions is unavailable, deploy from a workstation with the `release-engineer` role:

```bash
gcloud auth login
gcloud config set project 6ammart-staging
gcloud run deploy central-core \
    --image=europe-west1-docker.pkg.dev/6ammart-staging/services/central-core:<tag> \
    --region=europe-west1 \
    --platform=managed \
    --allow-unauthenticated
```

Record the manual deploy in `/api/v1/deployments` with `actor=<email>` and `notes="break-glass: <reason>"`.

## 5. Post-deploy checklist

- [ ] All 7 module dashboards green at `/registry`.
- [ ] `/api/v1/health/aggregate` returns 200.
- [ ] Synthetic checkout test (Playwright suite) passes.
- [ ] Release notes appended to `#release-staging`.
