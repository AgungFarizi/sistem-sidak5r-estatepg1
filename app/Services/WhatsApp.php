<?php

namespace App\Services;

use App\Models\Foto;
use App\Models\NotifikasiLog;
use App\Models\Temuan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Adapter pengiriman WhatsApp. Ganti isi send() bila memakai penyedia lain
 * (mis. WhatsApp Business API resmi); bagian lain aplikasi tidak perlu diubah.
 */
class WhatsApp
{
    public static function normalisasi(string $nomor): string
    {
        $n = preg_replace('/\D+/', '', $nomor);
        if (str_starts_with($n, '0')) {
            return '62'.substr($n, 1);
        }
        if (str_starts_with($n, '8')) {
            return '62'.$n;
        }

        return $n;
    }

    public function send(NotifikasiLog $log): void
    {
        $to = self::normalisasi($log->tujuan);
        $tombolUrl = $log->tombol_url;
        $tombolLabel = $log->tombol_label ?: 'Perbaiki';

        if (config('sidak.wa.driver') === 'log') {
            $tombol = $tombolUrl ? "\n[Tombol: {$tombolLabel} -> {$tombolUrl}]" : '';
            Log::info('[WA-LOG] ke '.$to."\n".$log->isi.$tombol, ['media' => $log->media_url]);
            $log->update(['status' => 'terkirim', 'sent_at' => now(), 'error' => 'Driver log: pesan tidak dikirim sungguhan']);

            return;
        }

        $token = optional($log->pengirim)->wa_token ?: config('sidak.wa.fallback_token');
        if (! $token) {
            $log->update(['status' => 'gagal', 'error' => 'Token gateway WhatsApp pengirim belum diisi (menu Profil).']);

            return;
        }

        if ($log->jenis === 'foto_masuk' && $log->temuan_id) {
            $temuanPerbaikan = Temuan::query()->find($log->temuan_id);
            $fotosPerbaikan = $temuanPerbaikan?->fotoSesudah()->orderBy('id')->limit(3)->get()
                ->filter(fn (Foto $foto): bool => $foto->tersedia())
                ->values();

            if ($fotosPerbaikan?->isNotEmpty()) {
                $sudahTerkirim = (int) $log->media_sent_count;

                foreach ($fotosPerbaikan as $urutan => $foto) {
                    if ($urutan < $sudahTerkirim) {
                        continue;
                    }

                    $this->kirimPesan($token, $to, $urutan === 0 ? $log->isi : '', $log, true, null, $foto);
                    $log->update(['media_sent_count' => $urutan + 1]);
                }

                $this->tandaiTerkirim($log);

                return;
            }
        }

        $fotoAwal = null;
        if ($log->jenis === 'awal' && $log->temuan_id) {
            $temuan = Temuan::query()->find($log->temuan_id);
            $fotoAwal = $temuan?->fotoSebelum()->orderBy('id')->get()
                ->first(fn (Foto $foto): bool => $foto->tersedia());

        }

        if (! $tombolUrl || ! config('sidak.wa.tombol')) {
            $this->kirimPesan($token, $to, $log->isi, $log, true, null, $fotoAwal);
            $this->tandaiTerkirim($log);

            return;
        }

        // Tautan dipindah dari teks ke tombol. Isi pesan di log tetap utuh (berisi tautan).
        // Foto, teks, dan tombol dikirim dalam SATU pesan.
        try {
            $this->kirimPesan($token, $to, $this->tanpaTautan($log->isi, $tombolUrl), $log, true, [
                'label' => $tombolLabel,
                'url' => $tombolUrl,
            ], $fotoAwal);
        } catch (\Throwable $e) {
            // Gateway/perangkat menolak tombol: kirim ulang sebagai satu pesan teks berisi tautan agar PIC tetap menerima.
            Log::warning('[WA] Tombol ditolak gateway, kirim tautan sebagai teks. '.$e->getMessage());
            $this->kirimPesan($token, $to, $log->isi, $log, true, null, $fotoAwal);
        }

        $this->tandaiTerkirim($log);
    }

