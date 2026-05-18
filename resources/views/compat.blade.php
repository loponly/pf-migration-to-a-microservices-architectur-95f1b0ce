<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Compat — Pre-migration Path Preservation — 6amMart Central Core</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen">
<div class="max-w-7xl mx-auto px-6 py-12">

  <header class="mb-10">
    <p class="text-emerald-400 text-sm uppercase tracking-wider mb-2">Compatibility Audit · Story S10</p>
    <h1 class="text-4xl font-bold mb-3">Pre-migration Path Preservation</h1>
    <p class="text-slate-400 max-w-3xl">
      Kong must preserve every path prefix listed below without modification to HTTP status codes
      or response envelope shape. The Diff panel compares this canonical list against
      <code class="bg-slate-800 px-1 rounded text-emerald-300">kong/kong.declarative.yml</code>.
    </p>
    <div class="mt-4 flex gap-4 text-sm">
      <a href="/api/v1/compat/preserved-paths" target="_blank"
         class="bg-slate-800 hover:bg-slate-700 px-3 py-1.5 rounded text-emerald-300 font-mono">
        GET /api/v1/compat/preserved-paths
      </a>
      <a href="/api/v1/compat/diff" target="_blank"
         class="bg-slate-800 hover:bg-slate-700 px-3 py-1.5 rounded text-sky-300 font-mono">
        GET /api/v1/compat/diff
      </a>
    </div>
  </header>

  {{-- Diff status banner --}}
  <section class="mb-10">
    <h2 class="text-2xl font-semibold mb-4">Drift Status</h2>
    @if($diffResult['status'] === 'clean')
      <div class="flex items-center gap-3 bg-emerald-900/40 border border-emerald-700 rounded-lg px-6 py-4">
        <span class="text-emerald-400 text-2xl">&#10003;</span>
        <div>
          <p class="font-semibold text-emerald-300">No drift detected</p>
          <p class="text-slate-400 text-sm mt-0.5">
            All {{ $diffResult['total_canonical'] }} canonical path prefixes are present in
            <span class="font-mono text-slate-300">kong/kong.declarative.yml</span>.
            Clients will experience zero breakage.
          </p>
        </div>
      </div>
    @else
      <div class="flex items-start gap-3 bg-red-900/40 border border-red-700 rounded-lg px-6 py-4">
        <span class="text-red-400 text-2xl">&#9888;</span>
        <div>
          <p class="font-semibold text-red-300">{{ $diffResult['drift_count'] }} path(s) missing from Kong config</p>
          <p class="text-slate-400 text-sm mt-0.5">{{ $diffResult['note'] }}</p>
          <ul class="mt-2 space-y-1">
            @foreach($diffResult['drift'] as $item)
              <li class="font-mono text-red-200 text-sm">
                {{ $item['path_prefix'] }}
                <span class="text-slate-500 ml-2">({{ $item['upstream_module'] }})</span>
              </li>
            @endforeach
          </ul>
        </div>
      </div>
    @endif
  </section>

  {{-- Preserved paths table --}}
  <section>
    <h2 class="text-2xl font-semibold mb-4">Canonical Preserved Paths</h2>
    <p class="text-slate-400 text-sm mb-6">
      {{ count($paths) }} path prefixes · Kong must route each without altering the response contract.
    </p>
    <div class="overflow-x-auto rounded-lg border border-slate-800">
      <table class="w-full text-sm">
        <thead class="bg-slate-800 text-slate-300 uppercase text-xs tracking-wider">
          <tr>
            <th class="px-4 py-3 text-left">Path Prefix</th>
            <th class="px-4 py-3 text-left">Client</th>
            <th class="px-4 py-3 text-left">Upstream Module</th>
            <th class="px-4 py-3 text-left">Upstream Host</th>
            <th class="px-4 py-3 text-left">Response Format</th>
            <th class="px-4 py-3 text-left">Auth</th>
            <th class="px-4 py-3 text-left">Notes</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
          @foreach($paths as $p)
          <tr class="hover:bg-slate-900 transition-colors">
            <td class="px-4 py-3 font-mono text-emerald-300 whitespace-nowrap">{{ $p['path_prefix'] }}</td>
            <td class="px-4 py-3 font-mono text-sky-300 whitespace-nowrap text-xs">{{ $p['client'] }}</td>
            <td class="px-4 py-3 font-mono text-amber-300 whitespace-nowrap text-xs">{{ $p['upstream_module'] }}</td>
            <td class="px-4 py-3 font-mono text-slate-400 whitespace-nowrap text-xs">{{ $p['upstream_host'] }}</td>
            <td class="px-4 py-3 text-slate-300 text-xs">{{ $p['response_contract']['format'] }}</td>
            <td class="px-4 py-3 text-xs">
              @if(isset($p['response_contract']['auth']))
                <span class="bg-violet-900 text-violet-200 px-2 py-0.5 rounded">{{ $p['response_contract']['auth'] }}</span>
              @else
                <span class="text-slate-500">none</span>
              @endif
            </td>
            <td class="px-4 py-3 text-slate-400 text-xs max-w-xs">{{ $p['notes'] }}</td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </section>

  <footer class="mt-16 pt-8 border-t border-slate-800 text-slate-600 text-xs">
    6amMart Central Core · Phase Zero · Pre-migration compatibility audit ·
    <a href="/api/v1/compat/preserved-paths" class="underline hover:text-slate-400">JSON API</a>
  </footer>

</div>
</body>
</html>
