<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Central Core — Service Accounts (Client Credentials)</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen">
<div class="max-w-6xl mx-auto px-6 py-12">
  <header class="mb-10">
    <p class="text-emerald-400 text-sm uppercase tracking-wider mb-2">Service-to-Service · OAuth2 Client Credentials</p>
    <h1 class="text-4xl font-bold mb-3">Service Accounts</h1>
    <p class="text-slate-400">Seven machine-to-machine accounts, one per active module. Each mints a short-lived JWT (aud: <code class="text-emerald-300">central-core</code>) scoped to its allowed capabilities.</p>
    <a href="/" class="text-sky-400 text-sm hover:underline mt-2 inline-block">← Back to Central Core</a>
  </header>

  <section class="mb-10 bg-slate-900 rounded-lg p-6 border border-slate-800">
    <h2 class="text-xl font-semibold mb-4">Registered Service Accounts ({{ $accounts->count() }})</h2>
    <div class="overflow-x-auto">
      <table class="min-w-full text-sm">
        <thead class="text-slate-400 border-b border-slate-800">
          <tr>
            <th class="text-left px-3 py-2">client_id</th>
            <th class="text-left px-3 py-2">owner_module</th>
            <th class="text-left px-3 py-2">scopes</th>
            <th class="text-left px-3 py-2">active</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
          @foreach ($accounts as $a)
          <tr>
            <td class="px-3 py-2 font-mono text-emerald-300">{{ $a->client_id }}</td>
            <td class="px-3 py-2 text-slate-200">{{ $a->owner_module }}</td>
            <td class="px-3 py-2 text-slate-400">
              <div class="flex flex-wrap gap-1">
                @foreach ((array) $a->scopes as $s)
                  <span class="bg-slate-800 text-emerald-300 text-xs px-2 py-0.5 rounded">{{ $s }}</span>
                @endforeach
              </div>
            </td>
            <td class="px-3 py-2">{{ $a->is_active ? '✅' : '⛔' }}</td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <p class="text-xs text-slate-500 mt-3">Demo secret convention: <code class="text-emerald-300">&lt;client_id&gt;-secret</code> (e.g. <code>ai-svc-secret</code>). <strong>client_secret_hash never leaves the server.</strong></p>
  </section>

  <section class="bg-slate-900 rounded-lg p-6 border border-slate-800">
    <h2 class="text-xl font-semibold mb-4">Try Client Credentials Flow</h2>
    <form id="cc-form" class="grid grid-cols-1 md:grid-cols-3 gap-4">
      <div>
        <label class="block text-sm text-slate-400 mb-1">client_id</label>
        <select id="cid" class="w-full bg-slate-800 border border-slate-700 rounded px-3 py-2 text-slate-100">
          @foreach ($accounts as $a)
            <option value="{{ $a->client_id }}">{{ $a->client_id }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <label class="block text-sm text-slate-400 mb-1">client_secret</label>
        <input id="csec" type="text" value="ai-svc-secret" class="w-full bg-slate-800 border border-slate-700 rounded px-3 py-2 text-slate-100">
      </div>
      <div>
        <label class="block text-sm text-slate-400 mb-1">scope (space-separated, optional)</label>
        <input id="cscope" type="text" placeholder="internal:all" class="w-full bg-slate-800 border border-slate-700 rounded px-3 py-2 text-slate-100">
      </div>
      <div class="md:col-span-3 flex gap-3">
        <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-6 py-2 rounded">Mint Token</button>
        <button type="button" id="verify-btn" class="bg-sky-600 hover:bg-sky-700 text-white font-semibold px-6 py-2 rounded">Verify Required Scope</button>
        <input id="req-scope" type="text" placeholder="required_scope (e.g. internal:all)" class="flex-1 bg-slate-800 border border-slate-700 rounded px-3 py-2 text-slate-100">
      </div>
    </form>

    <div class="mt-6">
      <h3 class="text-sm font-semibold text-slate-400 mb-2">Response</h3>
      <pre id="cc-out" class="bg-slate-800 rounded p-4 text-xs overflow-x-auto text-emerald-300 whitespace-pre-wrap">(no request yet)</pre>
    </div>
  </section>
</div>

<script>
let lastToken = null;
const out = document.getElementById('cc-out');

document.getElementById('cc-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const body = {
    client_id:     document.getElementById('cid').value,
    client_secret: document.getElementById('csec').value,
    scope:         document.getElementById('cscope').value,
  };
  const r = await fetch('/api/v1/auth/client-credentials', {
    method: 'POST',
    headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
    body: JSON.stringify(body),
  });
  const j = await r.json();
  if (j.access_token) lastToken = j.access_token;
  out.textContent = JSON.stringify(j, null, 2);
});

document.getElementById('verify-btn').addEventListener('click', async () => {
  if (!lastToken) { out.textContent = 'Mint a token first.'; return; }
  const body = {
    token:          lastToken,
    required_scope: document.getElementById('req-scope').value || 'internal:all',
  };
  const r = await fetch('/api/v1/auth/verify-scoped', {
    method: 'POST',
    headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
    body: JSON.stringify(body),
  });
  const j = await r.json();
  out.textContent = JSON.stringify(j, null, 2);
});
</script>
</body>
</html>
