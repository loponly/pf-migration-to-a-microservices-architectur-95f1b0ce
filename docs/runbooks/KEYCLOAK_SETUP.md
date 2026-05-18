# Keycloak Setup Runbook

Audience: platform operators configuring or recovering the identity provider.
Goal: Bring Keycloak 24+ online with the five realms required by the 6amMart platform, importable from keycloak/realms/*.json.

## 1. Realms

| Realm slug         | Purpose                                                 |
| ------------------ | ------------------------------------------------------- |
| admin              | Platform administrators, full control                   |
| vendor             | Marketplace vendors managing their stores               |
| customer           | End customers placing orders                            |
| delivery           | Delivery personnel managing fulfillment                 |
| service-account    | Machine-to-machine internal service clients             |

Realm JSON exports live in keycloak/realms/{admin,vendor,customer,delivery,service-account}.json.

## 2. Install Keycloak 24

Production runs Keycloak on Cloud Run with a managed Postgres backing store. Local dev uses the container from docker-compose.dev.yml.

```
keycloak:
  image: quay.io/keycloak/keycloak:24.0
  command: ["start-dev", "--import-realm"]
  environment:
    KEYCLOAK_ADMIN: admin
    KEYCLOAK_ADMIN_PASSWORD: admin
  volumes:
    - ./keycloak/realms:/opt/keycloak/data/import:ro
  ports:
    - "8081:8080"
```

--import-realm reads every JSON file in /opt/keycloak/data/import at startup.

## 3. Client configuration

Each realm provides one or more confidential OIDC clients. Standard client central-core is configured per realm:

| Field                 | Value                                             |
| --------------------- | ------------------------------------------------- |
| Client ID             | central-core                                      |
| Access type           | confidential                                      |
| Valid redirect URIs   | https://app.6ammart.com/* , http://localhost:8080/* |
| Web origins           | + (use Valid redirect URIs)                       |
| Service accounts      | enabled (machine clients only)                    |
| Standard flow         | enabled                                           |
| Direct access grants  | enabled (testing only -- disable in production)   |

Client secrets are stored in Google Secret Manager (keycloak-client-secret-realm) and injected into Cloud Run via the secrets flag.

## 4. Import or re-import a realm

```
docker compose exec keycloak \
    /opt/keycloak/bin/kc.sh import \
    --file /opt/keycloak/data/import/vendor.json \
    --override true
```

--override true replaces an existing realm; omit to refuse on conflict.

## 5. Export the current realm (for backup)

```
docker compose exec keycloak \
    /opt/keycloak/bin/kc.sh export \
    --dir /opt/keycloak/data/export \
    --realm vendor \
    --users realm_file
```

Commit the resulting JSON back into keycloak/realms/.

## 6. Verification

```
curl -fsS http://localhost:8081/realms/vendor/.well-known/openid-configuration | jq .issuer
# Expected: http://localhost:8081/realms/vendor

curl -fsS http://localhost:8080/api/v1/auth/realms | jq '.realms | length'
# Expected: 5
```

## 7. Common failures

| Symptom                                 | Cause                                          | Fix                                              |
| --------------------------------------- | ---------------------------------------------- | ------------------------------------------------ |
| Realm import skipped at boot            | Realm already exists                           | Use kc.sh import --override true                 |
| invalid_grant on M2M client             | Service accounts not enabled                   | Enable in client settings                        |
| Token rejected at Kong                  | iss mismatch between issuer URL and Kong config | Align KEYCLOAK_URL env var across services       |
