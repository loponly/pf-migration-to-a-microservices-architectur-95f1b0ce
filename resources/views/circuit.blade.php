<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Circuit Breakers — 6amMart Fault Isolation</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen">
<div class="max-w-6xl mx-auto px-6 py-12">

  <header class="mb-10">
    <p class="text-rose-400 text-sm uppercase tracking-wider mb-2">Fault Isolation · Story bf253afd</p>
    <h1 class="text-4xl font-bold mb-3">Per-Module Circuit Breakers</h1>
    <p class="text-slate-400 max-w-3xl">
      Each registered Module Host has its own breaker (closed | open | half-open). When a
      module accumulates <span class="text-rose-300">5 consecutive failures</span>, its breaker
      OPENs for <span class="text-rose-300">30 seconds</span>. Sibling modules are unaffected —
      that is the fault-isolation guarantee proven by
      <code class="bg-slate-800 px-1 rounded text-emerald-300">/api/v1/circuit/simulate?failing=&lt;slug&gt;</code>.
    </p>
  </header>

  <section class="mb-12">
    <h2 class="text-2xl font-semibold mb-4">Breaker State Grid</h2>
    <div id="grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4"></div>
  </section>

  <section class="mb-12">
    <h2 class="text-2xl font-semibold mb-4">Simulate Fault Isolation</h2>
    <div class="bg-slate-900 rounded-lg border border-slate-800 p-6">
      <div class="flex flex-wrap gap-3 items-center mb-4">
        <label class="text-slate-300 text-sm">Failing module:</label>
        <select id="failingSlug" class="bg-slate-800 border border-slate-700 text-slate-100 rounded px-3 py-2">
          @foreach($modules as $m)
            <option value="{{ $m->slug }}">{{ $m->slug }} — {{ $m->name }}</option>
          @endforeach
        </select>
        <button id="runSim" class="bg-rose-600 hover:bg-rose-500 text-white px-4 py-2 rounded">
          Run Simulation
        </button>
      </div>
      <div id="simResult" class="text-sm"></div>
    </div>
  </section>

  <section class="text-xs text-slate-500">
    <p>Kong production wiring: per-route <code>request-termination</code> + <code>rate-limiting</code> + <code>ip-restriction</code> + <code>response-transformer</code> (security headers). Active upstream health-checks trip the breaker. See <code>kong/kong.declarative.yml</code> ## CIRCUIT BREAKING.</p>
  </section>

</div>

<script>
const SLUGS = @json($modules->pluck('slug'));

async function loadState() {
  const res  = await fetch('/api/v1/circuit/state');
  const data = await res.json();
  const grid = document.getElementById('grid');
  grid.innerHTML = '';
  data.modules.forEach(m => {
    const colorMap = {
      'closed':    ['border-emerald-600', 'text-emerald-300', 'bg-emerald-900/30'],
      'open':      ['border-rose-600',    'text-rose-300',    'bg-rose-900/30'],
      'half-open': ['border-amber-600',   'text-amber-300',   'bg-amber-900/30'],
    };
    const cs = colorMap[m.breaker_state] || colorMap['closed'];
    const card = document.createElement('div');
    card.className = 'rounded-lg border ' + cs[0] + ' ' + cs[2] + ' p-4';
    card.innerHTML = `
      <div class="flex justify-between items-start mb-2">
        <div>
          <div class="text-lg font-semibold">${m.name}</div>
          <code class="text-xs text-slate-400">${m.slug}</code>
        </div>
        <span class="${cs[1]} text-xs uppercase tracking-wider font-semibold">${m.breaker_state}</span>
      </div>
      <div class="text-xs text-slate-400 mb-3">failures: ${m.failure_count} / ${m.fail_threshold}</div>
      <div class="flex gap-2">
        <button data-trip="${m.slug}" class="text-xs bg-rose-700 hover:bg-rose-600 text-white px-2 py-1 rounded">Trip</button>
        <button data-reset="${m.slug}" class="text-xs bg-emerald-700 hover:bg-emerald-600 text-white px-2 py-1 rounded">Reset</button>
      </div>
    `;
    grid.appendChild(card);
  });
  document.querySelectorAll('[data-trip]').forEach(b => b.addEventListener('click', () => action(b.dataset.trip, 'trip')));
  document.querySelectorAll('[data-reset]').forEach(b => b.addEventListener('click', () => action(b.dataset.reset, 'reset')));
}

async function action(slug, op) {
  await fetch(`/api/v1/circuit/${slug}/${op}`, { method: 'POST', headers: { 'Accept': 'application/json' } });
  await loadState();
}

document.getElementById('runSim').addEventListener('click', async () => {
  const slug = document.getElementById('failingSlug').value;
  const res  = await fetch(`/api/v1/circuit/simulate?failing=${encodeURIComponent(slug)}`);
  const data = await res.json();
  const out  = document.getElementById('simResult');
  const rows = data.modules.map(m => {
    const cls = m.status === 200 ? 'text-emerald-300' : 'text-rose-300';
    return `<tr class="border-t border-slate-800">
      <td class="px-3 py-2"><code>${m.slug}</code></td>
      <td class="px-3 py-2 ${cls}">${m.status}</td>
      <td class="px-3 py-2">${m.outcome}</td>
      <td class="px-3 py-2 text-slate-400">${m.note}</td>
    </tr>`;
  }).join('');
  out.innerHTML = `
    <div class="mb-3 text-slate-300">
      Isolated: <span class="${data.isolated ? 'text-emerald-300' : 'text-rose-300'} font-semibold">${data.isolated}</span>
      · success ${data.success_count} / failure ${data.failure_count} of ${data.total}
    </div>
    <table class="w-full text-xs">
      <thead class="text-slate-400 uppercase">
        <tr><th class="px-3 py-2 text-left">Module</th><th class="px-3 py-2 text-left">Status</th><th class="px-3 py-2 text-left">Outcome</th><th class="px-3 py-2 text-left">Note</th></tr>
      </thead>
      <tbody>${rows}</tbody>
    </table>
  `;
  await loadState();
});

loadState();
</script>
</body>
</html>
