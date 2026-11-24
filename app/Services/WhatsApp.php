<?php

namespace App\Services;

use App\Models\NotifikasiLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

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
            return '62' . substr($n, 1);
        }
        if (str_starts_with($n, '8')) {
            return '62' . $n;
        }

        return $n;
    }

    public function send(NotifikasiLog $log): void
    {
        $to = self::normalisasi($log->tujuan);

        if (config('sidak.wa.driver') === 'log') {
            Log::info('[WA-LOG] ke ' . $to . "\n" . $log->isi, ['media' => $log->media_url]);
            $log->update(['status' => 'terkirim', 'sent_at' => now(), 'error' => 'Driver log: pesan tidak dikirim sungguhan']);

            return;
        }

        $token = optional($log->pengirim)->wa_token ?: config('sidak.wa.fallback_token');
        if (! $token) {
            $log->update(['status' => 'gagal', 'error' => 'Token gateway WhatsApp pengirim belum diisi (menu Profil).']);

            return;
        }

        $res = Http::timeout(30)
            ->withHeaders(['Authorization' => $token])
            ->asForm()
            ->post(config('sidak.wa.fonnte_url'), array_filter([
                'target'  => $to,
                'message' => $log->isi,
                'url'     => $log->media_url,
            ]));

        if ($res->successful() && $res->json('status') === true) {
            $log->update(['status' => 'terkirim', 'sent_at' => now(), 'error' => null]);

            return;
        }

        throw new \RuntimeException('Gateway menolak: ' . mb_substr($res->body(), 0, 300));
    }
}
