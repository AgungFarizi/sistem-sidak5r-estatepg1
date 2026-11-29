<?php

namespace App\Services;

use App\Jobs\SendWhatsAppJob;
use App\Models\NotifikasiLog;
use App\Models\Pic;
use App\Models\Setting;
use App\Models\Temuan;
use App\Models\User;

/** Menyusun pesan WhatsApp dan memasukkannya ke antrian kirim. */
class Notifier
{
    protected const TEMPLATE_DEFINITIONS = [
        'pic_awal' => [
            'recipient' => 'PIC',
            'label' => 'Temuan baru',
            'trigger' => 'Dikirim saat mandor membuat temuan.',
            'required_placeholders' => ['tautan_pic'],
            'content' => <<<'MESSAGE'
*{judul}*

*Rincian temuan*
No. tiket: {no_tiket}
Area/lokasi: {area_lokasi}
Kategori: {kategori}
Tingkat risiko: {tingkat_risiko}
Pelapor: {pelapor}
Batas perbaikan: {deadline}

*Uraian temuan*
{deskripsi}

Mohon lakukan perbaikan dan kirim foto bukti setelah selesai:
{tautan_pic}

Terima kasih atas perhatian dan kerja samanya.
MESSAGE,
        ],
        'pic_reminder' => [
            'recipient' => 'PIC',
            'label' => 'Pengingat 1 dan 2',
            'trigger' => 'Pengingat pertama dikirim saat separuh waktu terpakai; pengingat kedua dua jam sebelum deadline.',
            'required_placeholders' => ['no_tiket', 'tautan_pic'],
            'content' => <<<'MESSAGE'
[Pengingat {nomor_pengingat}] Tiket {no_tiket} ({area_lokasi}) belum ada foto perbaikan.
Sisa waktu: {sisa_waktu}.
Kirim foto perbaikan: {tautan_pic}
MESSAGE,
        ],
        'pic_eskalasi' => [
            'recipient' => 'PIC',
            'label' => 'Eskalasi ke Kabag',
            'trigger' => 'Dikirim saat deadline terlewati tanpa foto perbaikan.',
            'required_placeholders' => ['no_tiket', 'tautan_pic'],
            'content' => <<<'MESSAGE'
[Eskalasi] Tiket {no_tiket} ({area_lokasi}) sudah diteruskan ke Kabag karena melewati deadline. Segera kirim foto perbaikan: {tautan_pic}
MESSAGE,
        ],
        'pic_revisi' => [
            'recipient' => 'PIC',
            'label' => 'Perbaikan perlu direvisi',
            'trigger' => 'Dikirim saat mandor mengembalikan foto perbaikan untuk diperbaiki.',
            'required_placeholders' => ['no_tiket', 'tautan_pic'],
            'content' => <<<'MESSAGE'
[Revisi] Perbaikan tiket {no_tiket} ({area_lokasi}) belum sesuai.
Catatan {pelapor}: {catatan_revisi}
Deadline baru: {deadline}
Kirim ulang foto perbaikan: {tautan_pic}
MESSAGE,
        ],
        'pic_perintah_kabag' => [
            'recipient' => 'PIC',
            'label' => 'Perintah dari Kabag',
            'trigger' => 'Dikirim saat Kabag meminta PIC segera menyelesaikan temuan.',
            'required_placeholders' => ['no_tiket', 'tautan_pic'],
            'content' => <<<'MESSAGE'
[Sidak 5R - atas arahan Kabag {nama_kabag}] Mohon segera selesaikan tiket {no_tiket} ({area_lokasi}).
Kirim foto perbaikan: {tautan_pic}
MESSAGE,
        ],
        'pic_perpanjangan' => [
            'recipient' => 'PIC',
            'label' => 'Deadline diperpanjang',
            'trigger' => 'Dikirim setelah pengajuan perpanjangan deadline disetujui.',
            'required_placeholders' => ['no_tiket', 'deadline', 'tautan_pic'],
            'content' => <<<'MESSAGE'
[Info] Deadline tiket {no_tiket} ({area_lokasi}) diperpanjang sampai {deadline}.
Kirim foto perbaikan: {tautan_pic}
MESSAGE,
        ],
        'kabag_eskalasi' => [
            'recipient' => 'Kabag',
            'label' => 'Eskalasi tanpa foto perbaikan',
            'trigger' => 'Dikirim saat deadline terlewati dan foto perbaikan belum diterima.',
            'required_placeholders' => ['no_tiket', 'tautan_detail'],
            'content' => <<<'MESSAGE'
[Eskalasi] Temuan melewati deadline
Tiket: {no_tiket}
Area: {area}
Lokasi: {lokasi}
Kategori: {kategori}
Tingkat: {tingkat_risiko}
Pelapor: {pelapor}
Temuan: {deskripsi}
Deadline: {deadline}
PIC: {daftar_pic}

Lihat detail dan pilih tindakan:
{tautan_detail}
MESSAGE,
        ],
        'kabag_eskalasi_foto' => [
            'recipient' => 'Kabag',
            'label' => 'Foto perbaikan masuk terlambat',
            'trigger' => 'Dikirim bila foto perbaikan diterima setelah deadline.',
            'required_placeholders' => ['no_tiket', 'tautan_detail'],
            'content' => <<<'MESSAGE'
[Laporan keterlambatan] Foto perbaikan diterima setelah deadline
Tiket: {no_tiket}
Area: {area}
Lokasi: {lokasi}
Kategori: {kategori}
Tingkat: {tingkat_risiko}
Pelapor: {pelapor}
Temuan: {deskripsi}
Deadline: {deadline}
PIC: {daftar_pic}

Foto perbaikan sudah diterima dan menunggu verifikasi mandor.
{tautan_detail}
MESSAGE,
        ],
    ];

