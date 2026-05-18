<?php

namespace Database\Seeders;

use App\Models\Module;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $modules = [
            ['name' => 'AI Module', 'slug' => 'ai', 'internal_url' => 'http://module-ai:8000', 'capabilities' => ['recommendations', 'fraud-detect']],
            ['name' => 'Rental', 'slug' => 'rental', 'internal_url' => 'http://module-rental:8000', 'capabilities' => ['booking', 'inventory']],
            ['name' => 'Controller', 'slug' => 'controller', 'internal_url' => 'http://module-controller:8000', 'capabilities' => ['admin', 'config']],
            ['name' => 'TaxModule', 'slug' => 'tax', 'internal_url' => 'http://module-tax:8000', 'capabilities' => ['vat', 'reporting']],
            ['name' => 'RideShare', 'slug' => 'rideshare', 'internal_url' => 'http://module-rideshare:8000', 'capabilities' => ['dispatch', 'tracking']],
            ['name' => 'ReelsModule', 'slug' => 'reels', 'internal_url' => 'http://module-reels:8000', 'capabilities' => ['video', 'feed']],
            ['name' => 'Gateways', 'slug' => 'gateways', 'internal_url' => 'http://module-gateways:8000', 'capabilities' => ['payment', 'sms']],
        ];

        foreach ($modules as $m) {
            Module::updateOrCreate(['slug' => $m['slug']], array_merge($m, [
                'api_version' => 'v1',
                'health_status' => 'healthy',
                'is_active' => true,
            ]));
        }

        $this->call(UserSeeder::class);
        $this->call(DeploymentSeeder::class);
        $this->call(ServiceAccountSeeder::class);
        $this->call(MigrationAuditSeeder::class);
    }
}
