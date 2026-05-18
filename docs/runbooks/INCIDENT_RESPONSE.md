# Incident Response Runbook

Audience: on-call engineers and incident commanders.
Goal: A single, actionable procedure for declaring, communicating, mitigating, and reviewing incidents on the 6amMart platform.

## 1. Severity matrix

| Severity | Customer impact                                          | Examples                                                    | Response SLA       |
| -------- | -------------------------------------------------------- | ----------------------------------------------------------- | ------------------ |
| SEV1     | Total outage or data loss                                | Checkout broken globally; database corruption; data leak    | Page within 5 min, mitigate within 30 min |
| SEV2     | Major degradation; subset of customers affected          | One module down; over 5 percent error rate; auth intermittent | Page within 15 min, mitigate within 2 h |
| SEV3     | Minor degradation; workaround available                  | Slow dashboard; one non-critical module degraded            | Acknowledge within 1 business hour        |
| SEV4     | No customer impact; internal-only                        | Failing nightly job; expiring cert more than 7 days out      | Address in next sprint                    |

## 2. Detection sources

- PagerDuty alerts from Cloud Monitoring (SLO burn, error rate, latency).
- Synthetic Playwright probes (checkout, login, browse).
- Manual reports via support-escalations channel.
- Aggregated module health: GET /api/v1/health/aggregate.

## 3. Escalation tree

```
On-call engineer (primary)
        |  (no ack in 15 min, or SEV1 declared)
        v
On-call engineer (secondary)
        |  (no ack in 10 min, or SEV1 still unresolved at 20 min)
        v
Engineering Manager  --->  Incident Commander appointed
        |
        v
SEV1 only: VP Engineering + CTO notified
```

The Incident Commander (IC) is appointed for every SEV1 and SEV2. The IC does not write code; they coordinate.

## 4. Step-by-step playbook

### Step 1 -- Acknowledge

- Page acknowledged in PagerDuty within SLA.
- Open the incident channel inc-YYYYMMDD-slug in Slack.
- Post the initial status using the template in section 5.

### Step 2 -- Assess severity

- Check GET /api/v1/health/aggregate -- how many modules are affected?
- Check Cloud Monitoring for the customer-facing error rate.
- Declare severity. Err on the side of higher severity; downgrades are easy.

### Step 3 -- Stabilize

Pick the fastest reversible action first. Mitigation, not root cause, is the immediate goal.

| Symptom                              | First action                                                              | Runbook reference            |
| ------------------------------------ | ------------------------------------------------------------------------- | ---------------------------- |
| Latency spike after recent deploy    | Roll back the offending service to the prior revision                     | ROLLBACK.md section 1        |
| Database migration broke things      | Stop forward traffic; restore from PITR or run the explicit down migration | ROLLBACK.md section 2        |
| Kong returning 502 or 503            | Use gcloud run services update with the previous tag                       | GATEWAY_SETUP.md section 4   |
| Module stuck down on the registry    | Restart the Cloud Run revision; check heartbeat task logs                  | MODULE_REGISTRY.md section 5 |
| Stuck queue (DLX growing)            | Inspect events.dlx; replay or drain based on event type                    | EVENT_PAYLOAD.md section 4   |
| Keycloak login failures              | Check realm health; failover to backup Keycloak revision                   | KEYCLOAK_SETUP.md section 7  |

### Step 4 -- Verify

- /api/v1/health/aggregate returns 200 and all=ok.
- Synthetic Playwright probes pass.
- Error rate back below SLO threshold for 10 consecutive minutes.

### Step 5 -- Communicate

Status updates every 30 minutes for SEV1, every 60 minutes for SEV2, in the incident channel and the public status page.

### Step 6 -- Resolve

Declare resolved in PagerDuty. Schedule the post-mortem within 5 business days for SEV1 and SEV2.

## 5. Communication templates

### 5.1 Initial customer notice (status page)

> We are investigating reports of {symptom} affecting {scope}. Customers may experience {observable impact}. Our engineers are engaged; next update in 30 minutes.

### 5.2 Internal channel kickoff

> SEV{n} declared. IC: {name}. Symptom: {one line}. Suspected cause: {one line or unknown}. Mitigation in progress: {action}. Next sync: T+15.

### 5.3 Resolution notice

> The incident affecting {scope} is now resolved as of {time}. Root cause: {one line}. A post-mortem will be shared within 5 business days. Thank you for your patience.

## 6. Post-mortem

Required for every SEV1 and SEV2. Blameless. Template lives at docs/post-mortems/TEMPLATE.md. Must cover: timeline, contributing factors, customer impact, mitigation, action items with owners and dates.
