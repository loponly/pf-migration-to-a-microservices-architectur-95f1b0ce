<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Kong Gateway Routing Table — 6amMart Central Core</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen">
<div class="max-w-6xl mx-auto px-6 py-12">

  <header class="mb-10">
    <p class="text-emerald-400 text-sm uppercase tracking-wider mb-2">Gateway Simulation · Phase 0 · F9</p>
    <h1 class="text-4xl font-bold mb-3">Kong API Gateway Routing Table</h1>
    <p class="text-slate-400 max-w-3xl">
      In production Kong is the sole entry point for all external clients — React panels,
      Flutter apps, and classified/user websites. This page renders the routing table that
      <code class="bg-slate-800 px-1 rounded text-emerald-300">kong/kong.declarative.yml</code>
      encodes. All routes apply JWT validation, rate-limiting, and CORS unless noted.
    </p>
  </header>

  {{-- Client registry --}}
  <section class="mb-12">
    <h2 class="text-2xl font-semibold mb-6">Client Registry</h2>
    <div class="overflow-x-auto rounded-lg border border-slate-800">
      <table class="w-full text-sm">
        <thead class="bg-slate-800 text-slate-300 uppercase text-xs tracking-wider">
          <tr>
            <th class="px-4 py-3 text-left">Client Type</th>
            <th class="px-4 py-3 text-left">Description</th>
            <th class="px-4 py-3 text-left">Base Path</th>
            <th class="px-4 py-3 text-left">Upstream Module</th>
            <th class="px-4 py-3 text-left">Upstream Host</th>
            <th class="px-4 py-3 text-left">Required Realm</th>
            <th class="px-4 py-3 text-left">Plugins</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
          @foreach($clients as $client)
          <tr class="hover:bg-slate-900 transition-colors">
            <td class="px-4 py-3 font-mono text-emerald-300 whitespace-nowrap">{{ $client['client_type'] }}</td>
            <td class="px-4 py-3 text-slate-300">{{ $client['description'] }}</td>
            <td class="px-4 py-3 font-mono text-sky-300 whitespace-nowrap">{{ $client['base_path'] }}</td>
            <td class="px-4 py-3 font-mono text-amber-300 whitespace-nowrap">{{ $client['upstream_module'] }}</td>
            <td class="px-4 py-3 font-mono text-slate-400 text-xs whitespace-nowrap">{{ $client['upstream_host'] }}</td>
            <td class="px-4 py-3">
              @if($client['required_realm'])
                <span class="bg-violet-900 text-violet-200 text-xs px-2 py-0.5 rounded">{{ $client['required_realm'] }}</span>
              @else
                <span class="text-slate-600 text-xs">public</span>
              @endif
            </td>
            <td class="px-4 py-3">
              <div class="flex flex-wrap gap-1">
                @foreach($client['plugins_applied'] as $plugin)
                  <span class="bg-slate-700 text-slate-300 text-xs px-1.5 py-0.5 rounded">{{ $plugin }}</span>
                @endforeach
              </div>
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </section>

  {{-- Full routing rules --}}
  <section class="mb-12">
    <h2 class="text-2xl font-semibold mb-6">All Routing Rules (longest-prefix match)</h2>
    <div class="overflow-x-auto rounded-lg border border-slate-800">
      <table class="w-full text-sm">
        <thead class="bg-slate-800 text-slate-300 uppercase text-xs tracking-wider">
          <tr>
            <th class="px-4 py-3 text-left">Path Prefix</th>
            <th class="px-4 py-3 text-left">Upstream Host</th>
            <th class="px-4 py-3 text-left">Module</th>
            <th class="px-4 py-3 text-left">Client Type</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
          @foreach($routingRules as $rule)
          <tr class="hover:bg-slate-900 transition-colors">
            <td class="px-4 py-3 font-mono text-sky-300 whitespace-nowrap">{{ $rule['path_prefix'] }}</td>
            <td class="px-4 py-3 font-mono text-slate-400 text-xs whitespace-nowrap">{{ $rule['upstream_host'] }}</td>
            <td class="px-4 py-3 font-mono text-amber-300">{{ $rule['upstream_module'] }}</td>
            <td class="px-4 py-3 text-slate-300 text-xs">{{ $rule['client_type'] }}</td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </section>

  {{-- Live resolve widget --}}
  <section class="mb-12 bg-slate-900 rounded-lg p-6 border border-slate-800">
    <h2 class="text-xl font-semibold mb-4">Upstream Resolver</h2>
    <p class="text-slate-400 text-sm mb-4">
      Try the live API: <code class="text-emerald-300 bg-slate-800 px-1 rounded">GET /api/v1/gateway/upstream-resolve?path=/seller-panel</code>
    </p>
    <ul class="space-y-2 text-sm font-mono">
      <li><span class="text-emerald-400">GET </span><a class="text-sky-300 hover:underline" href="/api/v1/gateway/clients">/api/v1/gateway/clients</a></li>
      <li><span class="text-emerald-400">GET </span><a class="text-sky-300 hover:underline" href="/api/v1/gateway/upstream-resolve?path=/seller-panel">/api/v1/gateway/upstream-resolve?path=/seller-panel</a></li>
      <li><span class="text-emerald-400">GET </span><a class="text-sky-300 hover:underline" href="/api/v1/gateway/upstream-resolve?path=/api/v1/orders">/api/v1/gateway/upstream-resolve?path=/api/v1/orders</a></li>
      <li><span class="text-emerald-400">GET </span><a class="text-sky-300 hover:underline" href="/api/v1/gateway/upstream-resolve?path=/backoffice">/api/v1/gateway/upstream-resolve?path=/backoffice</a></li>
    </ul>
  </section>

  <footer class="text-slate-600 text-sm border-t border-slate-800 pt-6">
    <p>Kong config artifact: <code class="text-slate-400">kong/kong.declarative.yml</code> · Phase 1 production load target</p>
    <p class="mt-1">Central Core — Strangler Fig PoC · Laravel 13 / PHP 8.3</p>
  </footer>
</div>
</body>
</html>
