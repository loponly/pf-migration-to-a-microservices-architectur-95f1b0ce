<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>6amMart Central Core — Strangler Fig PoC</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen">
<div class="max-w-4xl mx-auto px-6 py-12">
  <header class="mb-10">
    <p class="text-emerald-400 text-sm uppercase tracking-wider mb-2">Prototype · Phase 0</p>
    <h1 class="text-4xl font-bold mb-3">6amMart Central Core</h1>
    <p class="text-slate-400">Strangler Fig migration · Laravel 11 · Keycloak-style JWT introspection · Module Registry · Audit log · Correlation-ID propagation</p>
  </header>

  <section class="mb-10 bg-slate-900 rounded-lg p-6 border border-slate-800">
    <h2 class="text-xl font-semibold mb-4">Live endpoints</h2>
    <ul class="space-y-2 text-sm font-mono">
      <li><span class="text-emerald-400">GET </span> <a class="text-sky-300 hover:underline" href="/health">/health</a></li>
      <li><span class="text-emerald-400">GET </span> <a class="text-sky-300 hover:underline" href="/environments">/environments</a> — Docker Compose multi-env comparison</li>
      <li><span class="text-emerald-400">GET </span> <a class="text-sky-300 hover:underline" href="/api/v1/environments">/api/v1/environments</a> — JSON: Dev, Staging, Production config</li>
      <li><span class="text-emerald-400">GET </span> <a class="text-sky-300 hover:underline" href="/api/v1/modules">/api/v1/modules</a></li>
      <li><span class="text-emerald-400">GET </span> <a class="text-sky-300 hover:underline" href="/api/v1/modules/ai/routing">/api/v1/modules/ai/routing</a></li>
      <li><span class="text-emerald-400">GET </span> <a class="text-sky-300 hover:underline" href="/api/v1/audit">/api/v1/audit</a></li>
      <li><span class="text-amber-400">POST</span> <span class="text-slate-300">/api/v1/auth/token</span> — mint a demo JWT</li>
      <li><span class="text-amber-400">POST</span> <span class="text-slate-300">/api/v1/auth/introspect</span> — validate JWT, return claims</li>
      <li><span class="text-amber-400">POST</span> <span class="text-slate-300">/api/v1/modules</span> — register new module (writes audit log)</li>
      <li><span class="text-amber-400">POST</span> <span class="text-slate-300">/api/v1/ai/catalog/analyze</span> — Laravel AI SDK · structured catalog analysis</li>
    </ul>
  </section>

  <section class="mb-10 bg-slate-900 rounded-lg p-6 border border-slate-800">
    <h2 class="text-xl font-semibold mb-4">Try the auth handshake</h2>
    <pre class="bg-slate-950 p-4 rounded text-xs overflow-x-auto text-slate-300">
# 1. Get a demo token
curl -s -X POST $URL/api/v1/auth/token \
  -H 'Content-Type: application/json' \
  -d '{"sub":"vendor-42","realm":"vendor","roles":["vendor.manage"]}'

# 2. Introspect it (Correlation-Id round-trips in response header)
curl -s -X POST $URL/api/v1/auth/introspect \
  -H 'X-Correlation-Id: trace-001' \
  -H 'Content-Type: application/json' \
  -d '{"token":"&lt;paste access_token&gt;"}'</pre>
  </section>

  <section class="text-sm text-slate-500">
    <p>This is the Core <em>plumbing</em> only. Production replaces SQLite with PostgreSQL,
       the stub HS256 signer with Keycloak 24+ multi-realm RS256, and runs behind Kong with
       per-module circuit breakers per FAQ #21.</p>
  </section>
</div>
</body>
</html>
