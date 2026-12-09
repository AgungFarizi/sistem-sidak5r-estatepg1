<?php

namespace App\Services;

use App\Models\Area;
use App\Models\AuditSidak;
use App\Models\Lokasi;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Menghitung data progres audit 5R (persentase dari menu Audit) per area dan per minggu
 * beserta keterangan bulan untuk divisualisasikan pada grafik bagan lilin (candlestick).
 */
class ProgresAudit
{
    /** @var array<int, string> */
    public const BULAN = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /** @var array<int, string> */
    public const BULAN_SINGKAT = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agu',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

    /**
     * Area yang boleh dilihat pengguna: Auditor (mandor) areanya sendiri,
     * Kabag area yang dibawahinya, dan Admin seluruh area.
     *
     * @return Collection<int, Area>
     */
    public static function areaUntuk(User $user): Collection
    {
        $query = Area::with('lokasi')->orderBy('nama');

        if ($user->role === 'mandor') {
            $query->where('id', $user->area_id ?: 0);
        } elseif ($user->role === 'kabag') {
            $query->where('kabag_id', $user->id);
        } elseif ($user->role !== 'admin') {
            $query->whereRaw('1 = 0');
        }

        return $query->get();
    }

    /**
     * Daftar tahun yang tersedia pada audit_sidak (minimal memuat tahun berjalan).
     *
     * @param  Collection<int, Area>  $areas
     * @return array<int, int>
     */
    public static function tahunTersedia(Collection $areas): array
    {
        $areaIds = $areas->pluck('id')->all();
        $tahunDb = $areaIds === []
            ? collect()
            : AuditSidak::query()
                ->whereIn('area_id', $areaIds)
                ->select('tahun')
                ->distinct()
                ->orderByDesc('tahun')
                ->pluck('tahun')
                ->map(fn (mixed $tahun): int => (int) $tahun);

        return $tahunDb
            ->push(now()->year)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();
    }

