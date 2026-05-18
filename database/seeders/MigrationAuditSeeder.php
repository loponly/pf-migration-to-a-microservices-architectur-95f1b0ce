<?php

namespace Database\Seeders;

use App\Models\MigrationAudit;
use Illuminate\Database\Seeder;

class MigrationAuditSeeder extends Seeder
{
    public function run(): void
    {
        $tables = [
            'users', 'addresses', 'orders', 'order_details', 'products',
            'categories', 'stores', 'vendors', 'modules', 'audit_logs',
            'deployments', 'event_logs', 'service_accounts', 'carts',
            'wishlists', 'reviews', 'coupons', 'campaigns', 'notifications',
            'transactions', 'refunds', 'delivery_men', 'zones', 'chats',
            'messages', 'settings', 'translations',
        ];

        $baseline = '2026-05-17T12:00:00+00:00';
        foreach ($tables as $t) {
            MigrationAudit::updateOrCreate(
                ['table_name' => $t],
                [
                    'mysql_rows'       => 0,
                    'pg_rows'          => 0,
                    'drift'            => 0,
                    'matched'          => true,
                    'error'            => null,
                    'last_verified_at' => $baseline,
                ],
            );
        }
    }
}
