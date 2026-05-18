<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>6amMart — API Contract Specifications</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen">
<div class="max-w-6xl mx-auto px-6 py-12">

  <header class="mb-10">
    <p class="text-emerald-400 text-sm uppercase tracking-wider mb-2">Phase Zero &mdash; Architecture Design</p>
    <h1 class="text-4xl font-bold mb-3">API Contract Specifications</h1>
    <p class="text-slate-400 max-w-3xl">Every cross-service interaction defined as an explicit contract — one entry per service-to-service endpoint, with method, path, and request/response schema reference.</p>
    <div class="mt-4 flex gap-4 text-sm">
      <a href="/api/v1/architecture/api-contracts" class="text-sky-400 hover:underline">JSON endpoint &rarr;</a>
      <a href="/architecture" class="text-sky-400 hover:underline">Full architecture doc &rarr;</a>
      <a href="/architecture/data-ownership" class="text-sky-400 hover:underline">Data ownership map &rarr;</a>
    </div>
  </header>

  @php
    $methodColors = [
      'GET'    => 'bg-emerald-900 text-emerald-300',
      'POST'   => 'bg-sky-900 text-sky-300',
      'PUT'    => 'bg-amber-900 text-amber-300',
      'PATCH'  => 'bg-orange-900 text-orange-300',
      'DELETE' => 'bg-red-900 text-red-300',
    ];
    $totalContracts = array_sum(array_map('count', $grouped));
  @endphp

  <div class="mb-8 flex gap-6 text-sm">
    <div class="bg-slate-900 border border-slate-800 rounded-lg px-5 py-3">
      <p class="text-slate-500 text-xs uppercase tracking-wider mb-1">Services</p>
      <p class="text-2xl font-bold text-slate-100">{{ count($grouped) }}</p>
    </div>
    <div class="bg-slate-900 border border-slate-800 rounded-lg px-5 py-3">
      <p class="text-slate-500 text-xs uppercase tracking-wider mb-1">Total Contracts</p>
      <p class="text-2xl font-bold text-slate-100">{{ $totalContracts }}</p>
    </div>
  </div>

  <div class="space-y-10">
    @foreach ($grouped as $service => $contracts)
    <section>
      <div class="flex items-center gap-3 mb-4 border-b border-slate-800 pb-3">
        <h2 class="text-xl font-bold text-slate-100">{{ $service }}</h2>
        <span class="inline-block px-2 py-0.5 rounded text-xs font-semibold bg-slate-700 text-slate-300">{{ count($contracts) }} endpoint{{ count($contracts) !== 1 ? 's' : '' }}</span>
      </div>
      <div class="overflow-x-auto rounded-lg border border-slate-800">
        <table class="w-full text-sm">
          <thead>
            <tr class="bg-slate-900 text-slate-400 text-xs uppercase tracking-wider">
              <th class="px-4 py-3 text-left w-20">Method</th>
              <th class="px-4 py-3 text-left">Path</th>
              <th class="px-4 py-3 text-left">Response Schema</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-800">
            @foreach ($contracts as $contract)
            <tr class="hover:bg-slate-900 transition-colors">
              <td class="px-4 py-3">
                @php $mc = $methodColors[$contract['method']] ?? 'bg-slate-700 text-slate-300'; @endphp
                <span class="inline-block px-2 py-0.5 rounded text-xs font-mono font-bold {{ $mc }}">{{ $contract['method'] }}</span>
              </td>
              <td class="px-4 py-3">
                <code class="text-slate-200 text-xs">{{ $contract['path'] }}</code>
              </td>
              <td class="px-4 py-3 text-slate-400 text-xs font-mono">{{ $contract['response'] }}</td>
            </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </section>
    @endforeach
  </div>

</div>
</body>
</html>