    /**
     * Menyusun seluruh data progres untuk halaman /progres.
     *
     * @param  array{area_id?: int|null, lokasi_id?: int|null, tahun?: int|null, bulan?: int|null, minggu?: int|null}  $filters
     * @return array<string, mixed>
     */
    public static function hitung(User $user, array $filters = []): array
    {
        $pilihArea = self::areaUntuk($user);
        $tahunList = self::tahunTersedia($pilihArea);

        $tahunDefault = self::tahunDefault($pilihArea);
        $tahun = isset($filters['tahun']) && $filters['tahun'] !== null
            ? (int) $filters['tahun']
            : $tahunDefault;

        $bulan = isset($filters['bulan']) && $filters['bulan'] !== null
            ? (int) $filters['bulan']
            : null;
        if ($bulan !== null && ($bulan < 1 || $bulan > 12)) {
            $bulan = null;
        }

        $minggu = isset($filters['minggu']) && $filters['minggu'] !== null
            ? (int) $filters['minggu']
            : null;
        if ($minggu !== null && ! in_array($minggu, [1, 2], true)) {
            $minggu = null;
        }

        $areaTerpilih = null;
        if ($user->role === 'mandor') {
            $areaTerpilih = $pilihArea->first();
        } elseif (! empty($filters['area_id'])) {
            $areaTerpilih = $pilihArea->firstWhere('id', (int) $filters['area_id']);
        }

        $areasAktif = $areaTerpilih ? collect([$areaTerpilih]) : $pilihArea;
        $lokasiPilihan = $areaTerpilih
            ? $areaTerpilih->lokasi->values()
            : collect();

        $lokasiTerpilih = ! empty($filters['lokasi_id']) && $lokasiPilihan->isNotEmpty()
            ? $lokasiPilihan->firstWhere('id', (int) $filters['lokasi_id'])
            : null;

        $areaIds = $areasAktif->pluck('id')->all();

        $auditsTahunIni = $areaIds === []
            ? collect()
            : AuditSidak::with(['area', 'lokasi', 'mandor'])
                ->whereIn('area_id', $areaIds)
                ->where('tahun', $tahun)
                ->when($lokasiTerpilih, fn ($q) => $q->where('lokasi_id', $lokasiTerpilih->id))
                ->orderBy('bulan')
                ->orderBy('minggu')
                ->orderBy('area_id')
                ->orderBy('lokasi_id')
                ->get();

        // Ambil periode terakhir tahun sebelumnya untuk baseline Open Januari Minggu 1
        $baselineTahunLalu = $areaIds === []
            ? collect()
            : AuditSidak::query()
                ->whereIn('area_id', $areaIds)
                ->where('tahun', $tahun - 1)
                ->where('bulan', 12)
                ->where('minggu', 2)
                ->when($lokasiTerpilih, fn ($q) => $q->where('lokasi_id', $lokasiTerpilih->id))
                ->get(['area_id', 'lokasi_id', 'persentase']);

        $periodeList = self::daftarPeriode($tahun, $bulan, $minggu);

        $lilinUtama = self::bangunLilin(
            $auditsTahunIni,
            $baselineTahunLalu,
            $periodeList,
            $tahun,
            $bulan,
            $minggu
        );

        // Jika menampilkan lebih dari 1 area (Admin / Kabag pada "Semua area"), siapkan bagan lilin per area
        $progresPerArea = collect();
        if (! $areaTerpilih && $pilihArea->isNotEmpty()) {
            $progresPerArea = $pilihArea->map(function (Area $area) use ($auditsTahunIni, $baselineTahunLalu, $periodeList, $tahun, $bulan, $minggu): array {
                $auditArea = $auditsTahunIni->where('area_id', $area->id)->values();
                $baselineArea = $baselineTahunLalu->where('area_id', $area->id)->values();
                $lilin = self::bangunLilin($auditArea, $baselineArea, $periodeList, $tahun, $bulan, $minggu);

                return [
                    'area' => $area,
                    'lilin' => $lilin,
                    'ringkas' => self::ringkasLilin($lilin, $auditArea),
                ];
            })->values();
        }

        // Jika memfokuskan 1 area, siapkan rincian progres per lokasi di area tersebut
        $progresPerLokasi = collect();
        if ($areaTerpilih) {
            $lokasiUntukRingkas = $lokasiTerpilih ? collect([$lokasiTerpilih]) : $areaTerpilih->lokasi;
            $progresPerLokasi = $lokasiUntukRingkas->map(function (Lokasi $lokasi) use ($auditsTahunIni, $baselineTahunLalu, $periodeList, $tahun, $bulan, $minggu): array {
                $auditLokasi = $auditsTahunIni->where('lokasi_id', $lokasi->id)->values();
                $baselineLokasi = $baselineTahunLalu->where('lokasi_id', $lokasi->id)->values();
                $lilin = self::bangunLilin($auditLokasi, $baselineLokasi, $periodeList, $tahun, $bulan, $minggu);

                return [
                    'lokasi' => $lokasi,
                    'lilin' => $lilin,
                    'ringkas' => self::ringkasLilin($lilin, $auditLokasi),
                ];
            })->values();
        }

        $auditTerfilter = $auditsTahunIni
            ->when($bulan !== null, fn (Collection $c): Collection => $c->where('bulan', $bulan))
            ->when($minggu !== null, fn (Collection $c): Collection => $c->where('minggu', $minggu))
            ->values();

        $ringkasUtama = self::ringkasLilin($lilinUtama, $auditTerfilter);
        $areaTertinggi = self::areaTertinggi($progresPerArea);

        return [
            'tahun' => $tahun,
            'tahun_list' => $tahunList,
            'bulan' => $bulan,
            'minggu' => $minggu,
            'bulan_list' => self::BULAN,
            'bulan_singkat' => self::BULAN_SINGKAT,
            'pilih_area' => $pilihArea,
            'area_terpilih' => $areaTerpilih,
            'lokasi_pilihan' => $lokasiPilihan,
            'lokasi_terpilih' => $lokasiTerpilih,
            'lilin_utama' => $lilinUtama,
            'ringkas' => $ringkasUtama,
            'area_tertinggi' => $areaTertinggi,
            'progres_per_area' => $progresPerArea,
            'progres_per_lokasi' => $progresPerLokasi,
            'tabel' => self::bangunTabel($auditsTahunIni, $bulan, $minggu),
            'label_periode' => self::labelPeriode($tahun, $bulan, $minggu),
        ];
    }

    /**
     * Tahun default: tahun berjalan jika sudah ada audit, atau tahun terbaru yang memiliki data.
     *
     * @param  Collection<int, Area>  $areas
     */
    private static function tahunDefault(Collection $areas): int
    {
        $areaIds = $areas->pluck('id')->all();
        $tahunSekarang = now()->year;

        if ($areaIds === []) {
            return $tahunSekarang;
        }

        $adaTahunIni = AuditSidak::query()
            ->whereIn('area_id', $areaIds)
            ->where('tahun', $tahunSekarang)
            ->exists();

        if ($adaTahunIni) {
            return $tahunSekarang;
        }

        $terbaru = AuditSidak::query()
            ->whereIn('area_id', $areaIds)
            ->max('tahun');

        return $terbaru ? (int) $terbaru : $tahunSekarang;
    }

