<?php

namespace App\Console\Commands;

use App\Models\Foto;
use Illuminate\Console\Command;

class BersihkanFoto extends Command
{
    protected $signature = 'sidak:bersihkan-foto';
    protected $description = 'Hapus foto yang melewati masa simpan (retensi)';

    public function handle(): int
    {
        $n = 0;
        Foto::whereNotNull('hapus_pada')->where('hapus_pada', '<=', now())->each(function (Foto $f) use (&$n) {
            $f->hapusBerkas();
            $f->delete();
            $n++;
        });
        $this->info("{$n} foto dihapus.");

        return self::SUCCESS;
    }
}
