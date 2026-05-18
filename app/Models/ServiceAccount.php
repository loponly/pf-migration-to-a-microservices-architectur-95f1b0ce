<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceAccount extends Model
{
    protected $fillable = [
        'client_id',
        'client_secret_hash',
        'scopes',
        'owner_module',
        'is_active',
    ];

    protected $hidden = ['client_secret_hash'];

    protected $casts = [
        'scopes'    => 'array',
        'is_active' => 'boolean',
    ];

    public function verifySecret(string $plaintext): bool
    {
        return password_verify($plaintext, $this->client_secret_hash);
    }

    public function allowsScope(string $scope): bool
    {
        return in_array($scope, (array) $this->scopes, true);
    }

    public function allowsAllScopes(array $requested): bool
    {
        $allowed = (array) $this->scopes;
        foreach ($requested as $s) {
            if (! in_array($s, $allowed, true)) {
                return false;
            }
        }
        return true;
    }
}
