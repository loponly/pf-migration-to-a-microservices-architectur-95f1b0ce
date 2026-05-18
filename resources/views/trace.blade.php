<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Gateway Trace — JWT Validation + Correlation IDs (Story S14)</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen">
<div class="max-w-6xl mx-auto px-6 py-12">

  <header class="mb-10">
    <p class="text-emerald-400 text-sm uppercase tracking-wider mb-2">Gateway · Story S14 · F-Trace</p>
    <h1 class="text-4xl font-bold mb-3">Traced Request Demo</h1>
    <p class="text-slate-400 max-w-3xl">
      In production, every external request enters Kong. Kong validates the JWT
      (via the <code class="bg-slate-800 px-1 rounded text-emerald-300">jwt</code> plugin),
      assigns a unique <code class="bg-slate-800 px-1 rounded text-emerald-300">X-Correlation-Id</code>
      header (via the <code class="bg-slate-800 px-1 rounded text-emerald-300">correlation-id</code> plugin),
      and propagates that header to every downstream service. This page issues a
      JWT, then fires three chained API calls with the same Correlation-Id, and
      shows you the round-tripped header plus the audit-log trace for that ID.
    </p>
  </header>

  {{-- Step 1: Issue token + chain --}}
  <section class="mb-10 bg-slate-900 border border-slate-800 rounded-lg p-6">
    <h2 class="text-2xl font-semibold mb-4">Send Traced Request</h2>
    <form id="trace-form" class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
      <label class="block">
        <span class="text-xs uppercase tracking-wider text-slate-400">Realm</span>
        <select name="realm" class="mt-1 w-full bg-slate-800 border border-slate-700 rounded px-3 py-2 text-sm">
          <option value="customer">customer</option>
          <option value="vendor">vendor</option>
          <option value="admin">admin</option>
          <option value="delivery">delivery</option>
        </select>
      </label>
      <label class="block">
        <span class="text-xs uppercase tracking-wider text-slate-400">Subject (sub)</span>
        <input name="sub" value="demo-user" class="mt-1 w-full bg-slate-800 border border-slate-700 rounded px-3 py-2 text-sm font-mono">
      </label>
      <label class="block">
        <span class="text-xs uppercase tracking-wider text-slate-400">Correlation-Id (blank = generate)</span>
        <input name="cid" placeholder="auto-generated when empty" class="mt-1 w-full bg-slate-800 border border-slate-700 rounded px-3 py-2 text-sm font-mono">
      </label>
      <div class="md:col-span-3">
        <button type="submit" class="bg-emerald-600 hover:bg-emerald-500 text-white px-5 py-2 rounded text-sm font-semibold">
          Issue JWT and fire 3 chained calls
        </button>
      </div>
    </form>

    <div id="trace-out" class="hidden">
      <div class="mb-4">
        <h3 class="text-sm uppercase tracking-wider text-slate-400 mb-2">Correlation-Id in flight</h3>
        <code id="cid-display" class="block bg-slate-800 px-3 py-2 rounded font-mono text-emerald-300 text-sm break-all"></code>
      </div>
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
        <div class="bg-slate-800 rounded p-3">
          <p class="text-xs uppercase tracking-wider text-slate-400 mb-1">Call 1 · POST /auth/token</p>
          <pre id="call1" class="text-xs font-mono text-slate-300 whitespace-pre-wrap break-all"></pre>
        </div>
        <div class="bg-slate-800 rounded p-3">
          <p class="text-xs uppercase tracking-wider text-slate-400 mb-1">Call 2 · GET /trace/echo (auth)</p>
          <pre id="call2" class="text-xs font-mono text-slate-300 whitespace-pre-wrap break-all"></pre>
        </div>
        <div class="bg-slate-800 rounded p-3">
          <p class="text-xs uppercase tracking-wider text-slate-400 mb-1">Call 3 · POST /audit (system event)</p>
          <pre id="call3" class="text-xs font-mono text-slate-300 whitespace-pre-wrap break-all"></pre>
        </div>
      </div>
      <div>
        <h3 class="text-sm uppercase tracking-wider text-slate-400 mb-2">Audit Trail for this Correlation-Id</h3>
        <div id="audit-trail" class="bg-slate-800 rounded p-3 text-xs font-mono text-slate-300"></div>
      </div>
    </div>
  </section>

  {{-- Recent traces table --}}
  <section class="mb-12">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-2xl font-semibold">Recent Traces</h2>
      <button id="refresh-recent" class="text-sm text-emerald-400 hover:text-emerald-300">refresh</button>
    </div>
    <div id="recent-out" class="bg-slate-900 border border-slate-800 rounded-lg overflow-hidden">
      <p class="px-4 py-3 text-slate-500 text-sm">Loading…</p>
    </div>
  </section>

  <footer class="text-xs text-slate-600 border-t border-slate-800 pt-6">
    Correlation IDs are produced by the
    <code class="bg-slate-800 px-1 rounded">App\Http\Middleware\CorrelationId</code>
    middleware (Laravel) in this demo. In production the Kong
    <code class="bg-slate-800 px-1 rounded">correlation-id</code> plugin generates the
    header at the gateway and Laravel only honours / propagates it. See
    <code class="bg-slate-800 px-1 rounded">kong/kong.declarative.yml</code>.
  </footer>
