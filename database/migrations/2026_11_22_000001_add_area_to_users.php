<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            // Area kerja khusus mandor: mandor hanya dapat membuat dan melihat temuan di areanya
            $t->foreignId('area_id')->nullable()->after('role')->constrained('areas')->nullOnDelete();
        });

        // Data lama: mandor "gyak" ditempatkan di area Mixer (bila ada)
        $mixer = DB::table('areas')->where('nama', 'Mixer')->value('id');
        if ($mixer) {
            DB::table('users')->where('username', 'gyak')->where('role', 'mandor')->whereNull('area_id')->update(['area_id' => $mixer]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('area_id');
        });
    }
};
