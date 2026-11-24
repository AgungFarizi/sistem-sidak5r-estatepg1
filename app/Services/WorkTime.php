<?php

namespace App\Services;

use App\Models\HariLibur;
use App\Models\JadwalKerja;
use Carbon\Carbon;

/**
 * Menghitung waktu hanya pada jam kerja / shift (di luar hari libur).
 * Jika jadwal kerja kosong, dianggap 24 jam setiap hari.
 */
class WorkTime
{
    protected static ?array $jadwal = null;
    protected static ?array $libur = null;

    public static function flush(): void
    {
        self::$jadwal = null;
        self::$libur = null;
    }

    protected static function load(): void
    {
        if (self::$jadwal !== null) {
            return;
        }
        self::$jadwal = [];
        foreach (JadwalKerja::orderBy('hari')->orderBy('mulai')->get() as $r) {
            self::$jadwal[$r->hari][] = [$r->mulai, $r->selesai];
        }
        self::$libur = array_flip(HariLibur::pluck('tanggal')->map(fn ($d) => substr((string) $d, 0, 10))->all());
    }

    /** Daftar interval kerja [Carbon mulai, Carbon selesai] pada tanggal tertentu */
    public static function intervals(Carbon $day): array
    {
        self::load();
        $d = $day->copy()->startOfDay();
        if (isset(self::$libur[$d->toDateString()])) {
            return [];
        }
        $out = [];
        foreach (self::$jadwal[$d->dayOfWeekIso] ?? [] as [$m, $s]) {
            $out[] = [$d->copy()->setTimeFromTimeString($m), $d->copy()->setTimeFromTimeString($s)];
        }

        return $out;
    }

    public static function adaJadwal(): bool
    {
        self::load();

        return ! empty(self::$jadwal);
    }

    public static function isWorking(Carbon $t): bool
    {
        if (! self::adaJadwal()) {
            return true;
        }
        foreach (self::intervals($t) as [$a, $b]) {
            if ($t->gte($a) && $t->lt($b)) {
                return true;
            }
        }

        return false;
    }

    /** Tambah sekian menit KERJA ke waktu awal */
    public static function addMinutes(Carbon $from, int $minutes): Carbon
    {
        if ($minutes <= 0) {
            return $from->copy();
        }
        if (! self::adaJadwal()) {
            return $from->copy()->addMinutes($minutes);
        }
        for ($i = 0; $i < 400; $i++) {
            foreach (self::intervals($from->copy()->addDays($i)) as [$a, $b]) {
                $s = $from->gt($a) ? $from : $a;
                if ($s->gte($b)) {
                    continue;
                }
                $avail = intdiv($b->timestamp - $s->timestamp, 60);
                if ($minutes <= $avail) {
                    return $s->copy()->addMinutes($minutes);
                }
                $minutes -= $avail;
            }
        }

        return $from->copy()->addMinutes($minutes);
    }

    /** Jumlah menit KERJA antara dua waktu */
    public static function minutesBetween(Carbon $a, Carbon $b): int
    {
        if ($b->lte($a)) {
            return 0;
        }
        if (! self::adaJadwal()) {
            return intdiv($b->timestamp - $a->timestamp, 60);
        }
        $total = 0;
        $days = min(400, (int) $a->copy()->startOfDay()->diffInDays($b->copy()->startOfDay()) + 1);
        for ($i = 0; $i <= $days; $i++) {
            foreach (self::intervals($a->copy()->addDays($i)) as [$s, $e]) {
                $from = $a->gt($s) ? $a : $s;
                $to = $b->lt($e) ? $b : $e;
                if ($to->gt($from)) {
                    $total += intdiv($to->timestamp - $from->timestamp, 60);
                }
            }
        }

        return $total;
    }
}
