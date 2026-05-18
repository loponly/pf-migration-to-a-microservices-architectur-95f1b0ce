<?php

namespace App\Services;

use Firebase\JWT\JWT;

/**
 * AclAdapter bridges legacy Laravel Passport, Session Guard, Sanctum,
 * and custom auth_token credentials to Keycloak-format OIDC tokens
 * during the dual-validation transition window.
 */
class AclAdapter
{
    public const SUPPORTED_TYPES = ['passport', 'sanctum', 'session', 'auth_token'];

    public const MIGRATION_STATUS = 'dual-active';

    /**
     * Validate a legacy token (stub: any string of length >= 8 is accepted).
     */
    public function validateLegacyToken(string $token, string $legacyType): bool
    {
        if (! in_array($legacyType, self::SUPPORTED_TYPES, true)) {
            return false;
        }

        return strlen($token) >= 8;
    }

    /**
     * Derive a stable `sub` from the legacy token.
     * In production this would resolve against the original user store.
     */
    public function deriveSubject(string $legacyToken, string $legacyType): string
    {
        return 'legacy:' . $legacyType . ':' . substr(hash('sha256', $legacyToken), 0, 16);
    }

    /**
     * Exchange a validated legacy token for a Keycloak-format OIDC JWT.
     */
    public function exchange(string $legacyToken, string $legacyType): array
    {
        $sub    = $this->deriveSubject($legacyToken, $legacyType);
        $secret = env('KEYCLOAK_STUB_SECRET', 'demo-secret-do-not-use-in-prod');

        $payload = [
            'iss'         => 'https://auth.6ammart.com/realms/legacy-bridge',
            'sub'         => $sub,
            'realm'       => 'legacy-bridge',
            'roles'       => ['customer'],
            'scope'       => 'openid profile email orders:read orders:write',
            'legacy_type' => $legacyType,
            'acl_bridge'  => true,
            'iat'         => time(),
            'exp'         => time() + 3600,
        ];

        $accessToken = JWT::encode($payload, $secret, 'HS256');

        return [
            'access_token'  => $accessToken,
            'token_type'    => 'Bearer',
            'expires_in'    => 3600,
            'sub'           => $sub,
            'realm'         => 'legacy-bridge',
            'legacy_type'   => $legacyType,
            'acl_bridge'    => true,
            'note'          => 'ACL adapter stub. Production validates against legacy user store before issuing Keycloak token.',
        ];
    }

    /**
     * Return the 4 supported legacy strategy descriptors with migration status.
     */
    public function strategies(): array
    {
        $eol = (new \DateTimeImmutable('+90 days'))->format('Y-m-d\TH:i:s\Z');

        return array_map(fn (string $type) => [
            'legacy_type'      => $type,
            'migration_status' => self::MIGRATION_STATUS,
            'end_of_life_at'   => $eol,
            'note'             => 'Dual-validation active: both legacy and OIDC tokens accepted simultaneously.',
        ], self::SUPPORTED_TYPES);
    }
}