    /**
     * @return array<int, array{bulan: int, minggu: int}>
     */
    private static function daftarPeriode(int $tahun, ?int $bulan, ?int $minggu): array
    {
        $bulanRentang = $bulan !== null ? [$bulan] : range(1, 12);
        $mingguRentang = $minggu !== null ? [$minggu] : [1, 2];

        $periode = [];
        foreach ($bulanRentang as $b) {
            foreach ($mingguRentang as $m) {
                $periode[] = [
                    'tahun' => $tahun,
                    'bulan' => $b,
                    'minggu' => $m,
                ];
            }
        }

        return $periode;
    }

    /**
     * Membentuk titik lilin (Open, High, Low, Close) secara kronologis agar filter bulan/minggu tetap
     * memiliki nilai Open dari minggu sebelumnya.
     *
     * @param  Collection<int, AuditSidak>  $auditsTahunIni
     * @param  Collection<int, AuditSidak>  $baselineTahunLalu
     * @param  array<int, array{tahun: int, bulan: int, minggu: int}>  $periodeTampil
     * @return array<int, array<string, mixed>>
     */
    private static function bangunLilin(
        Collection $auditsTahunIni,
        Collection $baselineTahunLalu,
        array $periodeTampil,
        int $tahun,
        ?int $bulan,
        ?int $minggu
    ): array {
        $prevClose = $baselineTahunLalu->isEmpty()
            ? null
            : round((float) $baselineTahunLalu->avg('persentase'), 2);

        $semuaSlot = [];
        foreach (range(1, 12) as $b) {
            foreach ([1, 2] as $m) {
                $kunci = $b.'-'.$m;
                $slotAudits = $auditsTahunIni
                    ->where('bulan', $b)
                    ->where('minggu', $m)
                    ->values();

                if ($slotAudits->isEmpty()) {
                    $semuaSlot[$kunci] = [
                        'tahun' => $tahun,
                        'bulan' => $b,
                        'nama_bulan' => self::BULAN[$b],
                        'bulan_singkat' => self::BULAN_SINGKAT[$b],
                        'minggu' => $m,
                        'label_minggu' => 'M'.$m,
                        'label_periode' => self::BULAN[$b].' '.$tahun.' · Minggu '.$m,
                        'ada_data' => false,
                        'open' => null,
                        'close' => null,
                        'high' => null,
                        'low' => null,
                        'selisih' => null,
                        'arah' => 'kosong',
                        'jumlah_input' => 0,
                        'rincian' => [],
                    ];

                    continue;
                }

                $nilaiList = $slotAudits->pluck('persentase')->map(fn (mixed $v): float => round((float) $v, 2));
                $close = round((float) $nilaiList->avg(), 2);
                $open = $prevClose ?? $close;
                $minLokasi = round((float) $nilaiList->min(), 2);
                $maxLokasi = round((float) $nilaiList->max(), 2);
                $low = min($open, $close, $minLokasi);
                $high = max($open, $close, $maxLokasi);
                $selisih = $prevClose === null ? null : round($close - $open, 2);

                if ($prevClose === null) {
                    $arah = 'baru';
                } elseif ($selisih > 0) {
                    $arah = 'naik';
                } elseif ($selisih < 0) {
                    $arah = 'turun';
                } else {
                    $arah = 'tetap';
                }

                $semuaSlot[$kunci] = [
                    'tahun' => $tahun,
                    'bulan' => $b,
                    'nama_bulan' => self::BULAN[$b],
                    'bulan_singkat' => self::BULAN_SINGKAT[$b],
                    'minggu' => $m,
                    'label_minggu' => 'M'.$m,
                    'label_periode' => self::BULAN[$b].' '.$tahun.' · Minggu '.$m,
                    'ada_data' => true,
                    'open' => $open,
                    'close' => $close,
                    'high' => $high,
                    'low' => $low,
                    'selisih' => $selisih,
                    'arah' => $arah,
                    'jumlah_input' => $slotAudits->count(),
                    'rincian' => $slotAudits->map(fn (AuditSidak $a): array => [
                        'area' => $a->area?->nama ?? '-',
                        'lokasi' => $a->lokasi?->nama ?? '-',
                        'persentase' => round((float) $a->persentase, 2),
                        'hasil_total' => round((float) $a->hasil_total, 2),
                        'auditor' => $a->mandor?->name ?? '-',
                    ])->all(),
                ];

                $prevClose = $close;
            }
        }

        // Kembalikan hanya slot sesuai filter bulan / minggu
        $hasil = [];
        foreach ($periodeTampil as $p) {
            $kunci = $p['bulan'].'-'.$p['minggu'];
            if (isset($semuaSlot[$kunci])) {
                $hasil[] = $semuaSlot[$kunci];
            }
        }

        return $hasil;
    }

