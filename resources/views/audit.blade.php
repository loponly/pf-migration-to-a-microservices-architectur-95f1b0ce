<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Audit Log — 6amMart Central Core</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen">
<div class="max-w-7xl mx-auto px-6 py-12">

  <header class="mb-8">
    <p class="text-emerald-400 text-sm uppercase tracking-wider mb-2">Central Core · Audit Log · Phase 0</p>
    <h1 class="text-4xl font-bold mb-3">Audit Log</h1>
    <p class="text-slate-400 max-w-3xl">
      Every identity, role, permission, financial, module, and system event is captured here with
      timestamp, actor, event type, category, and affected resource. Powered by
      <code class="bg-slate-800 px-1 rounded text-emerald-300">GET /api/v1/audit</code> and
      <code class="bg-slate-800 px-1 rounded text-emerald-300">GET /api/v1/audit/categories</code>.
    </p>
  </header>

  <section class="mb-6">
    <div id="category-chips" class="flex flex-wrap gap-2">
      <button onclick="setCategory(null)" id="chip-all"
        class="chip px-4 py-1.5 rounded-full text-sm font-medium border border-slate-600 bg-emerald-600 text-slate-200 hover:opacity-90 transition-opacity">
        All</button>
    </div>
  </section>

  <div id="summary" class="mb-4 text-sm text-slate-400"></div>

  <div class="overflow-x-auto rounded-lg border border-slate-800">
    <table class="w-full text-sm">
      <thead class="bg-slate-900 text-slate-400 text-xs uppercase tracking-wider">
        <tr>
          <th class="px-4 py-3 text-left">Time</th>
          <th class="px-4 py-3 text-left">Category</th>
          <th class="px-4 py-3 text-left">Event Type</th>
          <th class="px-4 py-3 text-left">Actor</th>
          <th class="px-4 py-3 text-left">Resource</th>
          <th class="px-4 py-3 text-left">Correlation ID</th>
        </tr>
      </thead>
      <tbody id="audit-body" class="divide-y divide-slate-800">
        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Loading...</td></tr>
      </tbody>
    </table>
  </div>

  <div id="pagination" class="mt-4 flex gap-3 items-center text-sm"></div>

</div>

<script>
const CAT_COLORS = {
  identity:   "bg-sky-900 text-sky-300 border-sky-700",
  role:       "bg-violet-900 text-violet-300 border-violet-700",
  permission: "bg-amber-900 text-amber-300 border-amber-700",
  financial:  "bg-emerald-900 text-emerald-300 border-emerald-700",
  module:     "bg-indigo-900 text-indigo-300 border-indigo-700",
  system:     "bg-slate-800 text-slate-300 border-slate-600",
};

let activeCategory = null;
let activePage = 1;
const PER_PAGE = 20;

function categoryBadge(cat) {
  var cls = CAT_COLORS[cat] || "bg-slate-800 text-slate-300 border-slate-600";
  return '<span class="inline-block px-2 py-0.5 rounded border text-xs font-medium ' + cls + '">' + (cat||"?") + '</span>';
}

function setCategory(cat) {
  activeCategory = cat;
  activePage = 1;
  refreshChips();
  loadAudit();
}

function refreshChips() {
  document.querySelectorAll(".chip").forEach(function(el) {
    var isActive = (activeCategory === null && el.id === "chip-all") || el.dataset.cat === activeCategory;
    el.classList.remove("bg-emerald-600", "bg-slate-800", "bg-sky-900", "bg-violet-900", "bg-amber-900", "bg-indigo-900");
    if (isActive) {
      el.classList.add("bg-emerald-600");
    } else {
      var base = CAT_COLORS[el.dataset.cat];
      el.classList.add(base ? base.split(" ")[0] : "bg-slate-800");
    }
  });
}

function loadCategories() {
  fetch("/api/v1/audit/categories")
    .then(function(r) { return r.json(); })
    .then(function(data) {
      var container = document.getElementById("category-chips");
      (data.categories || []).forEach(function(item) {
        var btn = document.createElement("button");
        btn.id = "chip-" + item.category;
        btn.dataset.cat = item.category;
        var cls = CAT_COLORS[item.category] || "bg-slate-800 text-slate-300 border-slate-600";
        btn.className = "chip px-4 py-1.5 rounded-full text-sm font-medium border hover:opacity-90 transition-opacity " + cls;
        btn.textContent = item.category + " (" + item.count + ")";
        btn.onclick = function() { setCategory(item.category); };
        container.appendChild(btn);
      });
      refreshChips();
    });
}

function loadAudit() {
  var url = "/api/v1/audit?page=" + activePage + "&per_page=" + PER_PAGE;
  if (activeCategory) url += "&category=" + activeCategory;
  fetch(url)
    .then(function(r) { return r.json(); })
    .then(function(data) {
      var items = data.data || [];
      var body = document.getElementById("audit-body");
      if (items.length === 0) {
        body.innerHTML = '<tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No entries' +
          (activeCategory ? " for category: " + activeCategory : "") + '</td></tr>';
        document.getElementById("summary").textContent = "";
        document.getElementById("pagination").innerHTML = "";
        return;
      }
      document.getElementById("summary").textContent =
        "Showing " + items.length + " of " + data.total + " entries" +
        (activeCategory ? " (category: " + activeCategory + ")" : "") +
        " — page " + data.current_page + " of " + data.last_page;
      var rows = items.map(function(e) {
        var resource = [e.resource_type, e.resource_id].filter(Boolean).join(" / ") || "—";
        var ts = new Date(e.created_at).toLocaleString();
        return '<tr class="hover:bg-slate-900 transition-colors">' +
          '<td class="px-4 py-3 text-slate-400 whitespace-nowrap font-mono text-xs">' + ts + '</td>' +
          '<td class="px-4 py-3">' + categoryBadge(e.event_category || "system") + '</td>' +
          '<td class="px-4 py-3 font-mono text-xs text-slate-200">' + (e.event_type || "") + '</td>' +
          '<td class="px-4 py-3 text-slate-300 max-w-xs overflow-hidden">' + (e.actor || "—") + '</td>' +
          '<td class="px-4 py-3 text-slate-400 font-mono text-xs max-w-xs overflow-hidden">' + resource + '</td>' +
          '<td class="px-4 py-3 text-slate-500 font-mono text-xs max-w-xs overflow-hidden">' + (e.correlation_id || "—") + '</td>' +
          '</tr>';
      });
      body.innerHTML = rows.join("");
      var pag = document.getElementById("pagination");
      pag.innerHTML = "";
      if (data.current_page > 1) {
        var prev = document.createElement("button");
        prev.textContent = "← Previous";
        prev.className = "px-4 py-1.5 rounded bg-slate-800 hover:bg-slate-700 text-slate-200";
        prev.onclick = function() { activePage--; loadAudit(); };
        pag.appendChild(prev);
      }
      var info = document.createElement("span");
      info.className = "text-slate-400";
      info.textContent = "Page " + data.current_page + " / " + data.last_page;
      pag.appendChild(info);
      if (data.current_page < data.last_page) {
        var nxt = document.createElement("button");
        nxt.textContent = "Next →";
        nxt.className = "px-4 py-1.5 rounded bg-slate-800 hover:bg-slate-700 text-slate-200";
        nxt.onclick = function() { activePage++; loadAudit(); };
        pag.appendChild(nxt);
      }
    });
}

loadCategories();
loadAudit();
</script>
</body>
</html>
