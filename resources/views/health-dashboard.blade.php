<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Health Dashboard — 6amMart Central Core</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen">
<div class="max-w-6xl mx-auto px-6 py-12">

  <header class="mb-8">
    <p class="text-emerald-400 text-sm uppercase tracking-wider mb-2">Central Core · Health · Story S20</p>
    <h1 class="text-4xl font-bold mb-3">Service Health Dashboard</h1>
    <p class="text-slate-400 max-w-3xl">
      Live snapshot of the Central Core (this process) and all registered Module Hosts.
      Auto-refreshes every 5 seconds. Endpoints used:
      <code class="bg-slate-800 px-1 rounded text-emerald-300">GET /health</code>,
      <code class="bg-slate-800 px-1 rounded text-emerald-300">GET /api/v1/health/aggregate</code>.
    </p>
  </header>

  <section class="mb-10 bg-slate-900 rounded-lg p-6 border border-slate-800">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-xl font-semibold">Central Core</h2>
      <span id="core-overall" class="text-sm font-mono text-slate-400">loading…</span>
    </div>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
      <div class="bg-slate-950 rounded p-3 border border-slate-800">
        <div class="text-slate-500 text-xs uppercase">Uptime</div>
        <div id="core-uptime" class="text-slate-100 font-mono">—</div>
      </div>
      <div class="bg-slate-950 rounded p-3 border border-slate-800">
        <div class="text-slate-500 text-xs uppercase">Response Time</div>
        <div id="core-rtt" class="text-slate-100 font-mono">—</div>
      </div>
      <div class="bg-slate-950 rounded p-3 border border-slate-800">
        <div class="text-slate-500 text-xs uppercase">DB</div>
        <div id="core-db" class="text-slate-100 font-mono">—</div>
      </div>
      <div class="bg-slate-950 rounded p-3 border border-slate-800">
        <div class="text-slate-500 text-xs uppercase">Cache</div>
        <div id="core-cache" class="text-slate-100 font-mono">—</div>
      </div>
    </div>
  </section>

  <section class="mb-12">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-2xl font-semibold">Module Hosts</h2>
      <span id="agg-summary" class="text-slate-400 text-sm">loading…</span>
    </div>
    <div class="overflow-x-auto rounded-lg border border-slate-800">
      <table class="w-full text-sm">
        <thead class="bg-slate-800 text-slate-300 uppercase text-xs tracking-wider">
          <tr>
            <th class="px-4 py-3 text-left">Module</th>
            <th class="px-4 py-3 text-left">Internal URL</th>
            <th class="px-4 py-3 text-left">Registry Health</th>
            <th class="px-4 py-3 text-left">Live Probe</th>
            <th class="px-4 py-3 text-left">HTTP</th>
            <th class="px-4 py-3 text-left">Latency</th>
            <th class="px-4 py-3 text-left">Last Heartbeat</th>
          </tr>
        </thead>
        <tbody id="modules-tbody" class="divide-y divide-slate-800">
          <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">loading…</td></tr>
        </tbody>
      </table>
    </div>
  </section>

  <footer class="text-slate-600 text-xs border-t border-slate-800 pt-6">
    <p>Auto-refreshes every 5 seconds · Story S20 · Central Core · 6amMart Microservices Migration</p>
    <div class="flex gap-4 mt-2">
      <a href="/" class="hover:text-slate-400">Home</a>
      <a href="/registry" class="hover:text-slate-400">Registry</a>
      <a href="/health" class="hover:text-slate-400">/health JSON</a>
      <a href="/api/v1/health/aggregate" class="hover:text-slate-400">/aggregate JSON</a>
    </div>
  </footer>
</div>

<script>
function badge(status) {
  var colour = 'bg-slate-700 text-slate-400';
  if (status === 'ok')        colour = 'bg-emerald-900/60 text-emerald-300';
  else if (status === 'down') colour = 'bg-red-900/60 text-red-300';
  else if (status === 'degraded') colour = 'bg-amber-900/60 text-amber-300';
  else if (status === 'healthy') colour = 'bg-emerald-900/60 text-emerald-300';
  return '<span class="inline-block text-xs px-2 py-0.5 rounded-full font-medium ' + colour + '">' + (status || 'unknown') + '</span>';
}

async function refresh() {
  try {
    var r = await fetch('/health', { cache: 'no-store' });
    var j = await r.json();
    document.getElementById('core-overall').innerHTML = badge(j.status);
    document.getElementById('core-uptime').textContent = j.uptime_seconds + 's';
    document.getElementById('core-rtt').textContent = j.response_time_ms + ' ms';
    document.getElementById('core-db').innerHTML    = badge(j.checks.database.status) + ' <span class="text-slate-500">' + j.checks.database.duration_ms + 'ms</span>';
    document.getElementById('core-cache').innerHTML = badge(j.checks.cache.status)    + ' <span class="text-slate-500">' + j.checks.cache.duration_ms + 'ms</span>';
  } catch (e) {
    document.getElementById('core-overall').innerHTML = badge('down');
  }

  try {
    var r2 = await fetch('/api/v1/health/aggregate', { cache: 'no-store' });
    var a = await r2.json();
    document.getElementById('agg-summary').textContent =
      a.ok_count + ' ok · ' + a.degraded_count + ' degraded · ' + a.down_count + ' down · ' + a.total_modules + ' modules';
    var tbody = document.getElementById('modules-tbody');
    if (!a.modules || a.modules.length === 0) {
      tbody.innerHTML = '<tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">no modules registered</td></tr>';
    } else {
      tbody.innerHTML = a.modules.map(function (m) {
        return '<tr class="hover:bg-slate-900">' +
          '<td class="px-4 py-2 font-semibold">' + m.name + '<div class="text-xs font-mono text-emerald-300">' + m.slug + '</div></td>' +
          '<td class="px-4 py-2 font-mono text-slate-400 text-xs">' + (m.internal_url || '—') + '</td>' +
          '<td class="px-4 py-2">' + badge(m.registry_health) + '</td>' +
          '<td class="px-4 py-2">' + badge(m.probe_status) + '</td>' +
          '<td class="px-4 py-2 font-mono text-slate-400 text-xs">' + (m.http_code || '—') + '</td>' +
          '<td class="px-4 py-2 font-mono text-slate-400 text-xs">' + m.duration_ms + ' ms</td>' +
          '<td class="px-4 py-2 text-slate-400 text-xs">' + (m.last_heartbeat || '—') + '</td>' +
          '</tr>';
      }).join('');
    }
  } catch (e) {
    document.getElementById('agg-summary').textContent = 'aggregate poll failed';
  }
}

refresh();
setInterval(refresh, 5000);
</script>
</body>
</html>
