<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Automated Test Suite Results &mdash; 6amMart Platform</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'Inter', system-ui, sans-serif; }
        .badge-pass { display:inline-block; padding:2px 10px; border-radius:9999px; background:#d1fae5; color:#065f46; font-size:.75rem; font-weight:600; }
        .badge-fail { display:inline-block; padding:2px 10px; border-radius:9999px; background:#fee2e2; color:#991b1b; font-size:.75rem; font-weight:600; }
        .badge-skip { display:inline-block; padding:2px 10px; border-radius:9999px; background:#fef9c3; color:#854d0e; font-size:.75rem; font-weight:600; }
        table { border-collapse:collapse; }
        table th, table td { padding:8px 14px; text-align:left; border:1px solid #e5e7eb; }
        table thead { background:#f3f4f6; }
    </style>
</head>
<body class="bg-gray-50 text-gray-900">

<div class="max-w-6xl mx-auto px-6 py-10">

    <div class="flex items-center justify-between mb-8">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Automated Test Suite Results</h1>
            <p class="text-gray-500 mt-1">6amMart Microservices Platform &mdash; CI Quality Gate</p>
        </div>
        <div class="text-right">
            <span class="{{ $overall_pass ? 'badge-pass' : 'badge-fail' }} text-base px-4 py-1">
                {{ $overall_pass ? 'ALL GREEN' : 'FAILING' }}
            </span>
            <p class="text-gray-400 text-sm mt-1">Run date: {{ $run_date }}</p>
        </div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-10">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
            <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Total</p>
            <p class="text-3xl font-bold mt-1">{{ $totals['total'] }}</p>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
            <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Passed</p>
            <p class="text-3xl font-bold mt-1 text-green-700">{{ $totals['passed'] }}</p>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
            <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Failed</p>
            <p class="text-3xl font-bold mt-1 {{ $totals['failed'] > 0 ? 'text-red-700' : 'text-gray-400' }}">{{ $totals['failed'] }}</p>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
            <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Duration</p>
            <p class="text-3xl font-bold mt-1">{{ $totals['duration_ms'] }}<span class="text-sm font-normal text-gray-400">ms</span></p>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden mb-8">
        <table class="min-w-full text-sm">
            <thead>
                <tr>
                    <th>Suite</th>
                    <th>File</th>
                    <th>Total</th>
                    <th>Passed</th>
                    <th>Failed</th>
                    <th>Skipped</th>
                    <th>Duration</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($suites as $s)
                <tr>
                    <td class="font-medium text-gray-900">{{ $s['name'] }}</td>
                    <td class="text-gray-500 font-mono text-xs">{{ $s['file'] }}</td>
                    <td>{{ $s['total'] }}</td>
                    <td class="text-green-700 font-semibold">{{ $s['passed'] }}</td>
                    <td class="{{ $s['failed'] > 0 ? 'text-red-700 font-semibold' : 'text-gray-400' }}">{{ $s['failed'] }}</td>
                    <td class="{{ $s['skipped'] > 0 ? 'text-yellow-700' : 'text-gray-400' }}">{{ $s['skipped'] }}</td>
                    <td class="text-gray-500">{{ $s['duration_ms'] }}ms</td>
                    <td>
                        @if ($s['failed'] > 0)
                            <span class="badge-fail">FAIL</span>
                        @elseif ($s['skipped'] > 0)
                            <span class="badge-skip">SKIP</span>
                        @else
                            <span class="badge-pass">PASS</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-3">CI Gate</h2>
        <p class="text-sm text-gray-600 mb-2">
            <span class="{{ $overall_pass ? 'badge-pass' : 'badge-fail' }}">{{ $overall_pass ? 'GREEN' : 'RED' }}</span>
            Block merge if any suite fails or coverage drops below 70%.
        </p>
        <p class="text-xs text-gray-500 font-mono mt-3">
            Smoke run against any env: <code>BASE_URL=https://staging.6ammart.com vendor/bin/phpunit --testsuite=Smoke</code>
        </p>
    </div>

    <div class="mt-8 text-sm">
        <a href="/" class="text-blue-600 hover:underline">&larr; Back to landing</a>
        <span class="mx-2 text-gray-300">|</span>
        <a href="/quality/load-test" class="text-blue-600 hover:underline">Load test report</a>
        <span class="mx-2 text-gray-300">|</span>
        <a href="/quality/pentest" class="text-blue-600 hover:underline">Pentest report</a>
        <span class="mx-2 text-gray-300">|</span>
        <a href="/api/v1/quality/tests" class="text-blue-600 hover:underline">Raw JSON</a>
    </div>

</div>

</body>
</html>
