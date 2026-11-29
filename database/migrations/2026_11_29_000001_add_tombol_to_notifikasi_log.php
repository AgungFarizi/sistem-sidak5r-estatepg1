<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifikasi_log', function (Blueprint $t) {
            $t->string('tombol_label')->nullable()->after('media_url');
            $t->text('tombol_url')->nullable()->after('tombol_label');
        });
    }

    public function down(): void
    {
        Schema::table('notifikasi_log', function (Blueprint $t) {
            $t->dropColumn(['tombol_label', 'tombol_url']);
        });
    }
};
