<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>6amMart — Keycloak Multi-Realm Auth</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen">
<div class="max-w-5xl mx-auto px-6 py-12">
  <header class="mb-10">
    <p class="text-emerald-400 text-sm uppercase tracking-wider mb-2">Keycloak 24+ · Multi-Realm</p>
    <h1 class="text-4xl font-bold mb-3">OIDC Realm Explorer</h1>
    <p class="text-slate-400">Select a realm and mint a demo JWT. In production each realm maps to a real Keycloak 24+ issuer.</p>
    <a href="/" class="text-sky-400 text-sm hover:underline mt-2 inline-block">← Back to Central Core</a>
  </header>

  <section class="mb-10 bg-slate-900 rounded-lg p-6 border border-slate-800">
    <h2 class="text-xl font-semibold mb-4">Supported Realms</h2>
    <div id="realms-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
      <div class="text-slate-500 text-sm">Loading realms…</div>
    </div>
  </section>

  <section class="bg-slate-900 rounded-lg p-6 border border-slate-800">
    <h2 class="text-xl font-semibold mb-4">Try Token Mint</h2>
    <form id="mint-form" class="space-y-4">
      <div>
        <label class="block text-sm text-slate-400 mb-1">Realm</label>
        <select id="realm-select" name="realm" class="w-full bg-slate-800 border border-slate-700 rounded px-3 py-2 text-slate-100 focus:outline-none focus:ring-2 focus:ring-emerald-500">
          <option value="admin">admin</option>
          <option value="vendor">vendor</option>
          <option value="customer" selected>customer</option>
          <option value="delivery">delivery</option>
          <option value="service-account">service-account</option>
        </select>
      </div>
      <div>
        <label class="block text-sm text-slate-400 mb-1">Subject (sub)</label>
        <input id="sub-input" type="text" value="demo-user" class="w-full bg-slate-800 border border-slate-700 rounded px-3 py-2 text-slate-100 focus:outline-none focus:ring-2 focus:ring-emerald-500">
      </div>
      <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-6 py-2 rounded transition">
        Mint Token
      </button>
    </form>

    <div id="mint-result" class="mt-6 hidden">
      <h3 class="text-sm font-semibold text-slate-400 mb-2">Response</h3>
      <pre id="mint-json" class="bg-slate-800 rounded p-4 text-xs overflow-x-auto text-emerald-300 whitespace-pre-wrap"></pre>

      <div class="mt-4">
        <h3 class="text-sm font-semibold text-slate-400 mb-2">Introspect Token</h3>
        <button id="introspect-btn" class="bg-sky-700 hover:bg-sky-600 text-white text-sm px-4 py-2 rounded transition">
          Validate via /api/v1/auth/introspect
        </button>
        <pre id="introspect-json" class="mt-3 bg-slate-800 rounded p-4 text-xs overflow-x-auto text-sky-300 whitespace-pre-wrap hidden"></pre>
      </div>
    </div>

    <div id="mint-error" class="mt-4 hidden bg-red-900/30 border border-red-700 rounded p-4 text-red-400 text-sm"></div>
  </section>
</div>

<script>
let mintedToken = null;

async function loadRealms() {
  try {
    const res = await fetch('/api/v1/auth/realms');
    const data = await res.json();
    const grid = document.getElementById('realms-grid');
    grid.innerHTML = '';
    const colors = {
      admin: 'border-rose-700 text-rose-400',
      vendor: 'border-amber-700 text-amber-400',
      customer: 'border-emerald-700 text-emerald-400',
      delivery: 'border-sky-700 text-sky-400',
      'service-account': 'border-violet-700 text-violet-400',
    };
    data.realms.forEach(function(r) {
      const colorClass = colors[r.realm] || 'border-slate-700 text-slate-400';
      const el = document.createElement('div');
      el.className = 'bg-slate-800 border ' + colorClass.split(' ')[0] + ' rounded-lg p-4';
      el.innerHTML =
        '<p class="font-mono font-semibold ' + colorClass.split(' ')[1] + ' mb-1">' + r.realm + '</p>' +
        '<p class="text-xs text-slate-400 mb-2">' + r.description + '</p>' +
        '<p class="text-xs text-slate-500">Roles: ' + r.default_roles.join(', ') + '</p>' +
        '<p class="text-xs text-slate-600 mt-1">Scopes: ' + r.scopes.slice(0, 3).join(', ') + (r.scopes.length > 3 ? '…' : '') + '</p>';
      grid.appendChild(el);
    });
  } catch (e) {
    document.getElementById('realms-grid').innerHTML = '<p class="text-red-400 text-sm">Failed to load realms: ' + e.message + '</p>';
  }
}

document.getElementById('mint-form').addEventListener('submit', async function(e) {
  e.preventDefault();
  const realm = document.getElementById('realm-select').value;
  const sub = document.getElementById('sub-input').value;
  const resultEl = document.getElementById('mint-result');
  const errorEl = document.getElementById('mint-error');
  const jsonEl = document.getElementById('mint-json');
  const introspectJsonEl = document.getElementById('introspect-json');

  resultEl.classList.add('hidden');
  errorEl.classList.add('hidden');
  introspectJsonEl.classList.add('hidden');
  mintedToken = null;

  try {
    const res = await fetch('/api/v1/auth/token', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({ realm: realm, sub: sub }),
    });
    const data = await res.json();
    if (!res.ok) {
      errorEl.textContent = 'Error ' + res.status + ': ' + JSON.stringify(data, null, 2);
      errorEl.classList.remove('hidden');
      return;
    }
    mintedToken = data.access_token;
    jsonEl.textContent = JSON.stringify(data, null, 2);
    resultEl.classList.remove('hidden');
  } catch (err) {
    errorEl.textContent = 'Network error: ' + err.message;
    errorEl.classList.remove('hidden');
  }
});

document.getElementById('introspect-btn').addEventListener('click', async function() {
  if (!mintedToken) return;
  const introspectJsonEl = document.getElementById('introspect-json');
  try {
    const res = await fetch('/api/v1/auth/introspect', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({ token: mintedToken }),
    });
    const data = await res.json();
    introspectJsonEl.textContent = JSON.stringify(data, null, 2);
    introspectJsonEl.classList.remove('hidden');
  } catch (err) {
    introspectJsonEl.textContent = 'Error: ' + err.message;
    introspectJsonEl.classList.remove('hidden');
  }
});

loadRealms();
</script>
</body>
</html>
