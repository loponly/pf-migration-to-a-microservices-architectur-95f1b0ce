<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Operational Runbooks - 6amMart Microservices</title>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>
</head>
<body class="bg-gray-50 text-gray-800">
<div class="max-w-6xl mx-auto p-6">
    <h1 class="text-3xl font-bold mb-2">Operational Runbooks</h1>
    <p class="text-gray-600 mb-6">
        Step-by-step procedures for installation, gateway, identity, registry, events, and incident response.
        Backing API: <code class="bg-gray-200 px-1">GET /api/v1/runbooks</code>.
    </p>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <aside class="md:col-span-1 bg-white rounded shadow p-4">
            <h2 class="font-semibold text-lg mb-3">Index ({{ count($runbooks) }})</h2>
            <ul class="space-y-1">
                @foreach ($runbooks as $rb)
                    <li>
                        <a href="#" data-slug="{{ $rb['slug'] }}"
                           class="runbook-link block px-2 py-1 rounded hover:bg-blue-50 hover:text-blue-700 text-sm">
                            {{ $rb['title'] }}
                            <span class="block text-xs text-gray-500">
                                {{ $rb['slug'] }}.md &middot; {{ number_format($rb['size_bytes']) }} bytes
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </aside>

        <main class="md:col-span-2 bg-white rounded shadow p-6">
            <div id="runbook-empty" class="text-gray-500 italic">
                Select a runbook from the index to view its contents.
            </div>
            <article id="runbook-body" class="prose max-w-none hidden"></article>
        </main>
    </div>
</div>

<style>
    .prose h1 { font-size: 1.75rem; font-weight: 700; margin-top: 0.5rem; margin-bottom: 1rem; }
    .prose h2 { font-size: 1.35rem; font-weight: 600; margin-top: 1.25rem; margin-bottom: 0.5rem; }
    .prose h3 { font-size: 1.1rem;  font-weight: 600; margin-top: 1rem;    margin-bottom: 0.5rem; }
    .prose p, .prose li { margin: 0.4rem 0; line-height: 1.55; }
    .prose ul { list-style: disc; padding-left: 1.5rem; }
    .prose ol { list-style: decimal; padding-left: 1.5rem; }
    .prose code { background: #f3f4f6; padding: 0 0.2rem; border-radius: 3px; font-size: 0.9em; }
    .prose pre { background: #1f2937; color: #f3f4f6; padding: 0.75rem; border-radius: 4px; overflow-x: auto; }
    .prose pre code { background: transparent; color: inherit; padding: 0; }
    .prose table { border-collapse: collapse; margin: 0.75rem 0; }
    .prose th, .prose td { border: 1px solid #d1d5db; padding: 0.35rem 0.6rem; font-size: 0.92em; }
    .prose th { background: #f9fafb; }
    .prose blockquote { border-left: 3px solid #9ca3af; padding-left: 0.75rem; color: #4b5563; font-style: italic; }
</style>

<script>
document.querySelectorAll('.runbook-link').forEach(a => {
    a.addEventListener('click', async (e) => {
        e.preventDefault();
        const slug = a.dataset.slug;
        const res = await fetch('/api/v1/runbooks/' + slug);
        if (!res.ok) {
            document.getElementById('runbook-body').innerHTML = '<p class="text-red-600">Failed to load runbook.</p>';
            return;
        }
        const md = await res.text();
        document.getElementById('runbook-empty').classList.add('hidden');
        const body = document.getElementById('runbook-body');
        body.classList.remove('hidden');
        body.innerHTML = marked.parse(md);
    });
});
</script>
</body>
</html>
