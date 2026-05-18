<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Environments — 6amMart Central Core</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen">
<div class="max-w-7xl mx-auto px-6 py-12">

  <header class="mb-10">
    <p class="text-emerald-400 text-sm uppercase tracking-wider mb-2">Story S11 · F22 / F23</p>
    <h1 class="text-4xl font-bold mb-3">Container Environments</h1>
    <p class="text-slate-400">Docker Compose configuration comparison — Dev / Staging / Production.</p>
    <p class="mt-2 text-xs text-slate-500">
      Source:
      <span class="font-mono text-slate-400">GET /api/v1/environments</span>
    </p>
  </header>

  {{-- 3-column grid --}}
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-12">
    @foreach ($environments as $env)
    @php
      $accent = match($env['name']) {
        'dev'        => ['border' => 'border-sky-600',     'badge' => 'bg-sky-600',     'text' => 'text-sky-300'],
        'staging'    => ['border' => 'border-amber-500',   'badge' => 'bg-amber-500',   'text' => 'text-amber-300'],
        'production' => ['border' => 'border-rose-600',    'badge' => 'bg-rose-600',    'text' => 'text-rose-300'],
        default      => ['border' => 'border-slate-600',   'badge' => 'bg-slate-600',   'text' => 'text-slate-300'],
      };
    @endphp
    <div class="bg-slate-900 rounded-xl border {{ $accent['border'] }} border-2 flex flex-col overflow-hidden">

      {{-- Header --}}
      <div class="px-5 py-4 bg-slate-800 border-b {{ $accent['border'] }}">
        <span class="inline-block text-xs font-bold uppercase px-2 py-0.5 rounded {{ $accent['badge'] }} text-white mb-2">
          {{ $env['name'] }}
        </span>
        <h2 class="text-xl font-bold">{{ $env['label'] }}</h2>
        <p class="text-slate-400 text-sm mt-1">{{ $env['description'] }}</p>
      </div>

      {{-- Compose files --}}
      <div class="px-5 py-4 border-b border-slate-800">
        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Compose Files</h3>
        <p class="font-mono text-xs {{ $accent['text'] }}">{{ $env['compose_file'] }}</p>
        <p class="font-mono text-xs text-slate-400 mt-1">{{ $env['env_file'] }}</p>
      </div>

      {{-- Config differences --}}
      <div class="px-5 py-4 border-b border-slate-800 flex-1">
        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-3">Configuration</h3>
        <table class="w-full text-xs">
          <tbody class="divide-y divide-slate-800">
            @foreach ($env['config'] as $key => $value)
            <tr>
              <td class="py-1 pr-2 text-slate-400 font-medium">{{ str_replace('_', ' ', $key) }}</td>
              <td class="py-1 text-right font-mono
                @if($value === true) text-emerald-400
                @elseif($value === false) text-rose-400
                @elseif(is_int($value) && $value > 0) text-amber-300
                @else {{ $accent['text'] }}
                @endif">
                @if($value === true) yes
                @elseif($value === false) no
                @else {{ $value }}
                @endif
              </td>
            </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      {{-- Services --}}
      <div class="px-5 py-4">
        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-3">Services</h3>
        <ul class="space-y-2">
          @foreach ($env['services'] as $svcName => $svc)
          <li class="text-xs">
            <span class="font-semibold {{ $accent['text'] }}">{{ $svcName }}</span>
            <span class="text-slate-500 ml-1">:{{ $svc['port'] }}</span>
            <div class="font-mono text-slate-500 mt-0.5 overflow-hidden text-ellipsis whitespace-nowrap">{{ $svc['image'] }}</div>
          </li>
          @endforeach
        </ul>
      </div>

    </div>
    @endforeach
  </div>

  {{-- Usage examples --}}
  <section class="bg-slate-900 rounded-xl border border-slate-800 p-6 mb-10">
    <h2 class="text-lg font-semibold mb-4">Usage</h2>
    <div class="space-y-3">
      @foreach (['dev' => 'sky', 'staging' => 'amber', 'production' => 'rose'] as $envName => $color)
      @php
        $envData = collect($environments)->firstWhere('name', $envName);
        $cmd = match($envName) {
          'dev'        => "docker compose -f docker-compose.dev.yml --env-file .env.dev up",
          'staging'    => "docker compose -f docker-compose.staging.yml --env-file .env.staging up -d",
          'production' => "docker compose -f docker-compose.production.yml --env-file .env.production up -d",
        };
      @endphp
      <div>
        <span class="text-xs uppercase font-bold text-{{ $color }}-400">{{ $envName }}</span>
        <pre class="mt-1 bg-slate-950 rounded p-3 text-xs text-slate-300 overflow-x-auto font-mono">{{ $cmd }}</pre>
      </div>
      @endforeach
    </div>
  </section>

  {{-- Back nav --}}
  <nav class="text-sm text-slate-500">
    <a href="/" class="hover:text-slate-300">back to Home</a>
    <span class="mx-2">|</span>
    <a href="/api/v1/environments" class="hover:text-slate-300 font-mono">GET /api/v1/environments</a>
  </nav>

</div>
</body>
</html>