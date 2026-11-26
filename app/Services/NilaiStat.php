<?php

namespace App\Services;

use App\Models\Area;
use App\Models\Lokasi;
use App\Models\Penilaian;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Statistik penilaian 5R manual (nilai 1-5): nilai terakhir per lokasi, dibandingkan dengan
 * penilaian sebelumnya, lengkap dengan arah (naik / turun / tetap) dan persen perubahan.
 */
class NilaiStat
{
    public const MAKS = 5;

    /** arah: naik | turun | tetap | baru (belum ada pembanding) | kosong (belum pernah dinilai) */
    public static function arah(?float $sekarang, ?float $lalu): string
    {
        if ($sekarang === null) {
            return 'kosong';
        }
        if ($lalu === null) {
            return 'baru';
        }
        $d = round($sekarang - $lalu, 2);

        return $d > 0 ? 'naik' : ($d < 0 ? 'turun' : 'tetap');
    }

    public static function persen(?float $sekarang, ?float $lalu): ?int
    {
        return ($sekarang === null || $lalu === null || $lalu <= 0) ? null : (int) round(($sekarang - $lalu) / $lalu * 100);
    }

    /** Statistik satu lokasi: nilai terakhir, pembanding, arah, persen, dan riwayat (urut lama ke baru) */
    public static function lokasi(Lokasi $l, int $n = 6): array
    {
        $rows = Penilaian::with('mandor')->where('lokasi_id', $l->id)
            ->orderByDesc('dinilai_at')->orderByDesc('id')->limit($n)->get();
        $akhir = $rows->get(0);
        $nilai = $akhir?->nilai;
        $lalu = $rows->get(1)?->nilai;

        return [
            'lokasi'       => $l,
            'nilai'        => $nilai,
            'sebelumnya'   => $lalu,
            'selisih'      => ($nilai !== null && $lalu !== null) ? $nilai - $lalu : null,
            'persen'       => self::persen($nilai, $lalu),
            'arah'         => self::arah($nilai, $lalu),
            'persen_nilai' => $nilai !== null ? (int) round($nilai / self::MAKS * 100) : null,
            'tanggal'      => $akhir?->dinilai_at,
            'oleh'         => $akhir?->mandor?->name,
            'catatan'      => $akhir?->catatan,
            'rata'         => $rows->isEmpty() ? null : round($rows->avg('nilai'), 1),
            'riwayat'      => $rows->reverse()->values()->map(fn ($r) => ['nilai' => $r->nilai, 'tanggal' => $r->dinilai_at])->all(),
        ];
    }

    /** Ringkasan satu area: rata-rata nilai terakhir seluruh lokasi dan perubahannya */
    public static function area(Area $a): array
    {
        $lokasi = $a->lokasi->map(fn ($l) => self::lokasi($l))->all();
        $ada = collect($lokasi)->whereNotNull('nilai');
        $banding = $ada->whereNotNull('sebelumnya');
        $rata = $ada->isEmpty() ? null : round($ada->avg('nilai'), 1);
        $sekarang = $banding->isEmpty() ? null : (float) $banding->avg('nilai');
        $lalu = $banding->isEmpty() ? null : (float) $banding->avg('sebelumnya');
        $hitung = collect($lokasi)->countBy('arah');

        return [
            'area'         => $a,
            'lokasi'       => $lokasi,
            'rata'         => $rata,
            'persen_nilai' => $rata !== null ? (int) round($rata / self::MAKS * 100) : null,
            'arah'         => $ada->isEmpty() ? 'kosong' : ($banding->isEmpty() ? 'baru' : self::arah($sekarang, $lalu)),
            'persen'       => self::persen($sekarang, $lalu),
            'naik'         => $hitung->get('naik', 0),
            'turun'        => $hitung->get('turun', 0),
            'tetap'        => $hitung->get('tetap', 0),
            'belum'        => $hitung->get('kosong', 0),
        ];
    }

    /** Area yang boleh dilihat pengguna: mandor areanya, kabag areanya, admin & manajemen semuanya */
    public static function untuk(User $u, ?int $areaId = null): Collection
    {
        $q = Area::with('lokasi')->orderBy('nama')->when($areaId, fn ($x) => $x->where('id', $areaId));
        if ($u->role === 'mandor') {
            $q->where('id', $u->area_id ?: 0);
        } elseif ($u->role === 'kabag') {
            $q->where('kabag_id', $u->id);
        }

        return $q->get()->map(fn ($a) => self::area($a));
    }
}
