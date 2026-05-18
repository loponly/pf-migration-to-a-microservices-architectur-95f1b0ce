<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Module Registry — 6amMart Central Core</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen">
<div class="max-w-6xl mx-auto px-6 py-12">

  <header class="mb-10">
    <p class="text-emerald-400 text-sm uppercase tracking-wider mb-2">Central Core · Module Registry · Phase 0</p>
    <h1 class="text-4xl font-bold mb-3">Module Registry Status Dashboard</h1>
    <p class="text-slate-400 max-w-3xl">
      Live snapshot of all registered microservice modules. The API Gateway (Kong) queries
      <code class="bg-slate-800 px-1 rounded text-emerald-300">GET /api/v1/modules/{slug}/routing</code>
      to resolve upstream hosts, API versions, and health state before forwarding requests.
      Module hosts push heartbeat updates via
      <code class="bg-slate-800 px-1 rounded text-emerald-300">POST /api/v1/modules/{slug}/heartbeat</code>.
    </p>
  </header>

  <section class="mb-8 flex gap-4 text-sm">
    <a href="/api/v1/modules" class="bg-slate-800 hover:bg-slate-700 px-4 py-2 rounded text-emerald-300 font-mono transition-colors">
      GET /api/v1/modules
    </a>
    <a href="/api/v1/modules?status=active" class="bg-slate-800 hover:bg-slate-700 px-4 py-2 rounded text-sky-300 font-mono transition-colors">
      GET /api/v1/modules?status=active
    </a>
  </section>

  <section class="mb-12">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-2xl font-semibold">Registered Modules</h2>
      <span class="text-slate-400 text-sm">{{ $modules->count() }} modules registered</span>
    </div>
    <div class="overflow-x-auto rounded-lg border border-slate-800">
      <table class="w-full text-sm">
        <thead class="bg-slate-800 text-slate-300 uppercase text-xs tracking-wider">
          <tr>
            <th class="px-4 py-3 text-left">Module</th>
            <th class="px-4 py-3 text-left">Slug</th>
            <th class="px-4 py-3 text-left">Internal URL</th>
            <th class="px-4 py-3 text-left">API Version</th>
            <th class="px-4 py-3 text-left">Capabilities</th>
            <th class="px-4 py-3 text-left">Health</th>
            <th class="px-4 py-3 text-left">State</th>
            <th class="px-4 py-3 text-left">Last Heartbeat</th>
            <th class="px-4 py-3 text-left">Routing</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
          @foreach($modules as $module)
          <tr class="hover:bg-slate-900 transition-colors">
            <td class="px-4 py-3 font-semibold text-slate-100 whitespace-nowrap">{{ $module->name }}</td>
            <td class="px-4 py-3 font-mono text-emerald-300 whitespace-nowrap">{{ $module->slug }}</td>
            <td class="px-4 py-3 font-mono text-slate-400 text-xs whitespace-nowrap">{{ $module->internal_url }}</td>
            <td class="px-4 py-3">
              <span class="bg-slate-700 text-slate-300 text-xs px-2 py-0.5 rounded font-mono">{{ $module->api_version }}</span>
            </td>
            <td class="px-4 py-3">
              <div class="flex flex-wrap gap-1">
                @if($module->capabilities)
                  @foreach($module->capabilities as $cap)
                    <span class="bg-slate-700 text-slate-300 text-xs px-1.5 py-0.5 rounded">{{ $cap }}</span>
                  @endforeach
                @else
                  <span class="text-slate-600 text-xs">—</span>
                @endif
              </div>
            </td>
            <td class="px-4 py-3">
              @if($module->health_status === 'healthy')
                <span class="inline-flex items-center gap-1.5 bg-emerald-900/60 text-emerald-300 text-xs px-2.5 py-1 rounded-full font-medium">
                  <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 inline-block"></span>
                  healthy
                </span>
              @elseif($module->health_status === 'degraded')
                <span class="inline-flex items-center gap-1.5 bg-amber-900/60 text-amber-300 text-xs px-2.5 py-1 rounded-full font-medium">
                  <span class="w-1.5 h-1.5 rounded-full bg-amber-400 inline-block"></span>
                  degraded
                </span>
              @elseif($module->health_status === 'down')
                <span class="inline-flex items-center gap-1.5 bg-red-900/60 text-red-300 text-xs px-2.5 py-1 rounded-full font-medium">
                  <span class="w-1.5 h-1.5 rounded-full bg-red-400 inline-block"></span>
                  down
                </span>
              @else
                <span class="inline-flex items-center gap-1.5 bg-slate-700 text-slate-400 text-xs px-2.5 py-1 rounded-full font-medium">
                  <span class="w-1.5 h-1.5 rounded-full bg-slate-500 inline-block"></span>
                  {{ $module->health_status ?? 'unknown' }}
                </span>
              @endif
            </td>
            <td class="px-4 py-3">
              @if($module->is_active)
                <span class="bg-emerald-900/40 text-emerald-400 text-xs px-2 py-0.5 rounded font-medium">active</span>
              @else
                <span class="bg-slate-700 text-slate-400 text-xs px-2 py-0.5 rounded font-medium">inactive</span>
              @endif
            </td>
            <td class="px-4 py-3 text-slate-400 text-xs whitespace-nowrap">
              {{ $module->last_health_check_at ? $module->last_health_check_at->diffForHumans() : '—' }}
            </td>
            <td class="px-4 py-3">
              <a href="/api/v1/modules/{{ $module->slug }}/routing"
                 class="text-sky-400 hover:text-sky-300 text-xs font-mono hover:underline transition-colors">
                /routing
              </a>
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </section>

  {{-- Heartbeat API reference --}}
  <section class="mb-12 bg-slate-900 rounded-lg p-6 border border-slate-800">
    <h2 class="text-xl font-semibold mb-4">Heartbeat API</h2>
    <p class="text-slate-400 text-sm mb-4">
      Module hosts push their current health status to the registry. Kong reads this data
      before routing decisions to apply circuit-breaker logic.
    </p>
    <div class="font-mono text-sm bg-slate-950 rounded p-4 border border-slate-700">
      <p class="text-amber-400 mb-1">POST /api/v1/modules/{slug}/heartbeat</p>
      <p class="text-slate-500">Content-Type: application/json</p>
      <p class="text-slate-300 mt-2">{ "status": "healthy" | "degraded" | "down" }</p>
    </div>
    <p class="text-slate-500 text-xs mt-3">
      Response: 200 { slug, health_status, last_health_check_at }
    </p>
  </section>

  <footer class="text-slate-600 text-xs border-t border-slate-800 pt-6">
    <p>Central Core · 6amMart Microservices Migration · Phase Zero prototype · SQLite in dev / PostgreSQL in production</p>
    <div class="flex gap-4 mt-2">
      <a href="/" class="hover:text-slate-400">Home</a>
      <a href="/architecture" class="hover:text-slate-400">Architecture</a>
      <a href="/gateway" class="hover:text-slate-400">Gateway</a>
      <a href="/auth" class="hover:text-slate-400">Auth</a>
    </div>
  </footer>
</div>
</body>
</html>