    private function tandaiTerkirim(NotifikasiLog $log): void
    {
        $log->update(['status' => 'terkirim', 'sent_at' => now(), 'error' => null]);
    }

    /** Buang tautan dari teks (sudah ada di tombol); titik dua penutup diganti titik. */
    private function tanpaTautan(string $isi, string $url): string
    {
        $teks = trim(preg_replace("/[ \t]+\n/", "\n", str_replace($url, '', $isi)));

        return preg_replace('/:\s*$/', '.', $teks);
    }

    /**
     * Kirim satu pesan ke gateway. Foto temuan dilampirkan bila ada; $tombol (label + url)
     * dikirim sebagai tombol URL Fonnte (templateJSON) pada request yang sama.
     *
     * @param  array{label: string, url: string}|null  $tombol
     */
    private function kirimPesan(
        string $token,
        string $to,
        string $teks,
        NotifikasiLog $log,
        bool $lampirkanFoto = true,
        ?array $tombol = null,
        ?Foto $foto = null
    ): void {
        $payload = [
            'target' => $to,
            'message' => $teks,
        ];

        if ($tombol) {
            $payload['templateJSON'] = json_encode([
                'message' => $teks,
                'footer' => 'Sidak 5R',
                'buttons' => [['message' => $tombol['label'], 'url' => $tombol['url']]],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        $mediaUrl = $foto?->url() ?? $log->media_url;
        $mediaPath = $foto && $foto->tersedia()
            ? Storage::disk('public')->path($foto->path)
            : $this->localMediaPath($log);

        if ($lampirkanFoto && $this->isPublicMediaUrl($mediaUrl)) {
            $payload['url'] = $mediaUrl;
            $res = Http::timeout(30)
                ->withHeaders(['Authorization' => $token])
                ->asForm()
                ->post(config('sidak.wa.fonnte_url'), $payload);
        } elseif ($lampirkanFoto && $mediaPath) {
            $file = fopen($mediaPath, 'r');
            if ($file === false) {
                throw new \RuntimeException('Foto temuan tidak dapat dibuka untuk dikirim ke WhatsApp.');
            }

            try {
                $res = Http::timeout(30)
                    ->withHeaders(['Authorization' => $token])
                    ->attach('file', $file, basename($mediaPath))
                    ->post(config('sidak.wa.fonnte_url'), $payload);
            } finally {
                fclose($file);
            }
        } else {
            $res = Http::timeout(30)
                ->withHeaders(['Authorization' => $token])
                ->asForm()
                ->post(config('sidak.wa.fonnte_url'), $payload);
        }

        if (! ($res->successful() && $res->json('status') === true)) {
            throw new \RuntimeException('Gateway menolak: '.mb_substr($res->body(), 0, 300));
        }
    }

    private function isPublicMediaUrl(?string $url): bool
    {
        if (! $url) {
            return false;
        }

        $host = parse_url($url, PHP_URL_HOST);
        if (! is_string($host) || $host === '') {
            return false;
        }

        $host = strtolower(trim($host, '[]'));
        if (in_array($host, ['localhost', '127.0.0.1', '::1'], true) || str_ends_with($host, '.test') || str_ends_with($host, '.local')) {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        }

        return true;
    }

    private function localMediaPath(NotifikasiLog $log): ?string
    {
        if (! $log->temuan_id) {
            return null;
        }

        $temuan = Temuan::query()->find($log->temuan_id);
        if (! $temuan) {
            return null;
        }

        $foto = match ($log->jenis) {
            'awal' => $temuan->foto()->where('jenis', 'wa_kolase')->latest('id')->first() ?? $temuan->fotoSebelum()->first(),
            'eskalasi' => $temuan->fotoSebelum()->first(),
            'eskalasi_foto' => $temuan->fotoSesudah()->latest('id')->first() ?? $temuan->fotoSebelum()->first(),
            default => null,
        };

        if (! $foto || ! $foto->tersedia()) {
            return null;
        }

        return Storage::disk('public')->path($foto->path);
    }
}
