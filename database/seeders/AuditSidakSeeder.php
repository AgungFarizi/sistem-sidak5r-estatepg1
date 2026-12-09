<?php

namespace Database\Seeders;

use App\Models\AuditSidak;
use Illuminate\Database\Seeder;

class AuditSidakSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment('local') || AuditSidak::exists()) {
            return;
        }

        AuditSidak::factory()->create();
    }
}