    /**
     * @return array<string, array{
     *     recipient: string,
     *     label: string,
     *     trigger: string,
     *     required_placeholders: list<string>,
     *     content: string,
     *     placeholders: list<string>
     * }>
     */
    public static function editableTemplates(): array
    {
        $templates = [];

        foreach (self::TEMPLATE_DEFINITIONS as $key => $template) {
            preg_match_all('/\{([a-z_]+)\}/', $template['content'], $matches);
            $template['placeholders'] = array_map(
                static fn (string $placeholder): string => '{'.$placeholder.'}',
                array_values(array_unique($matches[1]))
            );
            $template['content'] = Setting::get('wa_template_'.$key, $template['content']);
            $templates[$key] = $template;
        }

        return $templates;
    }

    /**
     * @param  array<string, scalar|null>  $values
     */
    protected static function renderTemplate(string $key, array $values): string
    {
        $template = Setting::get('wa_template_'.$key, self::TEMPLATE_DEFINITIONS[$key]['content']);
        $replacements = [];

        foreach ($values as $placeholder => $value) {
            $replacements['{'.$placeholder.'}'] = (string) $value;
        }

        return strtr($template, $replacements);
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

    /** Teks pada tombol aksi yang menggantikan tautan di pesan ke PIC. */
    public const LABEL_TOMBOL_PERBAIKI = 'Perbaiki';

    /**
     * Kirim notifikasi ke PIC: tautan upload bukti tampil sebagai tombol "Perbaiki".
     * Tautan tetap ada di isi pesan sebagai cadangan bila gateway tidak mendukung tombol.
     */
    protected static function kirimKePic(Temuan $t, Pic $pic, string $jenis, string $isi, ?string $media = null): void
    {
        self::kirim($t, $pic->no_wa, $jenis, $isi, $media, $t->mandor, self::LABEL_TOMBOL_PERBAIKI, $t->picUrl());
    }

    public static function kirim(?Temuan $t, ?string $nomor, string $jenis, string $isi, ?string $media = null, ?User $pengirim = null, ?string $tombolLabel = null, ?string $tombolUrl = null): void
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
            'tombol_label' => $tombolUrl ? ($tombolLabel ?: self::LABEL_TOMBOL_PERBAIKI) : null,
            'tombol_url' => $tombolUrl,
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
        $isi = self::renderTemplate('pic_awal', [
            'judul' => $judul,
            'no_tiket' => $t->no_tiket,
            'area_lokasi' => $t->areaLabel(),
            'kategori' => $t->kategori->nama,
            'tingkat_risiko' => $t->severityLabel(),
            'pelapor' => $t->mandor->name,
            'deadline' => $t->deadline_terbaru->format('d/m/Y H:i'),
            'deskripsi' => $t->deskripsi,
            'tautan_pic' => $t->picUrl(),
        ]);
        foreach ($t->pics as $pic) {
            self::kirimKePic($t, $pic, 'awal', $isi, self::media($t));
        }

        return $t->pics->count();
    }

