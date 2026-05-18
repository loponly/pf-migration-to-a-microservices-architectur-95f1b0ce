<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>6amMart — ACL Transition · Dual-Validation Window</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen">
<div class="max-w-5xl mx-auto px-6 py-12">

  <header class="mb-10">
    <p class="text-amber-400 text-sm uppercase tracking-wider mb-2">ACL Adapter · Dual-Validation Window</p>
    <h1 class="text-4xl font-bold mb-3">Legacy Token Bridge</h1>
    <p class="text-slate-400 mb-2">
      During the Strangler Fig migration, the ACL Adapter accepts legacy Laravel Passport, Sanctum,
      Session Guard, and custom <code class="bg-slate-800 px-1 rounded text-amber-300">auth_token</code>
      credentials alongside Keycloak OIDC tokens. Both paths are active simultaneously (dual-validation).
    </p>
    <a href="/" class="text-sky-400 text-sm hover:underline">← Back to Central Core</a>
  </header>

  <!-- Strategy table -->
  <section class="mb-10 bg-slate-900 rounded-lg p-6 border border-slate-800">
    <h2 class="text-xl font-semibold mb-1">Supported Legacy Strategies</h2>
    <p class="text-slate-500 text-sm mb-4">Source: <code class="text-amber-300">GET /api/v1/acl/strategies</code></p>
    <div id="strategies-wrap">
      <div class="text-slate-500 text-sm">Loading strategies…</div>
    </div>
  </section>

  <!-- Dual-validation explainer -->
  <section class="mb-10 bg-slate-900 rounded-lg p-6 border border-slate-800">
    <h2 class="text-xl font-semibold mb-4">How Dual-Validation Works</h2>
    <ol class="list-decimal list-inside space-y-3 text-slate-300 text-sm">
      <li>
        <strong>Client presents legacy token</strong> — Passport OAuth2, Sanctum API token,
        Session cookie, or a raw <code class="bg-slate-800 px-1 rounded text-amber-300">auth_token</code>.
      </li>
      <li>
        <strong>ACL Adapter validates</strong> — verifies token structure against the originating
        guard (stub: length ≥ 8). In production, each <code class="bg-slate-800 px-1 rounded">legacy_type</code>
        resolver queries the original user store.
      </li>
      <li>
        <strong>Subject derived</strong> — a deterministic <code class="bg-slate-800 px-1 rounded text-amber-300">sub</code>
        is computed from the token so downstream services receive a stable identity.
      </li>
      <li>
        <strong>OIDC token issued</strong> — the adapter returns a Keycloak-format JWT from the
        <code class="bg-slate-800 px-1 rounded">legacy-bridge</code> realm.
        This token is accepted by any service that validates against the OIDC issuer.
      </li>
      <li>
        <strong>Audit logged</strong> — every exchange is written to the audit log with
        <code class="bg-slate-800 px-1 rounded">event_type=acl.exchange</code> and
        <code class="bg-slate-800 px-1 rounded">event_category=identity</code>.
      </li>
    </ol>
    <div class="mt-4 bg-amber-950 border border-amber-800 rounded p-4 text-amber-300 text-sm">
      <strong>End-of-life:</strong> All legacy strategies are scheduled for deprecation 90 days from
      deployment. Clients must migrate to direct Keycloak OIDC before <code id="eol-date">…</code>.
    </div>
  </section>

  <!-- Try Exchange form -->
  <section class="bg-slate-900 rounded-lg p-6 border border-slate-800">
    <h2 class="text-xl font-semibold mb-1">Try Token Exchange</h2>
    <p class="text-slate-500 text-sm mb-4">Posts to <code class="text-amber-300">POST /api/v1/acl/exchange</code></p>
    <form id="exchange-form" class="space-y-4">
      <div>
        <label class="block text-sm text-slate-400 mb-1">Legacy Type</label>
        <select id="legacy-type" name="legacy_type"
          class="w-full bg-slate-800 border border-slate-700 rounded px-3 py-2 text-slate-100 focus:outline-none focus:ring-2 focus:ring-amber-500">
          <option value="passport">passport</option>
          <option value="sanctum">sanctum</option>
          <option value="session">session</option>
          <option value="auth_token">auth_token</option>
        </select>
      </div>
      <div>
        <label class="block text-sm text-slate-400 mb-1">Legacy Token (min 8 chars)</label>
        <input id="legacy-token" type="text" value="demo-passport-token-12345"
          class="w-full bg-slate-800 border border-slate-700 rounded px-3 py-2 text-slate-100 focus:outline-none focus:ring-2 focus:ring-amber-500">
      </div>
      <button type="submit"
        class="bg-amber-600 hover:bg-amber-700 text-white font-semibold px-6 py-2 rounded transition">
        Exchange Token
      </button>
    </form>

    <div id="exchange-result" class="mt-6 hidden">
      <h3 class="text-sm font-semibold text-slate-400 mb-2">Response</h3>
      <pre id="exchange-json"
        class="bg-slate-800 rounded p-4 text-xs overflow-x-auto text-amber-300 whitespace-pre-wrap"></pre>
    </div>
    <div id="exchange-error" class="mt-4 hidden text-red-400 text-sm"></div>
  </section>

</div>

<script>
(async () => {
  // Load strategies
  try {
    const res  = await fetch('/api/v1/acl/strategies');
    const data = await res.json();
    const wrap = document.getElementById('strategies-wrap');
    if (data.strategies && data.strategies.length) {
      const eol = data.strategies[0].end_of_life_at;
      const eolEl = document.getElementById('eol-date');
      if (eolEl) eolEl.textContent = eol;

      const rows = data.strategies.map(s => `
        <tr class="border-b border-slate-800">
          <td class="py-2 pr-4 font-mono text-amber-300">${s.legacy_type}</td>
          <td class="py-2 pr-4"><span class="bg-emerald-900 text-emerald-300 text-xs px-2 py-0.5 rounded">${s.migration_status}</span></td>
          <td class="py-2 pr-4 text-slate-400 text-xs">${s.end_of_life_at}</td>
          <td class="py-2 text-slate-500 text-xs">${s.note}</td>
        </tr>`).join('');

      wrap.innerHTML = `
        <table class="w-full text-sm">
          <thead>
            <tr class="text-slate-500 text-xs uppercase border-b border-slate-700">
              <th class="text-left py-2 pr-4">Type</th>
              <th class="text-left py-2 pr-4">Status</th>
              <th class="text-left py-2 pr-4">End of Life</th>
              <th class="text-left py-2">Note</th>
            </tr>
          </thead>
          <tbody>${rows}</tbody>
        </table>`;
    }
  } catch (e) {
    document.getElementById('strategies-wrap').textContent = 'Failed to load strategies: ' + e.message;
  }

  // Exchange form
  document.getElementById('exchange-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const resultEl = document.getElementById('exchange-result');
    const jsonEl   = document.getElementById('exchange-json');
    const errEl    = document.getElementById('exchange-error');
    resultEl.classList.add('hidden');
    errEl.classList.add('hidden');

    const body = JSON.stringify({
      legacy_token: document.getElementById('legacy-token').value,
      legacy_type:  document.getElementById('legacy-type').value,
    });

    try {
      const res  = await fetch('/api/v1/acl/exchange', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '' },
        body,
      });
      const data = await res.json();
      jsonEl.textContent = JSON.stringify(data, null, 2);
      resultEl.classList.remove('hidden');
    } catch (err) {
      errEl.textContent = 'Request failed: ' + err.message;
      errEl.classList.remove('hidden');
    }
  });
})();
</script>
</body>
</html>
