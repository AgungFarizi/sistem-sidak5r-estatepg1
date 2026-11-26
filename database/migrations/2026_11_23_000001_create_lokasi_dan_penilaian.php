<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Lokasi di dalam setiap area (bagian): Kijung, Lakop, Divisi 2
        Schema::create('lokasi', function (Blueprint $t) {
            $t->id();
            $t->foreignId('area_id')->constrained('areas');
            $t->string('nama');
            $t->unique(['area_id', 'nama']);
        });

        // Area yang sudah ada otomatis mendapat tiga lokasi standar
        foreach (DB::table('areas')->pluck('id') as $areaId) {
            foreach (['Kijung', 'Lakop', 'Divisi 2'] as $nama) {
                DB::table('lokasi')->insertOrIgnore(['area_id' => $areaId, 'nama' => $nama]);
            }
        }

        // Temuan dicatat pada lokasi tertentu (data lama dibiarkan kosong)
        Schema::table('temuan', function (Blueprint $t) {
            $t->foreignId('lokasi_id')->nullable()->after('area_id')->constrained('lokasi');
        });

        // Penilaian 5R manual oleh mandor: nilai 1-5 per lokasi
        Schema::create('penilaian', function (Blueprint $t) {
            $t->id();
            $t->foreignId('area_id')->constrained('areas');
            $t->foreignId('lokasi_id')->constrained('lokasi');
            $t->foreignId('mandor_id')->constrained('users');
            $t->unsignedTinyInteger('nilai');             // 1 sampai 5
            $t->text('catatan')->nullable();
            $t->dateTime('dinilai_at');
            $t->timestamps();
            $t->index(['lokasi_id', 'dinilai_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penilaian');
        Schema::table('temuan', function (Blueprint $t) {
            $t->dropConstrainedForeignId('lokasi_id');
        });
        Schema::dropIfExists('lokasi');
    }
};
