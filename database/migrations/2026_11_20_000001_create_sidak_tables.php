<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('username')->nullable()->unique()->after('name');
            $t->string('role')->default('mandor')->after('password'); // admin | mandor | kabag | manajemen
            $t->string('no_wa')->nullable();
            $t->text('wa_token')->nullable();
            $t->boolean('is_active')->default(true);
        });

        Schema::create('areas', function (Blueprint $t) {
            $t->id();
            $t->string('nama')->unique();
            $t->foreignId('kabag_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('pics', function (Blueprint $t) {
            $t->id();
            $t->string('nama');
            $t->string('no_wa');
            $t->boolean('aktif')->default(true);
            $t->timestamps();
        });

        Schema::create('area_pic', function (Blueprint $t) {
            $t->foreignId('area_id')->constrained('areas')->cascadeOnDelete();
            $t->foreignId('pic_id')->constrained('pics')->cascadeOnDelete();
            $t->primary(['area_id', 'pic_id']);
        });

        Schema::create('kategori_5r', function (Blueprint $t) {
            $t->id();
            $t->string('nama')->unique();
        });

        Schema::create('temuan', function (Blueprint $t) {
            $t->id();
            $t->string('no_tiket')->unique();
            $t->string('token', 64)->unique();
            $t->foreignId('mandor_id')->constrained('users');
            $t->foreignId('area_id')->constrained('areas');
            $t->foreignId('kategori_id')->constrained('kategori_5r');
            $t->text('deskripsi');
            $t->string('severity');                       // ringan | sedang | berat
            $t->string('status')->default('open')->index();
            $t->dateTime('tanggal_temuan');
            $t->dateTime('mulai_hitung_at');
            $t->dateTime('deadline_awal');
            $t->dateTime('deadline_terbaru');
            $t->dateTime('reminder1_at')->nullable();
            $t->dateTime('reminder2_at')->nullable();
            $t->dateTime('eskalasi_at')->nullable();
            $t->boolean('pernah_eskalasi')->default(false);
            $t->foreignId('ditutup_oleh')->nullable()->constrained('users')->nullOnDelete();
            $t->dateTime('ditutup_at')->nullable();
            $t->timestamps();
        });

        Schema::create('temuan_pic', function (Blueprint $t) {
            $t->foreignId('temuan_id')->constrained('temuan')->cascadeOnDelete();
            $t->foreignId('pic_id')->constrained('pics')->cascadeOnDelete();
            $t->primary(['temuan_id', 'pic_id']);
        });

        Schema::create('foto', function (Blueprint $t) {
            $t->id();
            $t->foreignId('temuan_id')->constrained('temuan')->cascadeOnDelete();
            $t->string('jenis');                          // sebelum | sesudah
            $t->string('path');
            $t->string('uploader')->nullable();
            $t->dateTime('hapus_pada')->nullable();
            $t->timestamps();
        });

        Schema::create('tindak_lanjut', function (Blueprint $t) {
            $t->id();
            $t->foreignId('temuan_id')->constrained('temuan')->cascadeOnDelete();
            $t->foreignId('pic_id')->nullable()->constrained('pics')->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->text('catatan')->nullable();
            $t->string('hasil_verifikasi')->nullable();   // setuju | tolak
            $t->text('catatan_verifikasi')->nullable();
            $t->foreignId('verifikator_id')->nullable()->constrained('users')->nullOnDelete();
            $t->dateTime('verified_at')->nullable();
            $t->timestamps();
        });

        Schema::create('perpanjangan_deadline', function (Blueprint $t) {
            $t->id();
            $t->foreignId('temuan_id')->constrained('temuan')->cascadeOnDelete();
            $t->foreignId('diajukan_oleh')->constrained('users');
            $t->text('alasan');
            $t->unsignedSmallInteger('tambahan_jam');     // dalam jam kerja
            $t->string('status')->default('menunggu');    // menunggu | disetujui | ditolak
            $t->foreignId('diputuskan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $t->text('catatan_keputusan')->nullable();
            $t->dateTime('diputuskan_at')->nullable();
            $t->timestamps();
        });

        // Log kegiatan temuan (juga berfungsi sebagai log eskalasi / audit)
        Schema::create('temuan_log', function (Blueprint $t) {
            $t->id();
            $t->foreignId('temuan_id')->constrained('temuan')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('aksi');
            $t->text('catatan')->nullable();
            $t->timestamps();
        });

        Schema::create('notifikasi_log', function (Blueprint $t) {
            $t->id();
            $t->foreignId('temuan_id')->nullable()->constrained('temuan')->nullOnDelete();
            $t->string('tujuan');
            $t->string('jenis');
            $t->text('isi');
            $t->string('media_url')->nullable();
            $t->foreignId('pengirim_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('status')->default('antri');       // antri | terkirim | gagal
            $t->text('error')->nullable();
            $t->dateTime('sent_at')->nullable();
            $t->timestamps();
        });

        Schema::create('hari_libur', function (Blueprint $t) {
            $t->id();
            $t->date('tanggal')->unique();
            $t->string('keterangan');
        });

        Schema::create('jadwal_kerja', function (Blueprint $t) {
            $t->id();
            $t->unsignedTinyInteger('hari');              // 1 = Senin ... 7 = Minggu
            $t->unsignedTinyInteger('shift');
            $t->time('mulai');
            $t->time('selesai');
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->text('value')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['settings', 'jadwal_kerja', 'hari_libur', 'notifikasi_log', 'temuan_log', 'perpanjangan_deadline',
                  'tindak_lanjut', 'foto', 'temuan_pic', 'temuan', 'kategori_5r', 'area_pic', 'pics', 'areas'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
        Schema::table('users', function (Blueprint $t) {
            $t->dropUnique(['username']);
            $t->dropColumn(['username', 'role', 'no_wa', 'wa_token', 'is_active']);
        });
    }
};
