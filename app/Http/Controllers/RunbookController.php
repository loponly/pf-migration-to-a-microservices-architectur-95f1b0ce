<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class RunbookController
{
    private const RUNBOOK_TITLES = [
        'INSTALL_DEV'        => 'Local Development Installation Runbook',
        'INSTALL_STAGING'    => 'Staging Deployment Runbook',
        'INSTALL_PRODUCTION' => 'Production Deployment Runbook',
        'ROLLBACK'           => 'Deployment Rollback Runbook',
        'KEYCLOAK_SETUP'     => 'Keycloak Setup Runbook',
        'GATEWAY_SETUP'      => 'API Gateway (Kong) Setup Runbook',
        'MODULE_REGISTRY'    => 'Module Registry Runbook',
        'EVENT_PAYLOAD'      => 'Event Payload Runbook',
        'INCIDENT_RESPONSE'  => 'Incident Response Runbook',
    ];

    private function runbookDir(): string
    {
        return base_path('docs/runbooks');
    }

    private function discover(): array
    {
        $dir = $this->runbookDir();
        $entries = [];
        if (! is_dir($dir)) {
            return $entries;
        }
        foreach (scandir($dir) as $file) {
            if ($file === '.' || $file === '..' || ! str_ends_with($file, '.md')) {
                continue;
            }
            $slug = substr($file, 0, -3);
            $full = $dir . DIRECTORY_SEPARATOR . $file;
            $stat = stat($full);
            $entries[] = [
                'slug'          => $slug,
                'title'         => self::RUNBOOK_TITLES[$slug] ?? $slug,
                'path'          => 'docs/runbooks/' . $file,
                'size_bytes'    => $stat['size'] ?? 0,
                'last_modified' => $stat ? date(DATE_ATOM, $stat['mtime']) : null,
            ];
        }
        usort($entries, fn($a, $b) => strcmp($a['slug'], $b['slug']));
        return $entries;
    }

    public function index(): JsonResponse
    {
        $runbooks = $this->discover();
        return response()->json([
            'runbooks' => $runbooks,
            'count'    => count($runbooks),
        ]);
    }

    public function show(string $slug): Response
    {
        $safe = preg_replace('/[^A-Z0-9_]/', '', strtoupper($slug));
        if ($safe === '') {
            return response('runbook not found', 404);
        }
        $path = $this->runbookDir() . DIRECTORY_SEPARATOR . $safe . '.md';
        if (! file_exists($path)) {
            return response('runbook not found', 404);
        }
        return response(file_get_contents($path), 200, [
            'Content-Type' => 'text/markdown; charset=utf-8',
        ]);
    }

    public function page()
    {
        $runbooks = $this->discover();
        return view('runbooks', ['runbooks' => $runbooks]);
    }
}
