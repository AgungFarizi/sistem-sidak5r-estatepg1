<?php

namespace App\Services;

use App\Jobs\SendWhatsAppJob;
use App\Models\NotifikasiLog;
use App\Models\Temuan;
use App\Models\User;

/** Menyusun pesan WhatsApp dan memasukkannya ke antrian kirim. */
class Notifier
{
    protected static function ringkas(Temuan $t): array
    {
        return [
            "Tiket: {$t->no_tiket}",
            "Area: {$t->area->nama}",
            'Lokasi: '.($t->lokasi?->nama ?? '-'),
            "Kategori: {$t->kategori->nama}",
            "Tingkat: {$t->severityLabel()}",
            "Pelapor: {$t->mandor->name}",
            "Temuan: {$t->deskripsi}",
            'Deadline: '.$t->deadline_terbaru->format('d/m/Y H:i'),
        ];
    }

    protected static function media(Temuan $t, bool $fotoSesudah = false): ?string
    {
        $foto = $fotoSesudah
            ? $t->fotoSesudah()->latest('id')->first() ?? $t->fotoSebelum()->first()
            : $t->fotoSebelum()->first();
        $url = $foto?->url();
        if (! $url || preg_match('#//(localhost|127\.0\.0\.1|.*\.test)#', $url)) {
            return null; // gateway tidak bisa mengakses alamat lokal
        }

        return $url;
    }

