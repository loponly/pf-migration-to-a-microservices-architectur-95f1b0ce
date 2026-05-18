<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class User extends Model
{
    protected $fillable = [
        'name',
        'email',
        'password_hash',
        'legacy_hash_algo',
        'realm',
        'migrated_to_keycloak_at',
    ];

    protected $hidden = ['password_hash'];

    protected $casts = [
        'migrated_to_keycloak_at' => 'datetime',
    ];

    public const VALID_ALGOS = ['bcrypt', 'argon2id', 'sha1-legacy'];

    /**
     * Verify a plaintext password against the stored hash using the legacy algo.
     */
    public function verifyPassword(string $plaintext): bool
    {
        return match ($this->legacy_hash_algo) {
            'bcrypt'    => password_verify($plaintext, $this->password_hash),
            'argon2id'  => password_verify($plaintext, $this->password_hash),
            'sha1-legacy' => hash_equals($this->password_hash, sha1($plaintext)),
            default     => false,
        };
    }

    /**
     * Whether this user has been migrated to Keycloak.
     */
    public function isMigrated(): bool
    {
        return $this->migrated_to_keycloak_at !== null;
    }
}
