<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>6amMart — Password Migration · Status Dashboard</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen">
<div class="max-w-4xl mx-auto px-6 py-12">

  <header class="mb-10">
    <p class="text-violet-400 text-sm uppercase tracking-wider mb-2">Keycloak Migration · Strangler Fig</p>
    <h1 class="text-4xl font-bold mb-3">Password Migration Dashboard</h1>
    <p class="text-slate-400 mb-2">
      Tracks in-place credential migration: legacy hashes (bcrypt, argon2id, sha1-legacy) are verified
      on first login and the user is issued a Keycloak-format JWT — no forced password reset.
    </p>
    <a href="/" class="text-sky-400 text-sm hover:underline">← Back to Central Core</a>
  </header>

  <!-- Status counts -->
  <section class="mb-8 bg-slate-900 rounded-lg p-6 border border-slate-800">
    <h2 class="text-xl font-semibold mb-4">Migration Progress</h2>
    <p class="text-slate-500 text-sm mb-4">Source: <code class="text-violet-300">GET /api/v1/migration/status</code></p>
    <div id="status-cards" class="grid grid-cols-3 gap-4 mb-6">
      <div class="bg-slate-800 rounded p-4 text-center">
        <div id="total" class="text-3xl font-bold text-white">—</div>
        <div class="text-slate-400 text-sm mt-1">Total Users</div>
      </div>
      <div class="bg-slate-800 rounded p-4 text-center">
        <div id="migrated" class="text-3xl font-bold text-green-400">—</div>
        <div class="text-slate-400 text-sm mt-1">Migrated</div>
      </div>
      <div class="bg-slate-800 rounded p-4 text-center">
        <div id="pending" class="text-3xl font-bold text-amber-400">—</div>
        <div class="text-slate-400 text-sm mt-1">Pending</div>
      </div>
    </div>
    <!-- Progress bar -->
    <div class="mb-2 flex justify-between text-xs text-slate-400">
      <span>Migration progress</span>
      <span id="pct-label">0%</span>
    </div>
    <div class="w-full bg-slate-700 rounded-full h-3">
      <div id="progress-bar" class="bg-violet-500 h-3 rounded-full transition-all" style="width:0%"></div>
    </div>

    <!-- Per-algo breakdown -->
    <div class="mt-6">
      <h3 class="text-sm font-semibold text-slate-300 mb-3">Per-Algorithm Breakdown</h3>
      <div id="algo-table" class="text-slate-500 text-sm">Loading…</div>
    </div>
  </section>

  <!-- Try migrate login form -->
  <section class="mb-8 bg-slate-900 rounded-lg p-6 border border-slate-800">
    <h2 class="text-xl font-semibold mb-2">Try Migration Login</h2>
    <p class="text-slate-400 text-sm mb-4">
      Submit existing credentials. On success a Keycloak-format JWT is returned and
      <code class="text-violet-300">migrated_to_keycloak_at</code> is recorded.
    </p>
    <form id="login-form" class="space-y-4 max-w-md">
      <div>
        <label class="block text-sm text-slate-300 mb-1">Email</label>
        <input id="email" type="email" placeholder="alice@6ammart.com"
               class="w-full bg-slate-800 border border-slate-700 rounded px-3 py-2 text-sm focus:outline-none focus:border-violet-500">
      </div>
      <div>
        <label class="block text-sm text-slate-300 mb-1">Password</label>
        <input id="password" type="password" placeholder="Password1!"
               class="w-full bg-slate-800 border border-slate-700 rounded px-3 py-2 text-sm focus:outline-none focus:border-violet-500">
      </div>
      <button type="submit"
              class="bg-violet-600 hover:bg-violet-500 text-white text-sm font-medium px-5 py-2 rounded transition-colors">
        Verify &amp; Migrate
      </button>
    </form>
    <div id="login-result" class="mt-4 hidden"></div>
  </section>

  <!-- Demo credentials -->
  <section class="bg-slate-900 rounded-lg p-6 border border-slate-800 mb-8">
    <h2 class="text-xl font-semibold mb-3">Demo Credentials</h2>
    <p class="text-slate-400 text-sm mb-4">10 seed users with mixed legacy hash algorithms:</p>
    <div class="overflow-x-auto">
      <table class="w-full text-sm text-left">
        <thead>
          <tr class="text-slate-400 border-b border-slate-700">
            <th class="py-2 pr-4">Email</th>
            <th class="py-2 pr-4">Password</th>
            <th class="py-2 pr-4">Algorithm</th>
            <th class="py-2">Realm</th>
          </tr>
        </thead>
        <tbody class="text-slate-300">
          <tr class="border-b border-slate-800"><td class="py-1.5 pr-4">alice@6ammart.com</td><td class="pr-4">Password1!</td><td class="pr-4"><span class="bg-blue-900 text-blue-300 text-xs px-1.5 py-0.5 rounded">bcrypt</span></td><td>admin</td></tr>
          <tr class="border-b border-slate-800"><td class="py-1.5 pr-4">bob@6ammart.com</td><td class="pr-4">Password2!</td><td class="pr-4"><span class="bg-blue-900 text-blue-300 text-xs px-1.5 py-0.5 rounded">bcrypt</span></td><td>vendor</td></tr>
          <tr class="border-b border-slate-800"><td class="py-1.5 pr-4">carol@6ammart.com</td><td class="pr-4">Password3!</td><td class="pr-4"><span class="bg-blue-900 text-blue-300 text-xs px-1.5 py-0.5 rounded">bcrypt</span></td><td>customer</td></tr>
          <tr class="border-b border-slate-800"><td class="py-1.5 pr-4">dave@6ammart.com</td><td class="pr-4">Password4!</td><td class="pr-4"><span class="bg-blue-900 text-blue-300 text-xs px-1.5 py-0.5 rounded">bcrypt</span></td><td>delivery</td></tr>
          <tr class="border-b border-slate-800"><td class="py-1.5 pr-4">eve@6ammart.com</td><td class="pr-4">Password5!</td><td class="pr-4"><span class="bg-emerald-900 text-emerald-300 text-xs px-1.5 py-0.5 rounded">argon2id</span></td><td>customer</td></tr>
          <tr class="border-b border-slate-800"><td class="py-1.5 pr-4">frank@6ammart.com</td><td class="pr-4">Password6!</td><td class="pr-4"><span class="bg-emerald-900 text-emerald-300 text-xs px-1.5 py-0.5 rounded">argon2id</span></td><td>vendor</td></tr>
          <tr class="border-b border-slate-800"><td class="py-1.5 pr-4">grace@6ammart.com</td><td class="pr-4">Password7!</td><td class="pr-4"><span class="bg-emerald-900 text-emerald-300 text-xs px-1.5 py-0.5 rounded">argon2id</span></td><td>admin</td></tr>
          <tr class="border-b border-slate-800"><td class="py-1.5 pr-4">hank@6ammart.com</td><td class="pr-4">Password8!</td><td class="pr-4"><span class="bg-emerald-900 text-emerald-300 text-xs px-1.5 py-0.5 rounded">argon2id</span></td><td>delivery</td></tr>
          <tr class="border-b border-slate-800"><td class="py-1.5 pr-4">iris@6ammart.com</td><td class="pr-4">Password9!</td><td class="pr-4"><span class="bg-red-900 text-red-300 text-xs px-1.5 py-0.5 rounded">sha1-legacy</span></td><td>customer</td></tr>
          <tr><td class="py-1.5 pr-4">jack@6ammart.com</td><td class="pr-4">Password10!</td><td class="pr-4"><span class="bg-red-900 text-red-300 text-xs px-1.5 py-0.5 rounded">sha1-legacy</span></td><td>customer</td></tr>
        </tbody>
      </table>
    </div>
  </section>

