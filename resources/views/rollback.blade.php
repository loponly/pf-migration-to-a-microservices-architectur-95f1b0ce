<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>6amMart -- Deployment Rollback</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen">
<div class="max-w-5xl mx-auto px-6 py-12">

  <header class="mb-10">
    <p class="text-amber-400 text-sm uppercase tracking-wider mb-2">F31 -- Release Safety</p>
    <h1 class="text-4xl font-bold mb-3">Deployment Rollback</h1>
    <p class="text-slate-400 mb-2">
      Timeline of every Cloud Run revision per service. Roll back any deployment to a previous stable version --
      the API marks the target as <code class="text-emerald-300">live</code>, the current as
      <code class="text-rose-300">rolled-back</code>, and writes a <code class="text-amber-300">system / deployment.rolled_back</code> audit log.
    </p>
    <a href="/" class="text-sky-400 text-sm hover:underline">&larr; Back to Central Core</a>
    &nbsp;&middot;&nbsp;
    <a href="/api/v1/deployments" class="text-sky-400 text-sm hover:underline">JSON feed</a>
    &nbsp;&middot;&nbsp;
    <a href="/audit" class="text-sky-400 text-sm hover:underline">Audit log</a>
  </header>

  <section class="mb-6 bg-slate-900 rounded-lg p-6 border border-slate-800">
    <h2 class="text-xl font-semibold mb-2">Documented procedure</h2>
    <p class="text-slate-400 text-sm mb-2">
      The operator runbook lives in the repository at <code class="text-violet-300">docs/runbooks/ROLLBACK.md</code>.
      It covers Cloud Run revision rollback, Laravel migration rollback, and Kong declarative-config rollback --
      plus the verification checklist that confirms zero data loss.
    </p>
  </section>

  <section class="bg-slate-900 rounded-lg p-6 border border-slate-800">
    <h2 class="text-xl font-semibold mb-4">Deployment timeline</h2>
    <table class="w-full text-sm">
      <thead class="text-slate-400 border-b border-slate-800">
        <tr>
          <th class="text-left py-2 pr-3">Service</th>
          <th class="text-left py-2 pr-3">Revision</th>
          <th class="text-left py-2 pr-3">Commit</th>
          <th class="text-left py-2 pr-3">Deployed</th>
          <th class="text-left py-2 pr-3">Status</th>
          <th class="text-left py-2 pr-3">Action</th>
        </tr>
      </thead>
      <tbody>
      @foreach ($deployments as $d)
        <tr class="border-b border-slate-800/60 align-top">
          <td class="py-2 pr-3 font-mono text-slate-300">{{ $d->service }}</td>
          <td class="py-2 pr-3 font-mono text-slate-200">{{ $d->revision }}</td>
          <td class="py-2 pr-3 font-mono text-slate-500">{{ substr($d->commit_sha, 0, 8) }}</td>
          <td class="py-2 pr-3 text-slate-400">{{ $d->deployed_at?->toDayDateTimeString() }}</td>
          <td class="py-2 pr-3">
            @if ($d->status === 'live')
              <span class="px-2 py-0.5 rounded bg-emerald-900/60 text-emerald-300 border border-emerald-700">live</span>
            @elseif ($d->status === 'rolled-back')
              <span class="px-2 py-0.5 rounded bg-rose-900/60 text-rose-300 border border-rose-700">rolled-back</span>
            @else
              <span class="px-2 py-0.5 rounded bg-slate-800 text-slate-400 border border-slate-700">superseded</span>
            @endif
          </td>
          <td class="py-2 pr-3">
            @if ($d->status !== 'live')
              <button
                data-id="{{ $d->id }}"
                data-revision="{{ $d->revision }}"
                class="rollback-btn px-3 py-1 rounded bg-amber-600 hover:bg-amber-500 text-slate-950 font-semibold text-xs">
                Roll back to this
              </button>
            @else
              <span class="text-slate-600 text-xs">--</span>
            @endif
          </td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </section>

  <section class="mt-6 text-xs text-slate-500">
    <p>API: <code class="text-slate-400">GET /api/v1/deployments</code> &middot; <code class="text-slate-400">POST /api/v1/deployments/{id}/rollback</code></p>
    <p>Audit category: <code class="text-amber-300">system</code> &middot; event type: <code class="text-amber-300">deployment.rolled_back</code></p>
  </section>

  <div id="toast" class="hidden fixed bottom-6 right-6 bg-slate-800 border border-slate-700 px-4 py-3 rounded shadow-lg text-sm"></div>
</div>

<script>
document.querySelectorAll('.rollback-btn').forEach(function (btn) {
  btn.addEventListener('click', async function () {
    var id = btn.getAttribute('data-id');
    var rev = btn.getAttribute('data-revision');
    if (!confirm('Roll back to ' + rev + '? This will mark the current live revision as rolled-back.')) {
      return;
    }
    btn.disabled = true;
    btn.textContent = 'Rolling back...';
    try {
      var res = await fetch('/api/v1/deployments/' + id + '/rollback', {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
        body: JSON.stringify({ actor: 'dashboard-operator' })
      });
      var data = await res.json();
      var t = document.getElementById('toast');
      t.textContent = res.ok ? ('Rolled back to ' + rev) : ('Failed: ' + (data.message || data.error));
      t.className = 'fixed bottom-6 right-6 px-4 py-3 rounded shadow-lg text-sm border ' +
        (res.ok ? 'bg-emerald-900/80 border-emerald-700 text-emerald-100' : 'bg-rose-900/80 border-rose-700 text-rose-100');
      setTimeout(function () { location.reload(); }, 1200);
    } catch (e) {
      btn.disabled = false;
      btn.textContent = 'Roll back to this';
      alert('Network error: ' + e);
    }
  });
});
</script>
</body>
</html>
