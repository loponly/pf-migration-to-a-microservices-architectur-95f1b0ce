<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>6amMart — Phase Zero Architecture Document</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://cdn.tailwindcss.com"></script>
<style>
  .badge-active   { @apply inline-block px-2 py-0.5 rounded text-xs font-semibold bg-emerald-900 text-emerald-300; }
  .badge-pending  { @apply inline-block px-2 py-0.5 rounded text-xs font-semibold bg-amber-900 text-amber-300; }
  .badge-strong   { @apply inline-block px-2 py-0.5 rounded text-xs font-semibold bg-sky-900 text-sky-300; }
  .badge-eventual { @apply inline-block px-2 py-0.5 rounded text-xs font-semibold bg-violet-900 text-violet-300; }
</style>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen">
<div class="max-w-6xl mx-auto px-6 py-12">

  {{-- Header --}}
  <header class="mb-10">
    <p class="text-emerald-400 text-sm uppercase tracking-wider mb-2">
      {{ $document['phase'] }} &middot; Status: <span class="font-semibold">{{ $document['status'] }}</span> &middot; {{ $document['published_at'] }}
    </p>
    <h1 class="text-4xl font-bold mb-3">6amMart Architecture Document</h1>
    <p class="text-slate-400 max-w-3xl">{{ $document['description'] }}</p>
    <div class="mt-4 flex gap-4 text-sm">
      <a href="/api/v1/architecture/bounded-contexts" class="text-sky-400 hover:underline">JSON endpoint &rarr;</a>
      <a href="/api/v1/modules" class="text-sky-400 hover:underline">Module registry &rarr;</a>
      <a href="/api/v1/audit" class="text-sky-400 hover:underline">Audit log &rarr;</a>
    </div>
  </header>

  {{-- Table of Contents --}}
  <nav class="mb-10 bg-slate-900 rounded-lg p-5 border border-slate-800">
    <h2 class="text-base font-semibold mb-3 text-slate-300">Contents</h2>
    <ol class="list-decimal list-inside space-y-1 text-sm text-sky-400">
      <li><a href="#bounded-contexts" class="hover:underline">Bounded Contexts ({{ count($document['bounded_contexts']) }})</a></li>
      <li><a href="#service-boundaries" class="hover:underline">Service Boundaries ({{ count($document['service_boundaries']) }})</a></li>
      <li><a href="#api-contracts" class="hover:underline">API Contracts ({{ count($document['api_contracts']) }})</a></li>
      <li><a href="#data-ownership" class="hover:underline">Data Ownership Map ({{ count($document['data_ownership_map']) }} modules)</a></li>
    </ol>
  </nav>

  {{-- Section 1: Bounded Contexts --}}
  <section id="bounded-contexts" class="mb-14">
    <h2 class="text-2xl font-bold mb-6 border-b border-slate-800 pb-3">1. Bounded Contexts</h2>
    <div class="grid gap-6">
      @foreach ($document['bounded_contexts'] as $bc)
      <div class="bg-slate-900 rounded-lg p-6 border border-slate-800">
        <div class="flex items-start justify-between mb-3">
          <div>
            <span class="text-xs font-mono text-slate-500 mr-2">{{ $bc['id'] }}</span>
            <span class="text-lg font-semibold">{{ $bc['name'] }}</span>
            <code class="ml-2 text-xs text-slate-400 bg-slate-800 px-1.5 py-0.5 rounded">{{ $bc['slug'] }}</code>
          </div>
          <span class="{{ $bc['extraction_status'] === 'active_module' ? 'bg-emerald-900 text-emerald-300' : 'bg-amber-900 text-amber-300' }} inline-block px-2 py-0.5 rounded text-xs font-semibold">
            {{ $bc['extraction_status'] === 'active_module' ? 'Active Module' : 'Pending Extraction' }}
          </span>
        </div>
        <p class="text-slate-400 text-sm mb-4">{{ $bc['description'] }}</p>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
          <div>
            <p class="text-slate-500 text-xs uppercase tracking-wider mb-1">Aggregate Roots</p>
            <div class="flex flex-wrap gap-1">
              @foreach ($bc['aggregate_roots'] as $root)
              <code class="bg-slate-800 text-sky-300 px-1.5 py-0.5 rounded text-xs">{{ $root }}</code>
              @endforeach
            </div>
          </div>
          <div>
            <p class="text-slate-500 text-xs uppercase tracking-wider mb-1">Domain Events</p>
            <div class="flex flex-wrap gap-1">
              @foreach ($bc['domain_events'] as $event)
              <code class="bg-slate-800 text-violet-300 px-1.5 py-0.5 rounded text-xs">{{ $event }}</code>
              @endforeach
            </div>
          </div>
          <div>
            <p class="text-slate-500 text-xs uppercase tracking-wider mb-1">Owns Tables</p>
            <div class="flex flex-wrap gap-1">
              @foreach ($bc['owns_tables'] as $tbl)
              <code class="bg-slate-800 text-emerald-300 px-1.5 py-0.5 rounded text-xs">{{ $tbl }}</code>
              @endforeach
            </div>
          </div>
          <div>
            <p class="text-slate-500 text-xs uppercase tracking-wider mb-1">External Dependencies</p>
            <div class="flex flex-wrap gap-1">
              @foreach ($bc['external_dependencies'] as $dep)
              <span class="bg-slate-800 text-amber-300 px-1.5 py-0.5 rounded text-xs">{{ $dep }}</span>
              @endforeach
            </div>
          </div>
        </div>
      </div>
      @endforeach
    </div>
  </section>

  {{-- Section 2: Service Boundaries --}}
  <section id="service-boundaries" class="mb-14">
    <h2 class="text-2xl font-bold mb-6 border-b border-slate-800 pb-3">2. Service Boundaries</h2>
    <div class="overflow-x-auto">
      <table class="w-full text-sm border-collapse">
        <thead>
          <tr class="text-left text-slate-400 text-xs uppercase tracking-wider border-b border-slate-800">
            <th class="py-3 pr-4">Service</th>
            <th class="py-3 pr-4">Role</th>
            <th class="py-3 pr-4">Communication</th>
            <th class="py-3 pr-4">Deployed As</th>
            <th class="py-3">Persistence</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($document['service_boundaries'] as $sb)
          <tr class="border-b border-slate-800 hover:bg-slate-900">
            <td class="py-3 pr-4">
              <code class="text-sky-300 font-mono text-xs">{{ $sb['service'] }}</code>
            </td>
            <td class="py-3 pr-4 text-slate-400 text-xs max-w-xs">{{ $sb['role'] }}</td>
            <td class="py-3 pr-4 text-slate-400 text-xs">{{ $sb['communication_style'] }}</td>
            <td class="py-3 pr-4 text-slate-400 text-xs">{{ $sb['deployed_as'] }}</td>
            <td class="py-3 text-slate-400 text-xs">{{ $sb['persistence'] }}</td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </section>

  {{-- Section 3: API Contracts --}}
  <section id="api-contracts" class="mb-14">
    <h2 class="text-2xl font-bold mb-6 border-b border-slate-800 pb-3">3. API Contracts</h2>
    <div class="overflow-x-auto">
      <table class="w-full text-sm border-collapse">
        <thead>
          <tr class="text-left text-slate-400 text-xs uppercase tracking-wider border-b border-slate-800">
            <th class="py-3 pr-4">Context</th>
            <th class="py-3 pr-4">Method</th>
            <th class="py-3 pr-4">Path</th>
            <th class="py-3">Response</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($document['api_contracts'] as $contract)
          <tr class="border-b border-slate-800 hover:bg-slate-900">
            <td class="py-2 pr-4">
              <code class="text-slate-400 text-xs">{{ $contract['context'] }}</code>
            </td>
            <td class="py-2 pr-4">
              <span class="font-mono text-xs font-bold {{ in_array($contract['method'], ['POST','PUT','DELETE']) ? 'text-amber-400' : 'text-emerald-400' }}">
                {{ $contract['method'] }}
              </span>
            </td>
            <td class="py-2 pr-4">
              <code class="text-sky-300 text-xs">{{ $contract['path'] }}</code>
            </td>
            <td class="py-2 text-slate-400 text-xs font-mono">{{ $contract['response'] }}</td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </section>

  {{-- Section 4: Data Ownership Map --}}
  <section id="data-ownership" class="mb-14">
    <h2 class="text-2xl font-bold mb-6 border-b border-slate-800 pb-3">4. Data Ownership Map</h2>

    <div class="mb-4 flex gap-4 text-xs">
      <span class="bg-emerald-900 text-emerald-300 px-2 py-1 rounded">Active Module</span>
      <span class="bg-amber-900 text-amber-300 px-2 py-1 rounded">Pending Extraction</span>
      <span class="bg-sky-900 text-sky-300 px-2 py-1 rounded">Strong Consistency</span>
      <span class="bg-violet-900 text-violet-300 px-2 py-1 rounded">Eventual Consistency</span>
    </div>

    <div class="grid gap-5">
      @foreach ($document['data_ownership_map'] as $entry)
      <div class="bg-slate-900 rounded-lg p-5 border border-slate-800">
        <div class="flex items-center gap-3 mb-3">
          <span class="{{ $entry['extraction_status'] === 'active_module' ? 'bg-emerald-900 text-emerald-300' : 'bg-amber-900 text-amber-300' }} px-2 py-0.5 rounded text-xs font-semibold">
            {{ $entry['extraction_status'] === 'active_module' ? 'Active' : 'Pending' }}
          </span>
          <span class="{{ $entry['consistency_model'] === 'strong' ? 'bg-sky-900 text-sky-300' : 'bg-violet-900 text-violet-300' }} px-2 py-0.5 rounded text-xs font-semibold">
            {{ ucfirst($entry['consistency_model']) }}
          </span>
          <code class="text-xs text-slate-500">{{ $entry['bounded_context_id'] }}</code>
          <span class="font-semibold text-slate-100">{{ $entry['module_name'] }}</span>
          <code class="text-xs text-slate-400 bg-slate-800 px-1.5 py-0.5 rounded">{{ $entry['module_slug'] }}</code>
          <span class="text-xs uppercase text-slate-500">{{ $entry['data_classification'] }}</span>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs mb-3">
          <div>
            <p class="text-slate-500 uppercase tracking-wider mb-1">Owns Tables</p>
            <div class="flex flex-wrap gap-1">
              @foreach ($entry['owns_tables'] as $tbl)
              <code class="bg-slate-800 text-emerald-300 px-1 py-0.5 rounded">{{ $tbl }}</code>
              @endforeach
            </div>
          </div>
          <div>
            <p class="text-slate-500 uppercase tracking-wider mb-1">Reads From</p>
            <div class="flex flex-wrap gap-1">
              @if (count($entry['reads_from']) === 0)
              <span class="text-slate-600 italic">none</span>
              @else
              @foreach ($entry['reads_from'] as $tbl)
              <code class="bg-slate-800 text-sky-300 px-1 py-0.5 rounded">{{ $tbl }}</code>
              @endforeach
              @endif
            </div>
          </div>
          <div>
            <p class="text-slate-500 uppercase tracking-wider mb-1">Writes To</p>
            <div class="flex flex-wrap gap-1">
              @foreach ($entry['writes_to'] as $tbl)
              <code class="bg-slate-800 text-amber-300 px-1 py-0.5 rounded">{{ $tbl }}</code>
              @endforeach
            </div>
          </div>
        </div>
        <p class="text-slate-500 text-xs italic">{{ $entry['notes'] }}</p>
      </div>
      @endforeach
    </div>
  </section>

  <footer class="text-xs text-slate-600 border-t border-slate-800 pt-6">
    Schema version {{ $document['schema_version'] }} &middot; Generated by Central Core &middot;
    <a href="/api/v1/architecture/bounded-contexts" class="text-sky-700 hover:underline">Raw JSON</a>
  </footer>
</div>
</body>
</html>
