<?php

namespace App\Services;

use App\Models\Area;
use App\Models\Lokasi;
use App\Models\Penilaian;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Akumulasi penilaian 5R manual (nilai 1-5) dari seluruh mandor: peringkat lokasi (Kijung, Lakop,
 * Divisi 2, ...) gabungan semua area, peringkat area, dan matriks area x lokasi.
 *
 * Nilai yang dihitung adalah rata-rata SEMUA penilaian pada periode terpilih (bukan hanya yang terbaru).
 * Rata-rata yang sama mendapat peringkat yang sama.
 */
class NilaiAkumulasi
{
    public const PERIODE = [
        'semua' => 'Semua waktu',
        'bulan_ini' => 'Bulan ini',
        '30_hari' => '30 hari terakhir',
        '90_hari' => '90 hari terakhir',
        'tahun_ini' => 'Tahun ini',
    ];

    public static function periodeValid(mixed $periode): string
    {
        return is_string($periode) && array_key_exists($periode, self::PERIODE) ? $periode : 'semua';
    }

    /** Batas awal periode (null = tanpa batas) */
    public static function mulai(string $periode): ?CarbonInterface
    {
        return match ($periode) {
            'bulan_ini' => now()->startOfMonth(),
            '30_hari' => now()->subDays(30)->startOfDay(),
            '90_hari' => now()->subDays(90)->startOfDay(),
            'tahun_ini' => now()->startOfYear(),
            default => null,
        };
    }

    /** Area yang boleh dilihat: Admin semuanya, Kabag areanya sendiri, peran lain tidak ada */
    public static function areaUntuk(User $u): Collection
    {
        $q = Area::with('lokasi')->orderBy('nama');

        if ($u->role === 'kabag') {
            $q->where('kabag_id', $u->id);
        } elseif ($u->role !== 'admin') {
            $q->whereRaw('1 = 0');
        }

        return $q->get();
    }

    /** Ringkasan sekumpulan baris penilaian: jumlah, rata-rata, banyak mandor, banyak area */
    protected static function ringkas(Collection $baris): array
    {
        return [
            'jumlah' => $baris->count(),
            'rata' => $baris->isEmpty() ? null : round((float) $baris->avg('nilai'), 2),
            'mandor' => $baris->pluck('mandor_id')->unique()->count(),
            'jml_area' => $baris->pluck('area_id')->unique()->count(),
        ];
    }

    /** Urutkan dari rata-rata tertinggi dan beri peringkat (rata-rata sama = peringkat sama) */
    protected static function peringkat(Collection $items): Collection
    {
        $nilai = $items->pluck('rata')->filter(fn ($r) => $r !== null);

        return $items
            ->map(function (array $i) use ($nilai) {
                $i['peringkat'] = $i['rata'] === null ? null : 1 + $nilai->filter(fn ($r) => $r > $i['rata'])->count();
                $i['tertinggi'] = $i['peringkat'] === 1;

                return $i;
            })
            ->sort(fn ($a, $b) => (($b['rata'] ?? -1) <=> ($a['rata'] ?? -1))
                ?: ($b['jumlah'] <=> $a['jumlah'])
                ?: strcmp($a['nama'], $b['nama']))
            ->values();
    }

    public static function hitung(User $u, string $periode = 'semua', ?int $areaId = null): array
    {
        $periode = self::periodeValid($periode);
        $pilihArea = self::areaUntuk($u);
        $areaTerpilih = ($areaId && $pilihArea->contains('id', $areaId)) ? $areaId : null;
        $areas = $areaTerpilih ? $pilihArea->where('id', $areaTerpilih)->values() : $pilihArea;

        $baris = Penilaian::query()
            ->whereIn('area_id', $areas->pluck('id')->all())
            ->when(self::mulai($periode), fn ($q, $dari) => $q->where('dinilai_at', '>=', $dari))
            ->get(['area_id', 'lokasi_id', 'mandor_id', 'nilai']);

        // Kolom lokasi: Kijung, Lakop, Divisi 2 lebih dulu, lokasi tambahan menyusul
        $semuaLokasi = $areas->flatMap(fn (Area $a) => $a->lokasi);
        $urutan = array_flip(Lokasi::STANDAR);
        $kolom = $semuaLokasi->pluck('nama')->unique()
            ->sortBy(fn (string $n) => sprintf('%02d', $urutan[$n] ?? 99).$n)
            ->values();

        // Peringkat lokasi: semua penilaian dari semua area dengan nama lokasi yang sama digabung
        $lokasi = self::peringkat($kolom->map(function (string $nama) use ($semuaLokasi, $baris) {
            $ids = $semuaLokasi->where('nama', $nama)->pluck('id')->all();

            return ['nama' => $nama] + self::ringkas($baris->whereIn('lokasi_id', $ids));
        }));

        // Matriks area x lokasi
        $matriks = $areas->map(function (Area $a) use ($kolom, $baris) {
            $sel = [];
            foreach ($kolom as $nama) {
                $l = $a->lokasi->firstWhere('nama', $nama);
                $r = $l ? self::ringkas($baris->where('lokasi_id', $l->id)) : null;
                $sel[$nama] = ($r && $r['jumlah'] > 0) ? $r : null;
            }

            return ['area' => $a, 'nama' => $a->nama, 'sel' => $sel] + self::ringkas($baris->where('area_id', $a->id));
        })->values();

        // Nilai tertinggi tiap kolom (disorot hanya bila ada minimal dua area yang bisa dibandingkan)
        $terbaik = [];
        foreach ($kolom as $nama) {
            $nilai = $matriks->map(fn ($m) => $m['sel'][$nama]['rata'] ?? null)->filter(fn ($v) => $v !== null);
            $terbaik[$nama] = $nilai->count() >= 2 ? $nilai->max() : null;
        }

        $area = self::peringkat($matriks);

        return [
            'periode' => $periode,
            'label_periode' => self::PERIODE[$periode],
            'area_id' => $areaTerpilih,
            'pilih_area' => $pilihArea,
            'total' => $baris->count(),
            'mandor' => $baris->pluck('mandor_id')->unique()->count(),
            'area_dinilai' => $baris->pluck('area_id')->unique()->count(),
            'lokasi' => $lokasi,
            'area' => $area,
            'kolom' => $kolom->all(),
            'matriks' => $matriks,
            'terbaik' => $terbaik,
            'lokasi_tertinggi' => $lokasi->first(fn ($i) => $i['tertinggi']),
            'area_tertinggi' => $area->first(fn ($i) => $i['tertinggi']),
        ];
    }
}
