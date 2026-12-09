<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('audit_sidak', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mandor_id')->constrained('users');
            $table->foreignId('area_id')->constrained('areas');
            $table->foreignId('lokasi_id')->constrained('lokasi');
            $table->unsignedSmallInteger('tahun');
            $table->unsignedTinyInteger('bulan');
            $table->unsignedTinyInteger('minggu');
            $table->json('nilai');
            $table->decimal('hasil_total', 7, 2);
            $table->decimal('persentase', 6, 2);
            $table->timestamps();
            $table->unique(['lokasi_id', 'tahun', 'bulan', 'minggu'], 'audit_sidak_periode_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_sidak');
    }
};
