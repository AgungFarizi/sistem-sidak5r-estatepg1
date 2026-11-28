<?php

namespace App\Services;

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

        if (config('sidak.wa.driver') === 'log') {
            Log::info('[WA-LOG] ke '.$to."\n".$log->isi, ['media' => $log->media_url]);
            $log->update(['status' => 'terkirim', 'sent_at' => now(), 'error' => 'Driver log: pesan tidak dikirim sungguhan']);

            return;
        }

        $token = optional($log->pengirim)->wa_token ?: config('sidak.wa.fallback_token');
        if (! $token) {
            $log->update(['status' => 'gagal', 'error' => 'Token gateway WhatsApp pengirim belum diisi (menu Profil).']);

            return;
        }

        $payload = [
            'target' => $to,
            'message' => $log->isi,
        ];

        if ($this->isPublicMediaUrl($log->media_url)) {
            $payload['url'] = $log->media_url;
            $res = Http::timeout(30)
                ->withHeaders(['Authorization' => $token])
                ->asForm()
                ->post(config('sidak.wa.fonnte_url'), $payload);
        } elseif ($mediaPath = $this->localMediaPath($log)) {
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

        if ($res->successful() && $res->json('status') === true) {
            $log->update(['status' => 'terkirim', 'sent_at' => now(), 'error' => null]);

            return;
        }

        throw new \RuntimeException('Gateway menolak: '.mb_substr($res->body(), 0, 300));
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
            'awal', 'eskalasi' => $temuan->fotoSebelum()->first(),
            'eskalasi_foto' => $temuan->fotoSesudah()->latest('id')->first() ?? $temuan->fotoSebelum()->first(),
            default => null,
        };

        if (! $foto || ! $foto->tersedia()) {
            return null;
        }

        return Storage::disk('public')->path($foto->path);
    }
}
