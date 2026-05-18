<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>CI/CD Pipelines - 6amMart Central Core</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen">
<div class="max-w-5xl mx-auto px-6 py-12">

  <header class="mb-10">
    <p class="text-violet-400 text-sm uppercase tracking-wider mb-2">Central Core &middot; CI/CD &middot; GitHub Actions</p>
    <h1 class="text-4xl font-bold mb-3">Pipeline Status Dashboard</h1>
    <p class="text-slate-400 max-w-3xl">
      Three GitHub Actions workflows implement automated build, test, deploy, and rollback.
      Merging a PR to <code class="bg-slate-800 px-1 rounded text-violet-300">main</code>
      triggers the test gate and deploys without manual intervention.
    </p>
  </header>

  <section class="mb-8 flex gap-4 text-sm">
    <a href="/api/v1/ci/pipelines"
       class="bg-slate-800 hover:bg-slate-700 px-4 py-2 rounded text-violet-300 font-mono transition-colors">
      GET /api/v1/ci/pipelines
    </a>
  </section>

  <div class="grid gap-6">

    <div class="bg-slate-900 rounded-xl border border-slate-800 p-6">
      <div class="flex items-start justify-between mb-4">
        <div>
          <h2 class="text-xl font-semibold text-slate-100">CI &mdash; Pull Request Gate</h2>
          <p class="text-slate-400 text-sm mt-1 font-mono">.github/workflows/ci.yml</p>
        </div>
        <span class="inline-flex items-center gap-1.5 bg-emerald-900/60 text-emerald-300 text-xs px-3 py-1.5 rounded-full font-medium">
          <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 inline-block"></span>
          active
        </span>
      </div>
      <div class="grid grid-cols-2 gap-4 mb-5 text-sm">
        <div class="bg-slate-800 rounded-lg p-3">
          <p class="text-slate-400 text-xs uppercase tracking-wider mb-1">Trigger</p>
          <p class="text-violet-300 font-mono">pull_request &rarr; main</p>
        </div>
        <div class="bg-slate-800 rounded-lg p-3">
          <p class="text-slate-400 text-xs uppercase tracking-wider mb-1">Last Commit SHA</p>
          <p class="text-slate-300 font-mono text-xs">stub (GitHub Actions API)</p>
        </div>
      </div>
      <div class="mb-4">
        <p class="text-slate-400 text-xs uppercase tracking-wider mb-2">Steps — lint-and-test</p>
        <div class="bg-slate-800 rounded-lg p-3">
          <ol class="list-decimal list-inside text-slate-400 text-xs space-y-0.5">
            <li>checkout</li>
            <li>setup PHP 8.3 + pdo/mbstring/xml/curl</li>
            <li>dependency install (--prefer-dist)</li>
            <li>php syntax lint (find *.php outside vendor/)</li>
            <li>copy .env &amp; key:generate</li>
            <li>migrate --force (SQLite in-memory)</li>
            <li>artisan test --stop-on-failure</li>
          </ol>
        </div>
      </div>
      <p class="text-slate-500 text-xs">Fail-fast gate on every PR: lint, migrate, full test suite.</p>
    </div>

    <div class="bg-slate-900 rounded-xl border border-slate-800 p-6">
      <div class="flex items-start justify-between mb-4">
        <div>
          <h2 class="text-xl font-semibold text-slate-100">Deploy &mdash; Main Branch</h2>
          <p class="text-slate-400 text-sm mt-1 font-mono">.github/workflows/deploy.yml</p>
        </div>
        <span class="inline-flex items-center gap-1.5 bg-emerald-900/60 text-emerald-300 text-xs px-3 py-1.5 rounded-full font-medium">
          <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 inline-block"></span>
          active
        </span>
      </div>
      <div class="grid grid-cols-2 gap-4 mb-5 text-sm">
        <div class="bg-slate-800 rounded-lg p-3">
          <p class="text-slate-400 text-xs uppercase tracking-wider mb-1">Trigger</p>
          <p class="text-violet-300 font-mono">push &rarr; main</p>
        </div>
        <div class="bg-slate-800 rounded-lg p-3">
          <p class="text-slate-400 text-xs uppercase tracking-wider mb-1">Last Commit SHA</p>
          <p class="text-slate-300 font-mono text-xs">stub (GitHub Actions API)</p>
        </div>
      </div>
      <div class="mb-4">
        <p class="text-slate-400 text-xs uppercase tracking-wider mb-2">Steps — deploy</p>
        <div class="bg-slate-800 rounded-lg p-3">
          <ol class="list-decimal list-inside text-slate-400 text-xs space-y-0.5">
            <li>checkout + GCP auth (SA key)</li>
            <li>docker build &rarr; tag with commit SHA</li>
            <li>docker push &rarr; gcr.io</li>
            <li>gcloud run deploy --allow-unauthenticated</li>
            <li>smoke test GET /health (5 retries)</li>
            <li>auto-rollback on smoke failure</li>
          </ol>
        </div>
      </div>
      <p class="text-slate-500 text-xs">Automated deploy on every merge to main. Rolls back if /health fails post-deploy.</p>
    </div>

    <div class="bg-slate-900 rounded-xl border border-slate-800 p-6">
      <div class="flex items-start justify-between mb-4">
        <div>
          <h2 class="text-xl font-semibold text-slate-100">Rollback &mdash; Manual Traffic Re-route</h2>
          <p class="text-slate-400 text-sm mt-1 font-mono">.github/workflows/rollback.yml</p>
        </div>
        <span class="inline-flex items-center gap-1.5 bg-amber-900/60 text-amber-300 text-xs px-3 py-1.5 rounded-full font-medium">
          <span class="w-1.5 h-1.5 rounded-full bg-amber-400 inline-block"></span>
          manual
        </span>
      </div>
      <div class="grid grid-cols-2 gap-4 mb-5 text-sm">
        <div class="bg-slate-800 rounded-lg p-3">
          <p class="text-slate-400 text-xs uppercase tracking-wider mb-1">Trigger</p>
          <p class="text-violet-300 font-mono">workflow_dispatch</p>
        </div>
        <div class="bg-slate-800 rounded-lg p-3">
          <p class="text-slate-400 text-xs uppercase tracking-wider mb-1">Input</p>
          <p class="text-slate-300 font-mono text-xs">previous_revision (required)</p>
        </div>
      </div>
      <div class="mb-4">
        <p class="text-slate-400 text-xs uppercase tracking-wider mb-2">Steps — rollback</p>
        <div class="bg-slate-800 rounded-lg p-3">
          <ol class="list-decimal list-inside text-slate-400 text-xs space-y-0.5">
            <li>GCP auth + Cloud SDK</li>
            <li>verify named revision exists</li>
            <li>route 100% traffic to that revision</li>
            <li>smoke test GET /health on rolled-back revision</li>
          </ol>
        </div>
      </div>
      <p class="text-slate-500 text-xs">Operator-triggered: re-routes Cloud Run traffic to any named prior revision. Input: <code class="bg-slate-700 px-1 rounded">previous_revision</code>.</p>
    </div>

  </div>

  <section class="mt-10 bg-slate-900 rounded-lg p-6 border border-slate-800">
    <h2 class="text-lg font-semibold mb-3">Required GitHub Secrets</h2>
    <table class="w-full text-sm">
      <thead class="text-slate-400 text-xs uppercase tracking-wider">
        <tr>
          <th class="text-left py-2 pr-6">Secret</th>
          <th class="text-left py-2">Description</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-800 text-slate-300">
        <tr><td class="py-2 pr-6 font-mono text-xs text-violet-300">GCP_PROJECT_ID</td><td class="py-2 text-xs text-slate-400">Google Cloud project ID</td></tr>
        <tr><td class="py-2 pr-6 font-mono text-xs text-violet-300">GCP_REGION</td><td class="py-2 text-xs text-slate-400">Cloud Run region (e.g. us-central1)</td></tr>
        <tr><td class="py-2 pr-6 font-mono text-xs text-violet-300">GCP_SA_KEY</td><td class="py-2 text-xs text-slate-400">Service account JSON with Cloud Run Admin + Storage Writer</td></tr>
      </tbody>
    </table>
  </section>

  <footer class="text-slate-600 text-xs border-t border-slate-800 pt-6 mt-10">
    <p>Central Core &middot; 6amMart Microservices Migration &middot; GitHub Actions CI/CD</p>
    <div class="flex gap-4 mt-2">
      <a href="/" class="hover:text-slate-400">Home</a>
      <a href="/architecture" class="hover:text-slate-400">Architecture</a>
      <a href="/gateway" class="hover:text-slate-400">Gateway</a>
      <a href="/registry" class="hover:text-slate-400">Registry</a>
    </div>
  </footer>

</div>
</body>
</html>