    public static function reminder(Temuan $t, int $no, int $sisaMenit): void
    {
        $t->loadMissing('area', 'lokasi', 'kategori', 'mandor', 'pics');
        $sisa = intdiv($sisaMenit, 60).' jam '.($sisaMenit % 60).' menit';
        $isi = self::renderTemplate('pic_reminder', [
            'nomor_pengingat' => (string) $no,
            'no_tiket' => $t->no_tiket,
            'area_lokasi' => $t->areaLabel(),
            'sisa_waktu' => $sisa,
            'tautan_pic' => $t->picUrl(),
        ]);
        foreach ($t->pics as $pic) {
            self::kirimKePic($t, $pic, "reminder{$no}", $isi);
        }
    }

    public static function eskalasi(Temuan $t, bool $fotoSudahMasuk = false): void
    {
        $t->loadMissing('area.kabag', 'lokasi', 'kategori', 'mandor', 'pics');
        $pics = $t->pics->pluck('nama')->join(', ') ?: '-';
        $template = $fotoSudahMasuk ? 'kabag_eskalasi_foto' : 'kabag_eskalasi';
        $isi = self::renderTemplate($template, [
            'no_tiket' => $t->no_tiket,
            'area' => $t->area->nama,
            'lokasi' => $t->lokasi?->nama ?? '-',
            'kategori' => $t->kategori->nama,
            'tingkat_risiko' => $t->severityLabel(),
            'pelapor' => $t->mandor->name,
            'deskripsi' => $t->deskripsi,
            'deadline' => $t->deadline_terbaru->format('d/m/Y H:i'),
            'daftar_pic' => $pics,
            'tautan_detail' => route('temuan.show', $t),
        ]);
        $kabag = $t->area->kabag;
        if ($kabag) {
            self::kirim($t, $kabag->no_wa, $fotoSudahMasuk ? 'eskalasi_foto' : 'eskalasi', $isi, self::media($t, $fotoSudahMasuk), $t->mandor);
        }
        if (! $fotoSudahMasuk) {
            foreach ($t->pics as $pic) {
                $isiPic = self::renderTemplate('pic_eskalasi', [
                    'no_tiket' => $t->no_tiket,
                    'area_lokasi' => $t->areaLabel(),
                    'tautan_pic' => $t->picUrl(),
                ]);
                self::kirimKePic($t, $pic, 'eskalasi_pic', $isiPic);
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
        $isi = self::renderTemplate('pic_revisi', [
            'no_tiket' => $t->no_tiket,
            'area_lokasi' => $t->areaLabel(),
            'pelapor' => $t->mandor->name,
            'catatan_revisi' => $catatan,
            'deadline' => $t->deadline_terbaru->format('d/m/Y H:i'),
            'tautan_pic' => $t->picUrl(),
        ]);
        foreach ($t->pics as $pic) {
            self::kirimKePic($t, $pic, 'revisi', $isi);
        }
    }

    public static function perintahKabag(Temuan $t, User $kabag): void
    {
        $t->loadMissing('area', 'lokasi', 'mandor', 'pics');
        $isi = self::renderTemplate('pic_perintah_kabag', [
            'nama_kabag' => $kabag->name,
            'no_tiket' => $t->no_tiket,
            'area_lokasi' => $t->areaLabel(),
            'tautan_pic' => $t->picUrl(),
        ]);
        foreach ($t->pics as $pic) {
            self::kirimKePic($t, $pic, 'perintah_kabag', $isi);
        }
    }

    public static function deadlineDiperpanjang(Temuan $t): void
    {
        $t->loadMissing('area', 'lokasi', 'mandor', 'pics');
        $isi = self::renderTemplate('pic_perpanjangan', [
            'no_tiket' => $t->no_tiket,
            'area_lokasi' => $t->areaLabel(),
            'deadline' => $t->deadline_terbaru->format('d/m/Y H:i'),
            'tautan_pic' => $t->picUrl(),
        ]);
        foreach ($t->pics as $pic) {
            self::kirimKePic($t, $pic, 'perpanjangan', $isi);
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
