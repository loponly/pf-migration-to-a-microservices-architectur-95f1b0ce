<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Observability — Central Core</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen">
<div class="max-w-6xl mx-auto px-6 py-12">

  <header class="mb-8">
    <p class="text-emerald-400 text-sm uppercase tracking-wider mb-2">Central Core · Observability</p>
    <h1 class="text-4xl font-bold mb-3">Logs · Metrics · Traces · Alerts</h1>
    <p class="text-slate-400 max-w-3xl">
      Centralized observability surface. Metrics scraped from
      <code class="bg-slate-800 px-1 rounded text-emerald-300">GET /metrics</code>,
      alerts polled from
      <code class="bg-slate-800 px-1 rounded text-emerald-300">GET /api/v1/observability/alerts</code>.
      Every alert carries a <code class="text-emerald-300">correlation_id</code> for jump-to-trace.
    </p>
  </header>

  <section class="mb-10 bg-slate-900 rounded-lg p-6 border border-slate-800">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-xl font-semibold">Active Alerts</h2>
      <span id="alerts-count" class="text-sm font-mono text-slate-400">loading…</span>
    </div>
    <div id="alerts-list" class="space-y-3 text-sm font-mono text-slate-300">
      <div class="text-slate-500">Loading…</div>
    </div>
    <div class="mt-6">
      <h3 class="text-sm uppercase tracking-wider text-slate-500 mb-2">Last Fired</h3>
      <div id="alerts-history" class="space-y-2 text-sm font-mono text-slate-400"></div>
    </div>
  </section>

  <section class="mb-10 grid grid-cols-1 md:grid-cols-3 gap-4">
    <div class="bg-slate-900 rounded-lg p-4 border border-slate-800">
      <div class="text-xs uppercase text-slate-500 mb-1">HTTP Requests (total)</div>
      <div id="m-http-total" class="text-2xl font-mono text-emerald-300">—</div>
      <div id="spark-http" class="text-xs text-slate-500 mt-2 font-mono">·····················</div>
    </div>
    <div class="bg-slate-900 rounded-lg p-4 border border-slate-800">
      <div class="text-xs uppercase text-slate-500 mb-1">Events Published</div>
      <div id="m-events" class="text-2xl font-mono text-emerald-300">—</div>
      <div id="spark-events" class="text-xs text-slate-500 mt-2 font-mono">·····················</div>
    </div>
    <div class="bg-slate-900 rounded-lg p-4 border border-slate-800">
      <div class="text-xs uppercase text-slate-500 mb-1">Cache Hits</div>
      <div id="m-cache" class="text-2xl font-mono text-emerald-300">—</div>
      <div id="spark-cache" class="text-xs text-slate-500 mt-2 font-mono">·····················</div>
    </div>
    <div class="bg-slate-900 rounded-lg p-4 border border-slate-800">
      <div class="text-xs uppercase text-slate-500 mb-1">DB Pool (active/idle/max)</div>
      <div id="m-db" class="text-2xl font-mono text-emerald-300">—</div>
    </div>
    <div class="bg-slate-900 rounded-lg p-4 border border-slate-800">
      <div class="text-xs uppercase text-slate-500 mb-1">Latency Samples</div>
      <div id="m-latency" class="text-2xl font-mono text-emerald-300">—</div>
    </div>
    <div class="bg-slate-900 rounded-lg p-4 border border-slate-800">
      <div class="text-xs uppercase text-slate-500 mb-1">5xx Count</div>
      <div id="m-5xx" class="text-2xl font-mono text-rose-300">—</div>
    </div>
  </section>

  <section class="mb-10 bg-slate-900 rounded-lg p-6 border border-slate-800">
    <h2 class="text-xl font-semibold mb-2">Grafana Dashboard</h2>
    <p class="text-slate-400 text-sm mb-3">
      Embed loads <code class="text-emerald-300">core-observability</code> dashboard
      (defined in <code class="text-emerald-300">monitoring/grafana-dashboards/core.json</code>).
    </p>
    <div class="h-72 bg-slate-950 border border-dashed border-slate-700 rounded flex items-center justify-center text-slate-500 text-sm">
      &lt;iframe src="https://grafana.example.com/d/core-observability"&gt; placeholder
    </div>
  </section>

</div>

<script>
async function fetchAlerts() {
  try {
    const r = await fetch('/api/v1/observability/alerts');
    const j = await r.json();
    document.getElementById('alerts-count').textContent =
      j.active + ' active · ' + j.rules_loaded.length + ' rules';
    const list = document.getElementById('alerts-list');
    if (j.active === 0) {
      list.innerHTML = '<div class="text-emerald-400">No alerts firing.</div>';
    } else {
      list.innerHTML = j.firing.map(a =>
        '<div class="bg-slate-950 border border-rose-700 rounded p-3">' +
          '<div class="text-rose-300">' + a.name + ' [' + a.severity + ']</div>' +
          '<div class="text-slate-400 text-xs">corr=' + a.correlation_id + '</div>' +
        '</div>'
      ).join('');
    }
    const hist = document.getElementById('alerts-history');
    hist.innerHTML = j.last_fired.map(h =>
      '<div>· ' + h.name + ' · ' + h.severity + ' · ' + h.fired_at +
      ' · corr=' + h.correlation_id + '</div>'
    ).join('');
  } catch (e) {
    document.getElementById('alerts-list').innerHTML =
      '<div class="text-rose-300">Failed to load alerts.</div>';
  }
}

function parseMetric(text, name) {
  const lines = text.split('\n');
  let total = 0, samples = 0;
  for (const line of lines) {
    if (line.startsWith('#') || !line.trim()) continue;
    if (line.startsWith(name)) {
      const m = line.match(/\s([0-9.eE+-]+)$/);
      if (m) { total += parseFloat(m[1]); samples += 1; }
    }
  }
  return { total, samples };
}

async function fetchMetrics() {
  try {
    const r = await fetch('/metrics');
    const t = await r.text();
    const http = parseMetric(t, 'http_requests_total');
    const ev   = parseMetric(t, 'event_published_total');
    const ch   = parseMetric(t, 'cache_hits_total{outcome="hit"}');
    const cm   = parseMetric(t, 'cache_hits_total{outcome="miss"}');
    document.getElementById('m-http-total').textContent = http.total.toLocaleString();
    document.getElementById('m-events').textContent    = ev.total.toLocaleString();
    document.getElementById('m-cache').textContent     =
      ch.total.toLocaleString() + ' / ' + cm.total.toLocaleString();
    // crude db / latency / 5xx parse
    const active = (t.match(/db_connection_pool\{state="active"\}\s+([0-9]+)/) || [])[1] || '?';
    const idle   = (t.match(/db_connection_pool\{state="idle"\}\s+([0-9]+)/) || [])[1] || '?';
    const max    = (t.match(/db_connection_pool\{state="max"\}\s+([0-9]+)/) || [])[1] || '?';
    document.getElementById('m-db').textContent = active + ' / ' + idle + ' / ' + max;
    const count = (t.match(/http_request_duration_seconds_count\{service="central-core"\}\s+([0-9]+)/) || [])[1] || '?';
    document.getElementById('m-latency').textContent = count + ' samples';
    const fivexx = parseMetric(t, 'http_requests_total{service="central-core",route="payment",status="500"}');
    document.getElementById('m-5xx').textContent = fivexx.total.toLocaleString();
  } catch (e) {
    document.getElementById('m-http-total').textContent = 'error';
  }
}

fetchAlerts(); fetchMetrics();
setInterval(fetchAlerts, 10000);
setInterval(fetchMetrics, 10000);
</script>

</body>
</html>
