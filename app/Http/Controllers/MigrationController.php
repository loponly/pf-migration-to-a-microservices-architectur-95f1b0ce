<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MigrationController extends Controller
{
    /**
     * POST /api/v1/migration/password-verify
     *
     * Verifies email+password against the legacy hash stored in the users table.
     * On success issues a Keycloak-format JWT and records migrated_to_keycloak_at
     * (only sets it on first successful verification).
     */
    public function passwordVerify(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user) {
            return response()->json([
                'success' => false,
                'error'   => 'invalid_credentials',
                'message' => 'Email or password incorrect.',
            ], 401);
        }

        if (! $user->verifyPassword($data['password'])) {
            AuditLog::create([
                'correlation_id' => app('correlation_id'),
                'actor'          => $data['email'],
                'event_type'     => 'migration.password_verify.failed',
                'event_category' => 'identity',
                'resource_type'  => 'user',
                'resource_id'    => (string) $user->id,
                'payload'        => ['algo' => $user->legacy_hash_algo],
            ]);

            return response()->json([
                'success' => false,
                'error'   => 'invalid_credentials',
                'message' => 'Email or password incorrect.',
            ], 401);
        }

        // Record first-time migration timestamp
        $firstMigration = ! $user->isMigrated();
        if ($firstMigration) {
            $user->migrated_to_keycloak_at = now();
            $user->save();
        }

        // Issue Keycloak-format JWT via the same pattern as /api/v1/auth/token
        $secret  = env('KEYCLOAK_STUB_SECRET', 'demo-secret-do-not-use-in-prod');
        $realm   = $user->realm;
        $payload = [
            'iss'            => 'https://auth.6ammart.com/realms/' . $realm,
            'sub'            => 'migrated:' . $user->id,
            'email'          => $user->email,
            'name'           => $user->name,
            'realm'          => $realm,
            'roles'          => [$realm],
            'scope'          => 'openid profile email',
            'migrated'       => true,
            'legacy_algo'    => $user->legacy_hash_algo,
            'iat'            => time(),
            'exp'            => time() + 3600,
        ];

        $token = JWT::encode($payload, $secret, 'HS256');

        AuditLog::create([
            'correlation_id' => app('correlation_id'),
            'actor'          => $user->email,
            'event_type'     => $firstMigration ? 'migration.password_verify.first_success' : 'migration.password_verify.success',
            'event_category' => 'identity',
            'resource_type'  => 'user',
            'resource_id'    => (string) $user->id,
            'payload'        => [
                'algo'            => $user->legacy_hash_algo,
                'realm'           => $realm,
                'first_migration' => $firstMigration,
            ],
        ]);

        return response()->json([
            'success'                  => true,
            'access_token'             => $token,
            'token_type'               => 'Bearer',
            'expires_in'               => 3600,
            'realm'                    => $realm,
            'migrated_to_keycloak_at'  => $user->migrated_to_keycloak_at->toIso8601String(),
            'first_migration'          => $firstMigration,
            'note'                     => 'Demo stub only. Production uses Keycloak 24+ OIDC with real credential migration.',
        ]);
    }

    /**
     * GET /api/v1/migration/status
     *
     * Returns counts: total_users, migrated, pending, per-algo breakdown.
     */
    public function status(): JsonResponse
    {
        $total     = User::count();
        $migrated  = User::whereNotNull('migrated_to_keycloak_at')->count();
        $pending   = $total - $migrated;

        $perAlgo = User::selectRaw('legacy_hash_algo, COUNT(*) as total,
                SUM(CASE WHEN migrated_to_keycloak_at IS NOT NULL THEN 1 ELSE 0 END) as migrated_count')
            ->groupBy('legacy_hash_algo')
            ->get()
            ->map(fn ($row) => [
                'algo'     => $row->legacy_hash_algo,
                'total'    => (int) $row->total,
                'migrated' => (int) $row->migrated_count,
                'pending'  => (int) $row->total - (int) $row->migrated_count,
            ])
            ->values()
            ->toArray();

        return response()->json([
            'total_users'    => $total,
            'migrated'       => $migrated,
            'pending'        => $pending,
            'migration_pct'  => $total > 0 ? round(($migrated / $total) * 100, 1) : 0,
            'per_algo'       => $perAlgo,
            'generated_at'   => now()->toIso8601String(),
        ]);
    }
}
