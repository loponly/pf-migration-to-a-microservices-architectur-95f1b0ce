<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DeploymentSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('deployments')->delete();

        $now = Carbon::now();

        $rows = [
            [
                'service'     => 'central-core',
                'revision'    => 'central-core-00040-aaa',
                'commit_sha'  => 'a1b2c3d4e5f6789012345678901234567890abcd',
                'deployed_at' => $now->copy()->subDays(7),
                'status'      => 'superseded',
            ],
            [
                'service'     => 'central-core',
                'revision'    => 'central-core-00041-bad',
                'commit_sha'  => 'baddeadbeef0123456789012345678901234567ff',
                'deployed_at' => $now->copy()->subDays(3),
                'status'      => 'rolled-back',
            ],
            [
                'service'     => 'central-core',
                'revision'    => 'central-core-00042-fix',
                'commit_sha'  => 'cafef00d1234567890123456789012345678abcd',
                'deployed_at' => $now->copy()->subDays(2),
                'status'      => 'live',
            ],
            [
                'service'     => 'module-ai',
                'revision'    => 'module-ai-00012-prv',
                'commit_sha'  => '0987654321fedcba0987654321fedcba09876543',
                'deployed_at' => $now->copy()->subDays(5),
                'status'      => 'superseded',
            ],
            [
                'service'     => 'module-ai',
                'revision'    => 'module-ai-00013-cur',
                'commit_sha'  => '1234567890abcdef1234567890abcdef12345678',
                'deployed_at' => $now->copy()->subDays(1),
                'status'      => 'live',
            ],
        ];

        foreach ($rows as $r) {
            DB::table('deployments')->insert(array_merge($r, [
                'created_at' => $r['deployed_at'],
                'updated_at' => $r['deployed_at'],
            ]));
        }
    }
}