</div>

<script>
async function loadStatus() {
  try {
    const res = await fetch('/api/v1/migration/status');
    const d = await res.json();
    document.getElementById('total').textContent = d.total_users;
    document.getElementById('migrated').textContent = d.migrated;
    document.getElementById('pending').textContent = d.pending;
    document.getElementById('pct-label').textContent = d.migration_pct + '%';
    document.getElementById('progress-bar').style.width = d.migration_pct + '%';

    const algoHtml = d.per_algo.map(a => {
      const badge = a.algo === 'bcrypt'
        ? 'bg-blue-900 text-blue-300'
        : a.algo === 'argon2id'
          ? 'bg-emerald-900 text-emerald-300'
          : 'bg-red-900 text-red-300';
      return '<div class="flex items-center gap-4 py-2 border-b border-slate-800">' +
        '<span class="' + badge + ' text-xs px-1.5 py-0.5 rounded w-24 text-center">' + a.algo + '</span>' +
        '<span class="text-slate-300">Total: <strong>' + a.total + '</strong></span>' +
        '<span class="text-green-400">Migrated: <strong>' + a.migrated + '</strong></span>' +
        '<span class="text-amber-400">Pending: <strong>' + a.pending + '</strong></span>' +
        '</div>';
    }).join('');
    document.getElementById('algo-table').innerHTML = algoHtml || '<p class="text-slate-500">No users seeded yet.</p>';
  } catch (e) {
    document.getElementById('algo-table').textContent = 'Error loading status: ' + e.message;
  }
}

document.getElementById('login-form').addEventListener('submit', async function(e) {
  e.preventDefault();
  const email = document.getElementById('email').value;
  const password = document.getElementById('password').value;
  const resultEl = document.getElementById('login-result');
  resultEl.className = 'mt-4';
  resultEl.innerHTML = '<p class="text-slate-400 text-sm">Verifying…</p>';

  try {
    const res = await fetch('/api/v1/migration/password-verify', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({ email, password }),
    });
    const d = await res.json();

    if (d.success) {
      resultEl.innerHTML =
        '<div class="bg-green-950 border border-green-800 rounded p-4 text-sm">' +
        '<p class="text-green-300 font-semibold mb-2">Authentication succeeded — JWT issued</p>' +
        '<p class="text-slate-300">Realm: <code class="text-violet-300">' + d.realm + '</code></p>' +
        '<p class="text-slate-300">Migrated at: <code class="text-violet-300">' + d.migrated_to_keycloak_at + '</code></p>' +
        '<p class="text-slate-300 mt-1">First migration: <code class="text-violet-300">' + d.first_migration + '</code></p>' +
        '<details class="mt-3"><summary class="cursor-pointer text-slate-400 text-xs">Show JWT</summary>' +
        '<pre class="mt-2 text-xs text-slate-400 overflow-auto break-all whitespace-pre-wrap">' + d.access_token + '</pre></details>' +
        '</div>';
      loadStatus(); // refresh counts
    } else {
      resultEl.innerHTML =
        '<div class="bg-red-950 border border-red-800 rounded p-4 text-sm">' +
        '<p class="text-red-300 font-semibold">' + (d.message || d.error) + '</p>' +
        '</div>';
    }
  } catch (err) {
    resultEl.innerHTML = '<p class="text-red-400 text-sm">Request failed: ' + err.message + '</p>';
  }
});

loadStatus();
</script>
</body>
</html>
