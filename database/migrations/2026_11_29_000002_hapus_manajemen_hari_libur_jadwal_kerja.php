<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Peran Manajemen dihapus (tidak memiliki data transaksi: hanya melihat).
        DB::table('users')->where('role', 'manajemen')->delete();

        Schema::dropIfExists('hari_libur');
        Schema::dropIfExists('jadwal_kerja');
    }

    public function down(): void
    {
        Schema::create('hari_libur', function (Blueprint $t) {
            $t->id();
            $t->date('tanggal')->unique();
            $t->string('keterangan');
        });

        Schema::create('jadwal_kerja', function (Blueprint $t) {
            $t->id();
            $t->unsignedTinyInteger('hari');
            $t->unsignedTinyInteger('shift');
            $t->time('mulai');
            $t->time('selesai');
        });
    }
};
