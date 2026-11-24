<?php

namespace App\Console\Commands;

use App\Models\Temuan;
use App\Services\Notifier;
use App\Services\WorkTime;
use Illuminate\Console\Command;

class ProsesWaktu extends Command
{
    protected $signature = 'sidak:proses';
    protected $description = 'Kirim reminder dan eskalasi ke Kabag (hanya pada jam kerja)';

    public function handle(): int
    {
        $now = now();
        if (! WorkTime::isWorking($now)) {
            $this->info('Di luar jam kerja, tidak ada yang diproses.');

            return self::SUCCESS;
        }

        $diproses = 0;
        Temuan::with(['area.kabag', 'kategori', 'mandor', 'pics'])
            ->whereIn('status', ['open', 'dikirim_ke_pic', 'revisi'])
            ->each(function (Temuan $t) use ($now, &$diproses) {
                if ($now->gte($t->deadline_terbaru)) {
                    // Eskalasi ditunda selama ada pengajuan perpanjangan yang belum diputuskan
                    if (! $t->eskalasi_at && ! $t->perpanjangan()->where('status', 'menunggu')->exists()) {
                        Notifier::eskalasi($t);
                        $t->update(['status' => 'eskalasi_kabag', 'eskalasi_at' => $now, 'pernah_eskalasi' => true]);
                        $t->log('eskalasi', 'Deadline terlewat tanpa foto perbaikan; diteruskan ke Kabag');
                        $diproses++;
                    }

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
