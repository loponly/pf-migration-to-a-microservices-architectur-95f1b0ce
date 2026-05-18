<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>6amMart Central Core — API Docs</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5.17.14/swagger-ui.css">
  <style>
    body { margin: 0; background: #0f172a; }
    .topbar-banner {
      background: #020617;
      color: #f1f5f9;
      padding: 16px 24px;
      border-bottom: 1px solid #1e293b;
      font-family: ui-sans-serif, system-ui, sans-serif;
    }
    .topbar-banner h1 { margin: 0; font-size: 18px; font-weight: 600; }
    .topbar-banner p  { margin: 4px 0 0; color: #94a3b8; font-size: 13px; }
    #swagger-ui { background: #ffffff; min-height: 100vh; }
  </style>
</head>
<body>
  <div class="topbar-banner">
    <h1>6amMart Central Core — OpenAPI 3.0 portal</h1>
    <p>All Core APIs and adapter contracts. Spec sources:
      <a style="color:#38bdf8" href="/api/v1/openapi.json">/api/v1/openapi.json</a> ·
      <a style="color:#38bdf8" href="/openapi.yaml">/openapi.yaml</a>
    </p>
  </div>
  <div id="swagger-ui"></div>
  <script src="https://unpkg.com/swagger-ui-dist@5.17.14/swagger-ui-bundle.js"></script>
  <script src="https://unpkg.com/swagger-ui-dist@5.17.14/swagger-ui-standalone-preset.js"></script>
  <script>
    window.addEventListener("load", function () {
      window.ui = SwaggerUIBundle({
        url: "/api/v1/openapi.json",
        dom_id: "#swagger-ui",
        deepLinking: true,
        presets: [SwaggerUIBundle.presets.apis, SwaggerUIStandalonePreset],
        layout: "StandaloneLayout",
        docExpansion: "list",
        defaultModelsExpandDepth: 1
      });
    });
  </script>
</body>
</html>
