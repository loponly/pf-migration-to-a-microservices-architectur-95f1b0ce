# API Gateway (Kong) Setup Runbook

Audience: platform operators bringing up or maintaining the Kong API gateway.
Goal: Run Kong in db-less mode loading declarative configuration from kong/kong.yaml, with the plugin chain ordered correctly and a documented certificate rotation procedure.

Kong sits between external clients and the microservices. All public traffic is mediated by Kong; internal service-to-service calls bypass Kong and use mTLS inside the VPC.

## 1. db-less mode and declarative config

Kong loads kong/kong.yaml at startup. No Postgres is required.

```
_format_version: "3.0"
_transform: true

services:
  - name: central-core
    url: http://central-core:8080
    routes:
      - name: central-core
        paths: ["/api"]
    plugins:
      - name: jwt
      - name: rate-limiting
        config: { minute: 600, policy: local }
      - name: correlation-id
      - name: prometheus

  - name: module-products
    url: http://module-products:8080
    routes:
      - name: module-products
        paths: ["/api/v1/products"]
    plugins:
      - name: jwt
      - name: rate-limiting
        config: { minute: 600, policy: local }
      - name: correlation-id
```

## 2. Plugin order (critical)

Kong applies plugins in a fixed phase order; the operator must not reorder them inside the plugins list without understanding the consequences:

1. correlation-id -- assigns a UUID per request, forwarded as X-Correlation-ID. Must run first so all downstream plugins log against the same ID.
2. jwt -- validates the Keycloak-issued bearer token. Rejected requests return 401 before any other plugin runs.
3. rate-limiting -- per-consumer counters. Runs after auth so anonymous traffic is bucketed separately.
4. prometheus -- emits metrics last so it captures the final status code.

Adding a new plugin: place it in the chain at the priority phase Kong assigns it (see https://docs.konghq.com/hub/). Document the choice in the route PR description.

## 3. Load the config

```
# Dev: file is mounted into the container.
docker compose restart kong

# Cloud Run: bake the config into the image.
gcloud run deploy kong-gateway \
    --image=europe-west1-docker.pkg.dev/6ammart-prod/services/kong:$TAG \
    --region=europe-west1
```

Validate before deploy:

```
kong config parse kong/kong.yaml
```

Non-zero exit means a syntax or schema error -- abort the deploy.

## 4. Certificate rotation

Kong terminates TLS for the public listener. Certificates are issued by Let Encrypt via Google Certificate Manager and rotated automatically every 60 days.

Manual rotation (break-glass):

```
# 1. Upload new cert + key to Secret Manager.
gcloud secrets versions add kong-tls-cert --data-file=fullchain.pem
gcloud secrets versions add kong-tls-key  --data-file=privkey.pem

# 2. Roll the Kong revision -- secrets are pulled fresh at startup.
#    Use "gcloud run services replace" with a manifest that references the
#    latest secret versions for KONG_SSL_CERT and KONG_SSL_CERT_KEY.

# 3. Verify.
echo | openssl s_client -servername api.6ammart.com -connect api.6ammart.com:443 2>/dev/null | openssl x509 -noout -dates
```

Old revisions stay available for 15 minutes for fast rollback (see ROLLBACK.md).

## 5. Smoke test

```
curl -fsS https://api.6ammart.com/api -H "Authorization: Bearer $TOKEN" | jq .
curl -fsS https://api.6ammart.com/api/v1/products -H "Authorization: Bearer $TOKEN" | jq .[0]
```

Expected: both return 200; correlation IDs visible in response headers (X-Kong-Request-Id).
