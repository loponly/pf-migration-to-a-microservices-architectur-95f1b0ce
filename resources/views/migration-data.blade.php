<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>6amMart - MySQL -> PostgreSQL Data Migration</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen">
<div class="max-w-6xl mx-auto px-6 py-12">

  <header class="mb-10">
    <p class="text-violet-400 text-sm uppercase tracking-wider mb-2">Phase 1 Data Migration</p>
    <h1 class="text-4xl font-bold mb-3">MySQL -> PostgreSQL Verification</h1>
    <p class="text-slate-400 mb-2">
      Per FAQ #8, the actual data migration is owned by the data-platform team.
      This dashboard renders the contractor's reconciliation results: per-table
      row-count comparison between MySQL (source) and PostgreSQL (target).
    </p>
    <a href="/" class="text-sky-400 text-sm hover:underline">&larr; Back to Central Core</a>
  </header>

  <section class="mb-8 bg-slate-900 rounded-lg p-6 border border-slate-800">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-xl font-semibold">Overview</h2>
      <button id="run-verify"
              class="bg-violet-600 hover:bg-violet-500 text-white text-sm px-4 py-2 rounded">
        Run verification
      </button>
    </div>
    <div class="grid grid-cols-3 gap-4">
      <div class="bg-slate-800 rounded p-4 text-center">
        <div id="total" class="text-3xl font-bold text-white">-</div>
        <div class="text-slate-400 text-sm mt-1">Tables tracked</div>
      </div>
      <div class="bg-slate-800 rounded p-4 text-center">
        <div id="matched" class="text-3xl font-bold text-green-400">-</div>
        <div class="text-slate-400 text-sm mt-1">Matched</div>
      </div>
      <div class="bg-slate-800 rounded p-4 text-center">
        <div id="drifted" class="text-3xl font-bold text-red-400">-</div>
        <div class="text-slate-400 text-sm mt-1">Drifted</div>
      </div>
    </div>
    <p id="last-verified" class="text-slate-500 text-sm mt-4">Last verified: -</p>
  </section>

  <section class="bg-slate-900 rounded-lg p-6 border border-slate-800">
    <h2 class="text-xl font-semibold mb-4">Table-by-table comparison</h2>
    <p class="text-slate-500 text-sm mb-4">
      Source: <code class="text-violet-300">GET /api/v1/migration/data/status</code>
    </p>
    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead class="text-left text-slate-400 border-b border-slate-800">
          <tr>
            <th class="py-2 pr-4">Table</th>
            <th class="py-2 pr-4 text-right">MySQL rows</th>
            <th class="py-2 pr-4 text-right">PG rows</th>
            <th class="py-2 pr-4 text-right">Drift</th>
            <th class="py-2 pr-4">Status</th>
            <th class="py-2 pr-4">Last verified</th>
          </tr>
        </thead>
        <tbody id="rows" class="divide-y divide-slate-800"></tbody>
      </table>
    </div>
  </section>
</div>

<script>
async function refresh() {
  const r = await fetch('/api/v1/migration/data/status');
  const j = await r.json();
  document.getElementById('total').textContent   = j.total_tables;
  document.getElementById('matched').textContent = j.matched;
  document.getElementById('drifted').textContent = j.drifted;
  document.getElementById('last-verified').textContent = 'Last verified: ' + (j.last_verified_at || '-');

  const tbody = document.getElementById('rows');
  tbody.innerHTML = '';
  for (const t of j.tables) {
    const tr = document.createElement('tr');
    const rowCls = t.matched ? 'text-green-400' : 'text-red-400';
    const statusBadge = t.matched
      ? '<span class="bg-green-900 text-green-300 px-2 py-0.5 rounded text-xs">matched</span>'
      : '<span class="bg-red-900 text-red-300 px-2 py-0.5 rounded text-xs">drift</span>';
    tr.innerHTML =
      '<td class="py-2 pr-4 font-mono">' + t.table_name + '</td>' +
      '<td class="py-2 pr-4 text-right ' + rowCls + '">' + t.mysql_rows + '</td>' +
      '<td class="py-2 pr-4 text-right ' + rowCls + '">' + t.pg_rows + '</td>' +
      '<td class="py-2 pr-4 text-right ' + rowCls + '">' + t.drift + '</td>' +
      '<td class="py-2 pr-4">' + statusBadge + '</td>' +
      '<td class="py-2 pr-4 text-slate-500">' + (t.last_verified_at || '-') + '</td>';
    tbody.appendChild(tr);
  }
}

document.getElementById('run-verify').addEventListener('click', async () => {
  await fetch('/api/v1/migration/data/verify', { method: 'POST' });
  await refresh();
});

refresh();
</script>
</body>
</html>
