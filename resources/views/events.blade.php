<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Event Bus — RabbitMQ Topology + Async Notifications (Story S19)</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen">
<div class="max-w-7xl mx-auto px-6 py-12">

  <header class="mb-10">
    <p class="text-emerald-400 text-sm uppercase tracking-wider mb-2">Event Bus · Story S19 · F-EventBus</p>
    <h1 class="text-4xl font-bold mb-3">Asynchronous Event Notifications</h1>
    <p class="text-slate-400 max-w-4xl">
      RabbitMQ is the platform's event bus. Services publish domain events
      (<code class="bg-slate-800 px-1 rounded text-emerald-300">order.placed</code>,
      <code class="bg-slate-800 px-1 rounded text-emerald-300">payment.captured</code>,
      <code class="bg-slate-800 px-1 rounded text-emerald-300">notification.send.email</code>)
      to topic exchanges; subscribers consume from durable queues bound by
      routing key. The originating service never blocks on a consumer.
    </p>
    <p class="text-amber-300 text-sm mt-3 max-w-4xl">
      Phase Zero stand-in: the <code class="bg-slate-800 px-1 rounded">App\Services\EventBus</code>
      service persists every event to the <code class="bg-slate-800 px-1 rounded">event_logs</code>
      table and dispatches synchronously to in-process subscribers. Phase 1 swap:
      <code class="bg-slate-800 px-1 rounded">rabbitmqadmin import rabbitmq/topology.json</code>
      + replace the dispatch body with php-amqplib BasicPublish. No call-site changes required.
    </p>
  </header>

  {{-- Topology --}}
  <section class="mb-10 bg-slate-900 border border-slate-800 rounded-lg p-6">
    <h2 class="text-2xl font-semibold mb-4">Topology</h2>
    <div id="topology-summary" class="text-sm text-slate-400 mb-4">loading…</div>

    <h3 class="text-lg font-semibold mt-6 mb-2 text-emerald-300">Exchanges</h3>
    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead class="text-slate-400 border-b border-slate-800">
          <tr>
            <th class="text-left py-2 px-2">Name</th>
            <th class="text-left py-2 px-2">Type</th>
            <th class="text-left py-2 px-2">Durable</th>
            <th class="text-left py-2 px-2">Description</th>
          </tr>
        </thead>
        <tbody id="exchanges-tbody"></tbody>
      </table>
    </div>

    <h3 class="text-lg font-semibold mt-8 mb-2 text-emerald-300">Queues &amp; Bindings</h3>
    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead class="text-slate-400 border-b border-slate-800">
          <tr>
            <th class="text-left py-2 px-2">Queue</th>
            <th class="text-left py-2 px-2">Exchange</th>
            <th class="text-left py-2 px-2">Routing Key</th>
            <th class="text-left py-2 px-2">Prefetch</th>
            <th class="text-left py-2 px-2">DLX</th>
            <th class="text-left py-2 px-2">Purpose</th>
          </tr>
        </thead>
        <tbody id="queues-tbody"></tbody>
      </table>
    </div>
  </section>

  {{-- Publish form --}}
  <section class="mb-10 bg-slate-900 border border-slate-800 rounded-lg p-6">
    <h2 class="text-2xl font-semibold mb-4">Publish Event</h2>
    <form id="publish-form" class="grid grid-cols-1 md:grid-cols-3 gap-4">
      <label class="block">
        <span class="text-xs uppercase tracking-wider text-slate-400">Exchange</span>
        <select name="exchange" id="exchange-select" class="mt-1 w-full bg-slate-800 border border-slate-700 rounded px-3 py-2 text-sm font-mono"></select>
      </label>
      <label class="block">
        <span class="text-xs uppercase tracking-wider text-slate-400">Routing Key</span>
        <input name="routing_key" id="routing-key" value="order.placed" class="mt-1 w-full bg-slate-800 border border-slate-700 rounded px-3 py-2 text-sm font-mono">
      </label>
      <label class="block md:col-span-3">
        <span class="text-xs uppercase tracking-wider text-slate-400">Payload (JSON)</span>
        <textarea name="payload" id="payload-input" rows="4" class="mt-1 w-full bg-slate-800 border border-slate-700 rounded px-3 py-2 text-sm font-mono">{"order_id": 1001, "customer_id": 42, "total_cents": 1999}</textarea>
      </label>
      <div class="md:col-span-3 flex items-center gap-3">
        <button type="submit" class="bg-emerald-600 hover:bg-emerald-500 text-white px-5 py-2 rounded text-sm font-semibold">Publish</button>
        <span id="publish-result" class="text-sm text-slate-400"></span>
      </div>
    </form>
  </section>

  {{-- Recent events --}}
  <section class="mb-10 bg-slate-900 border border-slate-800 rounded-lg p-6">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-2xl font-semibold">Recent Events</h2>
      <button id="refresh-btn" class="bg-slate-800 hover:bg-slate-700 text-slate-200 px-3 py-1 rounded text-xs">Refresh</button>
    </div>
    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead class="text-slate-400 border-b border-slate-800">
          <tr>
            <th class="text-left py-2 px-2">Time</th>
            <th class="text-left py-2 px-2">Exchange</th>
            <th class="text-left py-2 px-2">Routing Key</th>
            <th class="text-left py-2 px-2">Status</th>
            <th class="text-left py-2 px-2">Correlation Id</th>
            <th class="text-left py-2 px-2">Event Id</th>
          </tr>
        </thead>
        <tbody id="events-tbody"></tbody>
      </table>
    </div>
  </section>