    public static function kirim(?Temuan $t, ?string $nomor, string $jenis, string $isi, ?string $media = null, ?User $pengirim = null): void
    {
        if (! $nomor) {
            return;
        }
        $log = NotifikasiLog::create([
            'temuan_id' => $t?->id,
            'tujuan' => $nomor,
            'jenis' => $jenis,
            'isi' => $isi,
            'media_url' => $media,
            'pengirim_user_id' => $pengirim?->id,
            'status' => 'antri',
        ]);

        // Bila antrian = sync dan gateway menolak, job melempar exception. Jangan sampai
        // membuat halaman error 500 atau menghentikan perintah reminder/eskalasi:
        // kegagalan sudah dicatat pada notifikasi_log (status "gagal" + alasannya).
        try {
            dispatch(new SendWhatsAppJob($log->id));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Notifikasi awal (atau ulang) ke semua PIC */
    public static function temuanBaru(Temuan $t, string $judul = 'SIDAK 5R - Keselamatan dan Kesehatan Kerja'): int
    {
        $t->loadMissing('area', 'lokasi', 'kategori', 'mandor', 'pics');
        $isi = implode("\n", [
            "*{$judul}*",
            '',
            '*Rincian temuan*',
            "No. tiket: {$t->no_tiket}",
            "Area/lokasi: {$t->areaLabel()}",
            "Kategori: {$t->kategori->nama}",
            "Tingkat risiko: {$t->severityLabel()}",
            "Pelapor: {$t->mandor->name}",
            'Batas perbaikan: '.$t->deadline_terbaru->format('d/m/Y H:i'),
            '',
            '*Uraian temuan*',
            $t->deskripsi,
            '',
            'Mohon lakukan perbaikan dan kirim foto bukti setelah selesai melalui tautan berikut:',
            $t->picUrl(),
            '',
            'Terima kasih atas perhatian dan kerja samanya.',
        ]);
        foreach ($t->pics as $pic) {
            self::kirim($t, $pic->no_wa, 'awal', $isi, self::media($t), $t->mandor);
        }

        return $t->pics->count();
    }

    public static function reminder(Temuan $t, int $no, int $sisaMenit): void
    {
        $t->loadMissing('area', 'lokasi', 'kategori', 'mandor', 'pics');
        $sisa = intdiv($sisaMenit, 60).' jam '.($sisaMenit % 60).' menit kerja';
        $isi = "[Pengingat {$no}] Tiket {$t->no_tiket} ({$t->areaLabel()}) belum ada foto perbaikan.\n"
             ."Sisa waktu: {$sisa}.\nKirim foto lewat link: {$t->picUrl()}";
        foreach ($t->pics as $pic) {
            self::kirim($t, $pic->no_wa, "reminder{$no}", $isi, null, $t->mandor);
        }
    }

    public static function eskalasi(Temuan $t, bool $fotoSudahMasuk = false): void
    {
        $t->loadMissing('area.kabag', 'lokasi', 'kategori', 'mandor', 'pics');
        $pics = $t->pics->pluck('nama')->join(', ') ?: '-';
        $judul = $fotoSudahMasuk
            ? '[Laporan keterlambatan] Foto perbaikan diterima setelah deadline'
            : '[Eskalasi] Temuan melewati deadline';
        $instruksi = $fotoSudahMasuk
            ? 'Foto perbaikan sudah diterima dan menunggu verifikasi mandor.'
            : 'Lihat detail dan pilih tindakan:';
        $isi = implode("\n", array_merge([$judul], self::ringkas($t), [
            "PIC: {$pics}",
            '',
            $instruksi,
            route('temuan.show', $t),
        ]));
        $kabag = $t->area->kabag;
        if ($kabag) {
            self::kirim($t, $kabag->no_wa, $fotoSudahMasuk ? 'eskalasi_foto' : 'eskalasi', $isi, self::media($t, $fotoSudahMasuk), $t->mandor);
        }
        if (! $fotoSudahMasuk) {
            foreach ($t->pics as $pic) {
                self::kirim($t, $pic->no_wa, 'eskalasi_pic', "[Eskalasi] Tiket {$t->no_tiket} ({$t->areaLabel()}) sudah diteruskan ke Kabag karena melewati deadline. Segera kirim foto perbaikan: {$t->picUrl()}", null, $t->mandor);
            }
        }
        // Temuan berat: K3 ikut ditembuskan
        if ($t->severity === 'berat') {
            foreach (User::where('role', 'admin')->where('is_active', true)->whereNotNull('no_wa')->get() as $k3) {
                self::kirim($t, $k3->no_wa, 'tembusan_k3', $isi, null, $t->mandor);
            }
        }
    }

    public static function revisi(Temuan $t, string $catatan): void
    {
        $t->loadMissing('area', 'lokasi', 'mandor', 'pics');
        $isi = "[Revisi] Perbaikan tiket {$t->no_tiket} ({$t->areaLabel()}) belum sesuai.\nCatatan {$t->mandor->name}: {$catatan}\n"
             .'Deadline baru: '.$t->deadline_terbaru->format('d/m/Y H:i')."\nKirim ulang foto: {$t->picUrl()}";
        foreach ($t->pics as $pic) {
            self::kirim($t, $pic->no_wa, 'revisi', $isi, null, $t->mandor);
        }
    }

    public static function perintahKabag(Temuan $t, User $kabag): void
    {
        $t->loadMissing('area', 'lokasi', 'mandor', 'pics');
        $isi = "[Sidak 5R - atas arahan Kabag {$kabag->name}] Mohon segera selesaikan tiket {$t->no_tiket} ({$t->areaLabel()}).\nKirim foto lewat link: {$t->picUrl()}";
        foreach ($t->pics as $pic) {
            self::kirim($t, $pic->no_wa, 'perintah_kabag', $isi, null, $t->mandor);
        }
    }

    public static function deadlineDiperpanjang(Temuan $t): void
    {
        $t->loadMissing('area', 'lokasi', 'mandor', 'pics');
        $isi = "[Info] Deadline tiket {$t->no_tiket} ({$t->areaLabel()}) diperpanjang sampai ".$t->deadline_terbaru->format('d/m/Y H:i').".\nLink: {$t->picUrl()}";
        foreach ($t->pics as $pic) {
            self::kirim($t, $pic->no_wa, 'perpanjangan', $isi, null, $t->mandor);
        }
    }

    /** Memberi tahu mandor pelapor bahwa foto perbaikan sudah masuk (memakai token cadangan sistem) */
    public static function fotoMasuk(Temuan $t, string $oleh): void
    {
        $t->loadMissing('area', 'lokasi', 'mandor');
        $isi = "[Verifikasi] Foto perbaikan tiket {$t->no_tiket} ({$t->areaLabel()}) dari {$oleh} sudah masuk.\nSilakan verifikasi: ".route('temuan.show', $t);
        self::kirim($t, $t->mandor->no_wa, 'foto_masuk', $isi, null, null);
    }
}