    /**
     * @param  array<int, array<string, mixed>>  $lilin
     * @param  Collection<int, AuditSidak>  $audits
     * @return array<string, mixed>
     */
    private static function ringkasLilin(array $lilin, Collection $audits): array
    {
        $terisi = collect($lilin)->where('ada_data', true)->values();
        $terakhir = $terisi->last();

        return [
            'jumlah_audit' => $audits->count(),
            'jumlah_minggu_terisi' => $terisi->count(),
            'rata_persentase' => $audits->isEmpty() ? null : round((float) $audits->avg('persentase'), 2),
            'tertinggi' => $audits->isEmpty() ? null : round((float) $audits->max('persentase'), 2),
            'terendah' => $audits->isEmpty() ? null : round((float) $audits->min('persentase'), 2),
            'terakhir_persentase' => $terakhir['close'] ?? null,
            'terakhir_periode' => $terakhir['label_periode'] ?? null,
            'terakhir_arah' => $terakhir['arah'] ?? 'kosong',
            'terakhir_selisih' => $terakhir['selisih'] ?? null,
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $progresPerArea
     * @return array{nama: string, rata: float}|null
     */
    private static function areaTertinggi(Collection $progresPerArea): ?array
    {
        $ada = $progresPerArea
            ->filter(fn (array $item): bool => $item['ringkas']['rata_persentase'] !== null)
            ->sortByDesc(fn (array $item): float => (float) $item['ringkas']['rata_persentase']);

        $top = $ada->first();
        if (! $top) {
            return null;
        }

        return [
            'nama' => $top['area']->nama,
            'rata' => (float) $top['ringkas']['rata_persentase'],
        ];
    }

    /**
     * Rincian audit urut terbaru lengkap dengan selisih dari periode sebelumnya untuk lokasi yang sama.
     *
     * @param  Collection<int, AuditSidak>  $auditsTahunIni
     * @return Collection<int, array<string, mixed>>
     */
    private static function bangunTabel(Collection $auditsTahunIni, ?int $bulan, ?int $minggu): Collection
    {
        $prevByLokasi = [];
        $baris = collect();

        $urutKronologis = $auditsTahunIni->sortBy(
            fn (AuditSidak $a): string => sprintf('%06d-%02d-%02d-%06d', $a->lokasi_id, $a->bulan, $a->minggu, $a->id)
        );

        foreach ($urutKronologis as $audit) {
            $persen = round((float) $audit->persentase, 2);
            $prev = $prevByLokasi[$audit->lokasi_id] ?? null;
            $delta = $prev === null ? null : round($persen - $prev, 2);
            $prevByLokasi[$audit->lokasi_id] = $persen;

            if ($bulan !== null && (int) $audit->bulan !== $bulan) {
                continue;
            }
            if ($minggu !== null && (int) $audit->minggu !== $minggu) {
                continue;
            }

            $baris->push([
                'id' => $audit->id,
                'tahun' => (int) $audit->tahun,
                'bulan' => (int) $audit->bulan,
                'nama_bulan' => self::BULAN[(int) $audit->bulan] ?? (string) $audit->bulan,
                'minggu' => (int) $audit->minggu,
                'area' => $audit->area?->nama ?? '-',
                'lokasi' => $audit->lokasi?->nama ?? '-',
                'hasil_total' => round((float) $audit->hasil_total, 2),
                'persentase' => $persen,
                'delta' => $delta,
                'auditor' => $audit->mandor?->name ?? '-',
                'updated_at' => $audit->updated_at,
            ]);
        }

        return $baris->sort(
            fn (array $a, array $b): int => ($b['bulan'] <=> $a['bulan'])
                ?: ($b['minggu'] <=> $a['minggu'])
                ?: strcmp($a['area'], $b['area'])
                ?: strcmp($a['lokasi'], $b['lokasi'])
        )->values();
    }

    private static function labelPeriode(int $tahun, ?int $bulan, ?int $minggu): string
    {
        $bagian = [];
        if ($bulan !== null) {
            $bagian[] = self::BULAN[$bulan] ?? (string) $bulan;
        } else {
            $bagian[] = 'Semua Bulan';
        }
        $bagian[] = (string) $tahun;
        if ($minggu !== null) {
            $bagian[] = 'Minggu '.$minggu;
        }

        return implode(' · ', $bagian);
    }
}
