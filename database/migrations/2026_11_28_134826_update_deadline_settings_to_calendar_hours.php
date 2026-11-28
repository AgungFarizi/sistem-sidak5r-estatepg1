<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * @var array<string, array{old: int, new: int}>
     */
    private const DEFAULT_DEADLINES = [
        'deadline_ringan' => ['old' => 24, 'new' => 72],
        'deadline_sedang' => ['old' => 8, 'new' => 48],
        'deadline_berat' => ['old' => 4, 'new' => 24],
    ];

    public function up(): void
    {
        foreach (self::DEFAULT_DEADLINES as $key => $hours) {
            DB::table('settings')
                ->where('key', $key)
                ->where('value', (string) $hours['old'])
                ->update(['value' => (string) $hours['new']]);
        }
    }

    public function down(): void
    {
        foreach (self::DEFAULT_DEADLINES as $key => $hours) {
            DB::table('settings')
                ->where('key', $key)
                ->where('value', (string) $hours['new'])
                ->update(['value' => (string) $hours['old']]);
        }
    }
};
