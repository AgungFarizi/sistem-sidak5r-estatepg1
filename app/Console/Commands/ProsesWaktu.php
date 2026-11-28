<?php

namespace App\Console\Commands;

use App\Models\Temuan;
use App\Services\EskalasiTemuan;
use App\Services\Notifier;
use Illuminate\Console\Command;

class ProsesWaktu extends Command
{
    protected $signature = 'sidak:proses';

    protected $description = 'Kirim reminder berdasarkan waktu kalender dan eskalasi deadline ke Kabag';

    public function handle(): int
    {
        $now = now();
        $eskalasiTemuan = app(EskalasiTemuan::class);

        $diproses = 0;
        Temuan::with(['area.kabag', 'kategori', 'mandor', 'pics'])
            ->whereIn('status', ['open', 'dikirim_ke_pic', 'revisi', 'menunggu_verifikasi'])
            ->each(function (Temuan $t) use ($now, $eskalasiTemuan, &$diproses) {
                if ($now->gte($t->deadline_terbaru)) {
                    if ($eskalasiTemuan->proses($t)) {
                        $diproses++;
                    }

                    return;
                }

                if ($t->status === 'menunggu_verifikasi') {
                    return;
                }

                $mulaiTimestamp = $t->mulai_hitung_at->getTimestamp();
                $deadlineTimestamp = $t->deadline_terbaru->getTimestamp();
                $nowTimestamp = $now->getTimestamp();
                $total = max(0, intdiv($deadlineTimestamp - $mulaiTimestamp, 60));
                $lewat = max(0, intdiv($nowTimestamp - $mulaiTimestamp, 60));
                $sisa = max(0, intdiv($deadlineTimestamp - $nowTimestamp, 60));

                if (! $t->reminder2_at && $sisa <= 120) {
                    Notifier::reminder($t, 2, $sisa);
                    $t->update(['reminder2_at' => $now, 'reminder1_at' => $t->reminder1_at ?? $now]);
                    $t->log('reminder', 'Pengingat 2 (2 jam sebelum deadline)');
                    $diproses++;
                } elseif (! $t->reminder1_at && $total > 0 && $lewat >= $total / 2) {
                    Notifier::reminder($t, 1, $sisa);
                    $t->update(['reminder1_at' => $now]);
                    $t->log('reminder', 'Pengingat 1 (50% waktu berjalan)');
                    $diproses++;
                }
            });

        $this->info("Selesai. {$diproses} temuan diproses.");

        return self::SUCCESS;
    }
}
