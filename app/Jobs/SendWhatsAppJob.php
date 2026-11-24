<?php

namespace App\Jobs;

use App\Models\NotifikasiLog;
use App\Services\WhatsApp;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendWhatsAppJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public array $backoff = [60, 300];

    public function __construct(public int $logId)
    {
    }

    public function handle(WhatsApp $wa): void
    {
        $log = NotifikasiLog::find($this->logId);
        if (! $log || $log->status === 'terkirim') {
            return;
        }
        $wa->send($log);
    }

    public function failed(\Throwable $e): void
    {
        NotifikasiLog::whereKey($this->logId)->update(['status' => 'gagal', 'error' => mb_substr($e->getMessage(), 0, 500)]);
    }
}
