<?php

namespace App\Services;

use App\Models\Area;
use App\Models\Kategori;
use App\Models\Setting;
use App\Models\Temuan;
use Carbon\Carbon;

/**
 * Skor 5R = 100 - total poin penalti temuan pada periode (minimal 0).
 * Bobot dapat diubah di menu Pengaturan.
 */
class Skor5R
{
    public static function bobot(): array
    {
        return [
            'ringan' => (int) Setting::get('skor_ringan', 1),
            'sedang' => (int) Setting::get('skor_sedang', 3),
            'berat'  => (int) Setting::get('skor_berat', 5),
            'telat'  => (int) Setting::get('skor_telat', 2),
        ];
    }

    public static function penalti(Temuan $t, array $b): int
    {
        $p = $b[$t->severity] ?? 0;
        $telat = $t->pernah_eskalasi || ($t->ditutup_at && $t->ditutup_at->gt($t->deadline_terbaru));

        return $p + ($telat ? $b['telat'] : 0);
    }

    public static function hitung(Carbon $dari, Carbon $sampai, ?int $kabagId = null, ?int $areaId = null): array
    {
        $b = self::bobot();
        $kategori = Kategori::orderBy('id')->get();
        $areas = Area::orderBy('nama')->when($kabagId, fn ($q) => $q->where('kabag_id', $kabagId))->when($areaId !== null, fn ($q) => $q->where('id', $areaId))->get();
        $temuan = Temuan::whereBetween('tanggal_temuan', [$dari, $sampai])->get()->groupBy('area_id');

        $hasil = [];
        foreach ($areas as $a) {
            $rows = $temuan->get($a->id, collect());
            $perKat = [];
            foreach ($kategori as $k) {
                $r = $rows->where('kategori_id', $k->id);
                $pen = $r->sum(fn ($t) => self::penalti($t, $b));
                $perKat[] = ['nama' => $k->nama, 'jumlah' => $r->count(), 'penalti' => $pen, 'skor' => max(0, 100 - $pen)];
            }
            $pen = $rows->sum(fn ($t) => self::penalti($t, $b));
            $hasil[] = [
                'area'     => $a,
                'jumlah'   => $rows->count(),
                'penalti'  => $pen,
                'skor'     => max(0, 100 - $pen),
                'kategori' => $perKat,
            ];
        }

        return $hasil;
    }

    /** [label, kelas teks, kelas batang] */
    public static function label(int $skor): array
    {
        if ($skor >= 90) {
            return ['Baik', 'text-brand', 'bg-brand'];
        }
        if ($skor >= 75) {
            return ['Cukup', 'text-accent-ink', 'bg-accent'];
        }

        return ['Perlu perhatian', 'text-red-700', 'bg-red-500'];
    }
}
