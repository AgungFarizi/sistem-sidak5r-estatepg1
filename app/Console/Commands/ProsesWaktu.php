<?php

namespace App\Console\Commands;

use App\Models\Temuan;
use App\Services\EskalasiTemuan;
use App\Services\Notifier;
use App\Services\WorkTime;
use Illuminate\Console\Command;

class ProsesWaktu extends Command
{
    protected $signature = 'sidak:proses';
    protected $description = 'Kirim reminder pada jam kerja dan eskalasi deadline ke Kabag';

    public function handle(): int
    {
        $now = now();
        $sedangJamKerja = WorkTime::isWorking($now);
        $eskalasiTemuan = app(EskalasiTemuan::class);

        $diproses = 0;
        Temuan::with(['area.kabag', 'kategori', 'mandor', 'pics'])
            ->whereIn('status', ['open', 'dikirim_ke_pic', 'revisi', 'menunggu_verifikasi'])
            ->each(function (Temuan $t) use ($now, $sedangJamKerja, $eskalasiTemuan, &$diproses) {
                if ($now->gte($t->deadline_terbaru)) {
                    if ($eskalasiTemuan->proses($t)) {
                        $diproses++;
                    }

                    return;
                }

                if (! $sedangJamKerja || $t->status === 'menunggu_verifikasi') {
                    return;
                }

                $total = WorkTime::minutesBetween($t->mulai_hitung_at, $t->deadline_terbaru);
                $lewat = WorkTime::minutesBetween($t->mulai_hitung_at, $now);
                $sisa = WorkTime::minutesBetween($now, $t->deadline_terbaru);

                if (! $t->reminder2_at && $sisa <= 120) {
                    Notifier::reminder($t, 2, $sisa);
                    $t->update(['reminder2_at' => $now, 'reminder1_at' => $t->reminder1_at ?? $now]);
                    $t->log('reminder', 'Pengingat 2 (2 jam kerja sebelum deadline)');
                    $diproses++;
                } elseif (! $t->reminder1_at && $total > 0 && $lewat >= $total / 2) {
                    Notifier::reminder($t, 1, $sisa);
                    $t->update(['reminder1_at' => $now]);
                    $t->log('reminder', 'Pengingat 1 (50% waktu kerja berjalan)');
                    $diproses++;
                }
            });

        $this->info("Selesai. {$diproses} temuan diproses.");

        return self::SUCCESS;
    }
}
