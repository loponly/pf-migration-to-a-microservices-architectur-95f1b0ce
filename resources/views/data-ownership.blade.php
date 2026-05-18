<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>6amMart — Data Ownership Map</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen">
<div class="max-w-7xl mx-auto px-6 py-12">

  <header class="mb-10">
    <p class="text-emerald-400 text-sm uppercase tracking-wider mb-2">Phase Zero &mdash; Architecture Design</p>
    <h1 class="text-4xl font-bold mb-3">Data Ownership Map</h1>
    <p class="text-slate-400 max-w-3xl">Each domain entity (database table) must have exactly one owning service. This page validates single-owner invariants and lists all consumers.</p>
    <div class="mt-4 flex gap-4 text-sm">
      <a href="/api/v1/architecture/data-ownership" class="text-sky-400 hover:underline">JSON endpoint &rarr;</a>
      <a href="/architecture" class="text-sky-400 hover:underline">Full architecture doc &rarr;</a>
      <a href="/architecture/api-contracts" class="text-sky-400 hover:underline">API contracts &rarr;</a>
    </div>
  </header>

  @if (count($conflicts) > 0)
  <div class="mb-8 bg-red-950 border border-red-700 rounded-lg p-5">
    <h2 class="text-red-400 font-semibold text-lg mb-3">Ownership Conflicts Detected ({{ count($conflicts) }})</h2>
    <ul class="space-y-2 text-sm">
      @foreach ($conflicts as $c)
      <li class="text-red-300">
        Table <code class="bg-red-900 px-1.5 py-0.5 rounded text-xs">{{ $c['table'] }}</code>
        is claimed by multiple services: <strong>{{ implode(', ', $c['owners']) }}</strong>
      </li>
      @endforeach
    </ul>
  </div>
  @else
  <div class="mb-8 bg-emerald-950 border border-emerald-700 rounded-lg px-5 py-3 text-emerald-300 text-sm font-medium">
    Single-owner invariant satisfied — no conflicts detected across {{ array_sum(array_map(fn($m) => count($m['owns_tables']), $map)) }} entities.
  </div>
  @endif

  <div class="overflow-x-auto rounded-lg border border-slate-800">
    <table class="w-full text-sm">
      <thead>
        <tr class="bg-slate-900 text-slate-400 text-xs uppercase tracking-wider">
          <th class="px-4 py-3 text-left">Entity (Table)</th>
          <th class="px-4 py-3 text-left">Owning Service</th>
          <th class="px-4 py-3 text-left">Bounded Context</th>
          <th class="px-4 py-3 text-left">Consumers (reads from)</th>
          <th class="px-4 py-3 text-left">Classification</th>
          <th class="px-4 py-3 text-left">Consistency</th>
          <th class="px-4 py-3 text-left">Status</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-800">
        @foreach ($map as $module)
          @foreach ($module['owns_tables'] as $table)
          <tr class="hover:bg-slate-900 transition-colors">
            <td class="px-4 py-3">
              <code class="text-sky-300 bg-slate-800 px-1.5 py-0.5 rounded text-xs">{{ $table }}</code>
            </td>
            <td class="px-4 py-3 font-medium text-slate-200">{{ $module['module_name'] }}</td>
            <td class="px-4 py-3">
              <span class="font-mono text-xs text-slate-400">{{ $module['bounded_context_id'] }}</span>
            </td>
            <td class="px-4 py-3">
              @if (count($module['reads_from']) > 0)
                <div class="flex flex-wrap gap-1">
                  @foreach ($module['reads_from'] as $dep)
                  <code class="bg-slate-800 text-violet-300 px-1 py-0.5 rounded text-xs">{{ $dep }}</code>
                  @endforeach
                </div>
              @else
                <span class="text-slate-600 text-xs">none</span>
              @endif
            </td>
            <td class="px-4 py-3">
              @php
                $classColors = [
                  'pii'           => 'bg-red-900 text-red-300',
                  'financial'     => 'bg-amber-900 text-amber-300',
                  'business'      => 'bg-sky-900 text-sky-300',
                  'operational'   => 'bg-indigo-900 text-indigo-300',
                  'content'       => 'bg-violet-900 text-violet-300',
                  'configuration' => 'bg-teal-900 text-teal-300',
                  'internal'      => 'bg-slate-700 text-slate-300',
                ];
                $cls = $classColors[$module['data_classification']] ?? 'bg-slate-700 text-slate-300';
              @endphp
              <span class="inline-block px-2 py-0.5 rounded text-xs font-semibold {{ $cls }}">{{ $module['data_classification'] }}</span>
            </td>
            <td class="px-4 py-3">
              @if ($module['consistency_model'] === 'strong')
              <span class="inline-block px-2 py-0.5 rounded text-xs font-semibold bg-sky-900 text-sky-300">strong</span>
              @else
              <span class="inline-block px-2 py-0.5 rounded text-xs font-semibold bg-violet-900 text-violet-300">eventual</span>
              @endif
            </td>
            <td class="px-4 py-3">
              @if ($module['extraction_status'] === 'active_module')
              <span class="inline-block px-2 py-0.5 rounded text-xs font-semibold bg-emerald-900 text-emerald-300">active</span>
              @else
              <span class="inline-block px-2 py-0.5 rounded text-xs font-semibold bg-amber-900 text-amber-300">pending</span>
              @endif
            </td>
          </tr>
          @endforeach
        @endforeach
      </tbody>
    </table>
  </div>

  <div class="mt-10 grid gap-5">
    @foreach ($map as $module)
    <div class="bg-slate-900 rounded-lg p-5 border border-slate-800">
      <div class="flex items-start justify-between mb-2">
        <div>
          <span class="font-semibold text-slate-100">{{ $module['module_name'] }}</span>
          <span class="ml-2 font-mono text-xs text-slate-500">{{ $module['bounded_context_id'] }}</span>
        </div>
        @if ($module['extraction_status'] === 'active_module')
        <span class="inline-block px-2 py-0.5 rounded text-xs font-semibold bg-emerald-900 text-emerald-300">active</span>
        @else
        <span class="inline-block px-2 py-0.5 rounded text-xs font-semibold bg-amber-900 text-amber-300">pending</span>
        @endif
      </div>
      <p class="text-slate-400 text-sm mb-3">{{ $module['notes'] }}</p>
      <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
        <div>
          <p class="text-slate-500 uppercase tracking-wider mb-1">Owns Tables</p>
          <div class="flex flex-wrap gap-1">
            @foreach ($module['owns_tables'] as $t)
            <code class="bg-slate-800 text-sky-300 px-1.5 py-0.5 rounded">{{ $t }}</code>
            @endforeach
          </div>
        </div>
        <div>
          <p class="text-slate-500 uppercase tracking-wider mb-1">Reads From</p>
          @if (count($module['reads_from']) > 0)
          <div class="flex flex-wrap gap-1">
            @foreach ($module['reads_from'] as $t)
            <code class="bg-slate-800 text-violet-300 px-1.5 py-0.5 rounded">{{ $t }}</code>
            @endforeach
          </div>
          @else
          <span class="text-slate-600">none</span>
          @endif
        </div>
        <div>
          <p class="text-slate-500 uppercase tracking-wider mb-1">Writes To</p>
          <div class="flex flex-wrap gap-1">
            @foreach ($module['writes_to'] as $t)
            <code class="bg-slate-800 text-emerald-300 px-1.5 py-0.5 rounded">{{ $t }}</code>
            @endforeach
          </div>
        </div>
      </div>
    </div>
    @endforeach
  </div>

</div>
</body>
</html>
