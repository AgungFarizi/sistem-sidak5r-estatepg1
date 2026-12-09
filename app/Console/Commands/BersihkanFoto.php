<?php

namespace App\Console\Commands;

use App\Models\Foto;
use App\Models\Setting;
use Illuminate\Console\Command;

class BersihkanFoto extends Command
{
    protected $signature = 'sidak:bersihkan-foto';

    protected $description = 'Hapus foto yang melewati masa simpan (retensi)';

    public function handle(): int
    {
        $n = 0;
        $retensiFotoBulan = (int) Setting::get('retensi_foto_bulan', config('sidak.retensi_foto_bulan'));

        Foto::with('temuan')->whereNotNull('hapus_pada')->where('hapus_pada', '<=', now())->each(function (Foto $f) use (&$n, $retensiFotoBulan) {
            $ditutupAt = $f->temuan?->ditutup_at;
            if ($ditutupAt !== null) {
                $hapusFotoPada = $ditutupAt->copy()->addMonthsNoOverflow($retensiFotoBulan);
                if ($hapusFotoPada->isFuture()) {
                    $f->update(['hapus_pada' => $hapusFotoPada]);

                    return;
                }
            }

            $f->hapusBerkas();
            $f->delete();
            $n++;
        });
        $this->info("{$n} foto dihapus.");

        return self::SUCCESS;
    }
}
