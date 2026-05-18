<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Deployment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeploymentController extends \Illuminate\Routing\Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Deployment::orderByDesc('deployed_at');

        $service = $request->query('service');
        if ($service !== null) {
            $query->where('service', $service);
        }

        $deployments = $query->get();

        return response()->json([
            'deployments' => $deployments,
            'total'       => $deployments->count(),
            'by_status'   => [
                'live'         => $deployments->where('status', Deployment::STATUS_LIVE)->count(),
                'rolled-back'  => $deployments->where('status', Deployment::STATUS_ROLLED_BACK)->count(),
                'superseded'   => $deployments->where('status', Deployment::STATUS_SUPERSEDED)->count(),
            ],
            'runbook'     => 'docs/runbooks/ROLLBACK.md',
        ]);
    }

    public function rollback(Request $request, int $id): JsonResponse
    {
        $target = Deployment::find($id);
        if (! $target) {
            return response()->json([
                'error'   => 'deployment_not_found',
                'message' => "No deployment with id {$id}",
            ], 404);
        }

        if ($target->status === Deployment::STATUS_LIVE) {
            return response()->json([
                'error'   => 'already_live',
                'message' => 'Target deployment is already the live revision.',
            ], 409);
        }

        // Current live row for the same service.
        $current = Deployment::where('service', $target->service)
            ->where('status', Deployment::STATUS_LIVE)
            ->first();

        DB::transaction(function () use ($target, $current) {
            if ($current && $current->id !== $target->id) {
                $current->status = Deployment::STATUS_ROLLED_BACK;
                $current->save();
            }
            $target->status = Deployment::STATUS_LIVE;
            $target->save();
        });

        AuditLog::create([
            'correlation_id' => app('correlation_id'),
            'actor'          => $request->input('actor', 'operator'),
            'event_type'     => 'deployment.rolled_back',
            'event_category' => 'system',
            'resource_type'  => 'deployment',
            'resource_id'    => (string) $target->id,
            'payload'        => [
                'service'           => $target->service,
                'target_revision'   => $target->revision,
                'target_commit_sha' => $target->commit_sha,
                'previous_live_id'  => $current?->id,
                'previous_revision' => $current?->revision,
            ],
        ]);

        return response()->json([
            'rolled_back_to'    => [
                'id'         => $target->id,
                'service'    => $target->service,
                'revision'   => $target->revision,
                'commit_sha' => $target->commit_sha,
                'status'     => $target->status,
            ],
            'previous_live'     => $current ? [
                'id'       => $current->id,
                'revision' => $current->revision,
                'status'   => $current->status,
            ] : null,
            'correlation_id'    => app('correlation_id'),
            'audit_event_type'  => 'deployment.rolled_back',
            'audit_category'    => 'system',
        ]);
    }
}
