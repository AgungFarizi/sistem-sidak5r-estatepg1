<?php

namespace App\Services;

use App\Models\Temuan;
use Illuminate\Support\Facades\DB;

class EskalasiTemuan
{
    public function proses(Temuan $temuan, bool $fotoBaruMasuk = false): bool
    {
        $fotoSudahMasuk = false;

        $temuanTerlambat = DB::transaction(function () use ($temuan, $fotoBaruMasuk, &$fotoSudahMasuk): ?Temuan {
            $terkunci = Temuan::query()->lockForUpdate()->find($temuan->getKey());

            if (! $terkunci) {
                return null;
            }

            if ($terkunci->eskalasi_at) {
                if (! $fotoBaruMasuk
                    || now()->lt($terkunci->deadline_terbaru)
                    || $terkunci->status !== 'menunggu_verifikasi'
                    || $terkunci->logs()->where('aksi', 'eskalasi_foto')->exists()) {
                    return null;
                }

                $fotoSudahMasuk = true;
                $terkunci->log('eskalasi_foto', 'Foto perbaikan terlambat diterima; Kabag diberi pembaruan untuk verifikasi.');

                return $terkunci;
            }

            if (now()->lt($terkunci->deadline_terbaru)
                || ! in_array($terkunci->status, ['open', 'dikirim_ke_pic', 'revisi', 'menunggu_verifikasi'], true)) {
                return null;
            }

            $fotoSudahMasuk = $terkunci->status === 'menunggu_verifikasi';

            if (! $fotoSudahMasuk) {
                $terkunci->status = 'eskalasi_kabag';
            }

            $terkunci->eskalasi_at = now();
            $terkunci->pernah_eskalasi = true;
            $terkunci->save();
            $terkunci->log(
                $fotoSudahMasuk ? 'eskalasi_foto' : 'eskalasi',
                $fotoSudahMasuk
                    ? 'Foto perbaikan diterima setelah deadline; keterlambatan dilaporkan ke Kabag.'
                    : 'Deadline terlewat tanpa foto perbaikan; diteruskan ke Kabag.'
            );

            return $terkunci;
        });

        if (! $temuanTerlambat) {
            return false;
        }

        Notifier::eskalasi($temuanTerlambat, $fotoSudahMasuk);

        return true;
    }
}
