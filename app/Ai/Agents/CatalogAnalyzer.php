<?php

namespace App\Ai\Agents;

/**
 * CatalogAnalyzer stub — laravel/ai SDK deferred to Python FastAPI extraction (BC-09).
 * This class exists as a placeholder; the production AI Module runs as a sidecar service.
 */
class CatalogAnalyzer
{
    public function analyze(string $description): array
    {
        return [
            'note'  => 'AI Module stub. Production target: BC-09 Python FastAPI sidecar.',
            'input' => substr($description, 0, 100),
        ];
    }
}