</div>

<script>
const $ = (sel) => document.querySelector(sel);

async function loadTopology() {
  const res = await fetch('/api/v1/events/topology');
  const data = await res.json();
  $('#topology-summary').textContent =
    `${data.exchange_count} exchanges · ${data.queue_count} queues · DLX: ${data.dlx ? data.dlx.exchange : 'none'} · version ${data.version}`;

  const exchTbody = $('#exchanges-tbody');
  exchTbody.innerHTML = '';
  const sel = $('#exchange-select');
  sel.innerHTML = '';
  (data.exchanges || []).forEach(e => {
    const tr = document.createElement('tr');
    tr.className = 'border-b border-slate-800/60';
    tr.innerHTML =
      `<td class="py-2 px-2 font-mono text-emerald-300">${e.name}</td>` +
      `<td class="py-2 px-2">${e.type}</td>` +
      `<td class="py-2 px-2">${e.durable ? 'yes' : 'no'}</td>` +
      `<td class="py-2 px-2 text-slate-400">${e.description || ''}</td>`;
    exchTbody.appendChild(tr);
    const opt = document.createElement('option');
    opt.value = e.name;
    opt.textContent = e.name;
    sel.appendChild(opt);
  });

  const qTbody = $('#queues-tbody');
  qTbody.innerHTML = '';
  (data.queues || []).forEach(q => {
    const tr = document.createElement('tr');
    tr.className = 'border-b border-slate-800/60';
    tr.innerHTML =
      `<td class="py-2 px-2 font-mono">${q.name}</td>` +
      `<td class="py-2 px-2 font-mono text-emerald-300">${q.exchange}</td>` +
      `<td class="py-2 px-2 font-mono">${q.routing_key}</td>` +
      `<td class="py-2 px-2">${q.prefetch}</td>` +
      `<td class="py-2 px-2 font-mono text-slate-400">${q.dlx}</td>` +
      `<td class="py-2 px-2 text-slate-400">${q.description || ''}</td>`;
    qTbody.appendChild(tr);
  });
}

async function loadRecent() {
  const res = await fetch('/api/v1/events/recent');
  const data = await res.json();
  const tbody = $('#events-tbody');
  tbody.innerHTML = '';
  (data.events || []).forEach(e => {
    const statusColor = e.status === 'delivered' ? 'text-emerald-300'
                       : e.status === 'consumer_error' ? 'text-rose-300'
                       : 'text-amber-300';
    const tr = document.createElement('tr');
    tr.className = 'border-b border-slate-800/60';
    tr.innerHTML =
      `<td class="py-2 px-2 text-slate-400 text-xs">${e.published_at || ''}</td>` +
      `<td class="py-2 px-2 font-mono text-emerald-300">${e.exchange}</td>` +
      `<td class="py-2 px-2 font-mono">${e.routing_key}</td>` +
      `<td class="py-2 px-2 ${statusColor}">${e.status}</td>` +
      `<td class="py-2 px-2 font-mono text-xs text-slate-400">${e.correlation_id || ''}</td>` +
      `<td class="py-2 px-2 font-mono text-xs text-slate-400">${e.event_id || ''}</td>`;
    tbody.appendChild(tr);
  });
}

$('#publish-form').addEventListener('submit', async (ev) => {
  ev.preventDefault();
  const exchange = $('#exchange-select').value;
  const routingKey = $('#routing-key').value;
  let payload = {};
  try {
    payload = JSON.parse($('#payload-input').value || '{}');
  } catch (e) {
    $('#publish-result').textContent = 'Invalid JSON payload.';
    $('#publish-result').className = 'text-sm text-rose-300';
    return;
  }
  const res = await fetch('/api/v1/events/publish', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
    body: JSON.stringify({ exchange, routing_key: routingKey, payload }),
  });
  const data = await res.json();
  if (res.ok) {
    $('#publish-result').textContent = `Published: ${data.event_id} (status=${data.status})`;
    $('#publish-result').className = 'text-sm text-emerald-300';
    await loadRecent();
  } else {
    $('#publish-result').textContent = `${data.error || 'error'}: ${data.message || ''}`;
    $('#publish-result').className = 'text-sm text-rose-300';
  }
});

$('#refresh-btn').addEventListener('click', loadRecent);

loadTopology().then(loadRecent);
</script>
</body>
</html>