</div>

<script>
const out = document.getElementById('trace-out');
const form = document.getElementById('trace-form');

function setText(id, obj) {
  document.getElementById(id).textContent = typeof obj === 'string' ? obj : JSON.stringify(obj, null, 2);
}

async function loadRecent() {
  const r = await fetch('/api/v1/trace/recent');
  const data = await r.json();
  const root = document.getElementById('recent-out');
  if (!data.traces || data.traces.length === 0) {
    root.innerHTML = '<p class="px-4 py-3 text-slate-500 text-sm">No traces yet — fire a request above.</p>';
    return;
  }
  const rows = data.traces.map(t => {
    const events = t.events.map(e =>
      '<li class="text-xs text-slate-400"><span class="text-amber-300 font-mono">' + e.event_type + '</span> · ' +
      '<span class="text-slate-500">' + (e.event_category || '') + '</span> · actor=<span class="text-sky-300">' + (e.actor || '?') + '</span></li>'
    ).join('');
    return '<tr class="border-t border-slate-800">' +
      '<td class="px-4 py-3 font-mono text-emerald-300 text-xs align-top break-all">' + t.correlation_id + '</td>' +
      '<td class="px-4 py-3 text-slate-300 text-sm align-top">' + t.event_count + '</td>' +
      '<td class="px-4 py-3 align-top"><ul class="space-y-1">' + events + '</ul></td>' +
      '</tr>';
  }).join('');
  root.innerHTML =
    '<table class="w-full text-sm">' +
      '<thead class="bg-slate-800 text-slate-300 uppercase text-xs tracking-wider">' +
        '<tr><th class="px-4 py-3 text-left">Correlation-Id</th>' +
        '<th class="px-4 py-3 text-left">Events</th>' +
        '<th class="px-4 py-3 text-left">Trail</th></tr>' +
      '</thead><tbody>' + rows + '</tbody></table>';
}

document.getElementById('refresh-recent').addEventListener('click', loadRecent);
loadRecent();

form.addEventListener('submit', async (ev) => {
  ev.preventDefault();
  out.classList.remove('hidden');
  const fd = new FormData(form);
  const realm = fd.get('realm');
  const sub = fd.get('sub');
  const cidInput = (fd.get('cid') || '').trim();
  const cid = cidInput || crypto.randomUUID();
  document.getElementById('cid-display').textContent = cid;
  setText('call1', '…');
  setText('call2', '…');
  setText('call3', '…');
  document.getElementById('audit-trail').textContent = '…';

  // Call 1: get JWT (Correlation-Id is honoured by middleware)
  const r1 = await fetch('/api/v1/auth/token', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-Correlation-Id': cid },
    body: JSON.stringify({ realm, sub }),
  });
  const d1 = await r1.json();
  setText('call1', { status: r1.status, correlation_id: r1.headers.get('X-Correlation-Id'), body: d1 });

  const token = d1.access_token;

  // Call 2: /trace/echo (authenticated)
  const r2 = await fetch('/api/v1/trace/echo', {
    headers: { 'Authorization': 'Bearer ' + token, 'X-Correlation-Id': cid },
  });
  const d2 = await r2.json();
  setText('call2', { status: r2.status, correlation_id: r2.headers.get('X-Correlation-Id'), body: d2 });

  // Call 3: post a system audit event
  const r3 = await fetch('/api/v1/audit', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-Correlation-Id': cid, 'Authorization': 'Bearer ' + token },
    body: JSON.stringify({ event_type: 'trace.demo.chain', event_category: 'system', actor: sub, resource_type: 'demo' }),
  });
  const d3 = await r3.json();
  setText('call3', { status: r3.status, correlation_id: r3.headers.get('X-Correlation-Id'), body: d3 });

  // Audit trail filter
  const rRecent = await fetch('/api/v1/trace/recent');
  const recent = await rRecent.json();
  const match = (recent.traces || []).find(t => t.correlation_id === cid);
  document.getElementById('audit-trail').textContent = match
    ? JSON.stringify(match, null, 2)
    : 'No audit entries found for this Correlation-Id yet.';

  loadRecent();
});
</script>
</body>
</html>
