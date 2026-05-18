<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>6amMart — Cache &amp; Session (Story S17)</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen">
<div class="max-w-5xl mx-auto px-6 py-12">

  <header class="mb-10">
    <p class="text-emerald-400 text-sm uppercase tracking-wider mb-2">Story S17 · Cache &amp; Session</p>
    <h1 class="text-4xl font-bold mb-3">Redis-Shaped CacheBackend</h1>
    <p class="text-slate-400 mb-2">
      Phase Zero ships a file-backed adapter that mimics the Redis API
      (<code class="bg-slate-800 px-1 rounded text-emerald-300">get / set / incr / expire</code>).
      Phase 1 swap: set <code class="bg-slate-800 px-1 rounded text-emerald-300">CACHE_STORE=redis</code>
      and <code class="bg-slate-800 px-1 rounded text-emerald-300">SESSION_DRIVER=redis</code>. Zero code changes.
    </p>
    <a href="/" class="text-sky-400 text-sm hover:underline">← Back to Central Core</a>
  </header>

  <section class="mb-10 bg-slate-900 rounded-lg p-6 border border-slate-800">
    <h2 class="text-xl font-semibold mb-1">Live Stats</h2>
    <p class="text-slate-500 text-sm mb-4">Source: <code class="text-emerald-300">GET /api/v1/cache/stats</code></p>
    <div id="stats-wrap" class="text-slate-500 text-sm">Loading stats…</div>
  </section>

  <section class="mb-10 bg-slate-900 rounded-lg p-6 border border-slate-800">
    <h2 class="text-xl font-semibold mb-1">Stateless Session Demo</h2>
    <p class="text-slate-500 text-sm mb-4">Source: <code class="text-emerald-300">GET /api/v1/cache/session-demo</code></p>
    <button id="session-btn" class="bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-semibold px-4 py-2 rounded">
      Write &amp; read back
    </button>
    <pre id="session-out" class="mt-4 bg-slate-950 border border-slate-800 rounded p-4 text-emerald-200 text-xs overflow-x-auto">(click the button)</pre>
  </section>

  <section class="mb-10 bg-slate-900 rounded-lg p-6 border border-slate-800">
    <h2 class="text-xl font-semibold mb-1">Rate Limit Test</h2>
    <p class="text-slate-500 text-sm mb-4">
      Applied to <code class="text-emerald-300">POST /api/v1/auth/token</code>. Limit: 60 requests / 60s / client IP.
    </p>
    <button id="ratelimit-btn" class="bg-amber-600 hover:bg-amber-500 text-white text-sm font-semibold px-4 py-2 rounded">
      Fire 5 token requests
    </button>
    <pre id="ratelimit-out" class="mt-4 bg-slate-950 border border-slate-800 rounded p-4 text-amber-200 text-xs overflow-x-auto">(click the button)</pre>
  </section>
</div>

<script>
async function loadStats() {
  try {
    const r = await fetch('/api/v1/cache/stats');
    const j = await r.json();
    const wrap = document.getElementById('stats-wrap');
    wrap.innerHTML =
      '<div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">' +
      '<div><div class="text-slate-500">Driver</div><div class="text-emerald-300 font-mono">' + j.driver + '</div></div>' +
      '<div><div class="text-slate-500">Key count</div><div class="text-emerald-300 font-mono">' + j.key_count + '</div></div>' +
      '<div><div class="text-slate-500">Recent hits</div><div class="text-emerald-300 font-mono">' + j.recent_hits + '</div></div>' +
      '<div><div class="text-slate-500">Phase</div><div class="text-emerald-300 font-mono">' + j.phase + '</div></div>' +
      '</div>' +
      '<p class="text-slate-500 text-xs mt-4">' + j.phase_1_swap + '</p>';
  } catch (e) {
    document.getElementById('stats-wrap').textContent = 'Failed: ' + e;
  }
}

document.getElementById('session-btn').addEventListener('click', async () => {
  const out = document.getElementById('session-out');
  out.textContent = 'Calling /api/v1/cache/session-demo …';
  try {
    const r = await fetch('/api/v1/cache/session-demo');
    const j = await r.json();
    out.textContent = JSON.stringify(j, null, 2);
    loadStats();
  } catch (e) {
    out.textContent = 'Failed: ' + e;
  }
});

document.getElementById('ratelimit-btn').addEventListener('click', async () => {
  const out = document.getElementById('ratelimit-out');
  out.textContent = 'Firing 5 calls to /api/v1/auth/token …';
  const results = [];
  for (let i = 0; i < 5; i++) {
    try {
      const r = await fetch('/api/v1/auth/token', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({realm: 'customer', sub: 'demo-cache'})
      });
      results.push({
        attempt: i + 1,
        status: r.status,
        remaining: r.headers.get('X-RateLimit-Remaining'),
        driver: r.headers.get('X-RateLimit-Driver'),
      });
    } catch (e) {
      results.push({attempt: i + 1, error: String(e)});
    }
  }
  out.textContent = JSON.stringify(results, null, 2);
});

loadStats();
</script>
</body>
</html>
