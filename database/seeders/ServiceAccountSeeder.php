<?php

namespace Database\Seeders;

use App\Models\ServiceAccount;
use Illuminate\Database\Seeder;

class ServiceAccountSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['client_id' => 'ai-svc',         'owner_module' => 'ai',         'scopes' => ['ai:read', 'ai:write', 'recommendations:read', 'fraud-detect:write', 'internal:all']],
            ['client_id' => 'rental-svc',     'owner_module' => 'rental',     'scopes' => ['rental:read', 'rental:write', 'booking:write', 'inventory:read', 'internal:all']],
            ['client_id' => 'controller-svc', 'owner_module' => 'controller', 'scopes' => ['controller:read', 'controller:write', 'admin:read', 'config:write', 'internal:all']],
            ['client_id' => 'tax-svc',        'owner_module' => 'tax',        'scopes' => ['tax:read', 'tax:write', 'vat:calc', 'reporting:read', 'internal:all']],
            ['client_id' => 'rideshare-svc',  'owner_module' => 'rideshare',  'scopes' => ['rideshare:read', 'rideshare:write', 'dispatch:write', 'tracking:read', 'internal:all']],
            ['client_id' => 'reels-svc',      'owner_module' => 'reels',      'scopes' => ['reels:read', 'reels:write', 'video:upload', 'feed:read', 'internal:all']],
            ['client_id' => 'gateways-svc',   'owner_module' => 'gateways',   'scopes' => ['gateways:read', 'gateways:write', 'payment:charge', 'sms:send', 'internal:all']],
        ];

        foreach ($accounts as $a) {
            // Deterministic demo secret = "<client_id>-secret".
            $secret = $a['client_id'] . '-secret';
            ServiceAccount::updateOrCreate(
                ['client_id' => $a['client_id']],
                [
                    'client_secret_hash' => password_hash($secret, PASSWORD_BCRYPT),
                    'scopes'             => $a['scopes'],
                    'owner_module'       => $a['owner_module'],
                    'is_active'          => true,
                ]
            );
        }
    }
}
