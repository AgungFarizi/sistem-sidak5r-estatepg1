<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\AuditSidak;
use App\Models\User;
use App\Services\AuditExcelExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AuditController extends Controller
{
    public function index(Request $request): View
    {
        return $this->indexForArea($request, 'mixer');
    }

    public function dippingIndex(Request $request): View
    {
        return $this->indexForArea($request, 'dipping');
    }

    public function officeIndex(Request $request): View
    {
        return $this->indexForArea($request, 'office');
    }

    public function fieldSupportIndex(Request $request): View
    {
        return $this->indexForArea($request, 'field-support');
    }

    public function workshopIndex(Request $request): View
    {
        return $this->indexForArea($request, 'workshop');
    }

    private function indexForArea(Request $request, string $jenis): View
    {
        $user = $request->user();
        $area = $this->areaForAudit($user, $jenis);
        $auditConfig = $this->auditConfiguration($jenis);
        $filters = $request->validate([
            'lokasi_id' => ['nullable', 'integer', Rule::exists('lokasi', 'id')->where('area_id', $area->id)],
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', 'between:2020,2100'],
            'minggu' => ['nullable', 'integer', 'in:1,2'],
        ]);
        $lokasiList = $area->lokasi()->orderBy('id')->get();
        $lokasiId = (int) ($filters['lokasi_id'] ?? $lokasiList->first()?->id ?? 0);
        $bulan = (int) ($filters['bulan'] ?? now()->month);
        $tahun = (int) ($filters['tahun'] ?? now()->year);
        $minggu = (int) ($filters['minggu'] ?? (now()->day <= 15 ? 1 : 2));

        $audit = $lokasiId
            ? AuditSidak::with('mandor')->where('lokasi_id', $lokasiId)
                ->where('tahun', $tahun)->where('bulan', $bulan)->where('minggu', $minggu)->first()
            : null;

        return view('audit.index', [
            'area' => $area,
            'lokasiList' => $lokasiList,
            'lokasiId' => $lokasiId,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'minggu' => $minggu,
            'audit' => $audit,
            'riwayat' => AuditSidak::with(['lokasi', 'mandor'])->where('area_id', $area->id)
                ->orderByDesc('tahun')->orderByDesc('bulan')->orderByDesc('minggu')->limit(12)->get(),
            'kelompok' => $auditConfig['kelompok'],
            'skala' => $auditConfig['skala'],
            'parameterMaksimum' => $auditConfig['parameter_maksimum'],
            'routeIndexName' => $this->routeName($jenis, 'index'),
            'routeStoreName' => $this->routeName($jenis, 'store'),
            'routeExportName' => $this->routeName($jenis, 'export'),
            'routeDeleteName' => $this->routeName($jenis, 'destroy'),
            'bulanList' => [
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->storeForArea($request, 'mixer');
    }

    public function dippingStore(Request $request): RedirectResponse
    {
        return $this->storeForArea($request, 'dipping');
    }

    public function officeStore(Request $request): RedirectResponse
    {
        return $this->storeForArea($request, 'office');
    }

    public function fieldSupportStore(Request $request): RedirectResponse
    {
        return $this->storeForArea($request, 'field-support');
    }

    public function workshopStore(Request $request): RedirectResponse
    {
        return $this->storeForArea($request, 'workshop');
    }

    public function destroy(Request $request, AuditSidak $audit): RedirectResponse
    {
        return $this->destroyForArea($request, $audit, 'mixer');
    }

    public function dippingDestroy(Request $request, AuditSidak $audit): RedirectResponse
    {
        return $this->destroyForArea($request, $audit, 'dipping');
    }

    public function officeDestroy(Request $request, AuditSidak $audit): RedirectResponse
    {
        return $this->destroyForArea($request, $audit, 'office');
    }

    public function fieldSupportDestroy(Request $request, AuditSidak $audit): RedirectResponse
    {
        return $this->destroyForArea($request, $audit, 'field-support');
    }

    public function workshopDestroy(Request $request, AuditSidak $audit): RedirectResponse
    {
        return $this->destroyForArea($request, $audit, 'workshop');
    }

    private function storeForArea(Request $request, string $jenis): RedirectResponse
    {
        $user = $request->user();
        $area = $this->areaForAudit($user, $jenis);
        $auditConfig = $this->auditConfiguration($jenis);
        $kelompok = $auditConfig['kelompok'];
        $poin = collect($kelompok)->flatMap(fn (array $bagian): array => $bagian['poin'])->values();
        $indeksPoin = $poin->mapWithKeys(fn (array $butir, int $index): array => [$butir['kode'] => $index]);
        $rules = [
            'lokasi_id' => ['required', 'integer', Rule::exists('lokasi', 'id')->where('area_id', $area->id)],
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tahun' => ['required', 'integer', 'between:2020,2100'],
            'minggu' => ['required', 'integer', 'in:1,2'],
            'nilai' => ['required', 'array', 'size:'.$poin->count()],
        ];

        foreach ($poin as $index => $butir) {
            $rules['nilai.'.$index] = ['required', 'integer', 'between:0,5'];
        }

        $data = $request->validate($rules, [
            'lokasi_id.required' => 'Pilih lokasi '.$area->nama.'.',
            'lokasi_id.exists' => 'Lokasi tidak sesuai dengan area '.$area->nama.' Anda.',
            'bulan.required' => 'Pilih bulan audit.',
            'tahun.required' => 'Pilih tahun audit.',
            'minggu.required' => 'Pilih minggu audit.',
            'nilai.size' => 'Isi nilai untuk semua '.$poin->count().' butir audit.',
            'nilai.*.required' => 'Semua butir audit wajib diberi nilai.',
            'nilai.*.between' => 'Nilai audit harus berada pada skala 0 sampai 5.',
        ]);

        $nilai = [];
        $hasilTotal = 0;
        foreach ($kelompok as $bagian) {
            $subtotal = 0;
            foreach ($bagian['poin'] as $butir) {
                $score = (int) $data['nilai'][$indeksPoin[$butir['kode']]];
                $nilai[$butir['kode']] = $score;
                if ($butir['masuk_rumus'] ?? true) {
                    $subtotal += $score;
                }
            }
            $hasilTotal += $subtotal * $bagian['bobot'];
        }

        $hasilTotal = round($hasilTotal, 2);
        $persentase = round(($hasilTotal / $auditConfig['parameter_maksimum']) * 100, 2);

        DB::transaction(function () use ($data, $user, $area, $nilai, $hasilTotal, $persentase): void {
            AuditSidak::updateOrCreate(
                [
                    'lokasi_id' => $data['lokasi_id'],
                    'tahun' => $data['tahun'],
                    'bulan' => $data['bulan'],
                    'minggu' => $data['minggu'],
                ],
                [
                    'mandor_id' => $user->id,
                    'area_id' => $area->id,
                    'nilai' => $nilai,
                    'hasil_total' => $hasilTotal,
                    'persentase' => $persentase,
                ]
            );
        });

        return redirect()->route($this->routeName($jenis, 'index'), [
            'lokasi_id' => $data['lokasi_id'],
            'bulan' => $data['bulan'],
            'tahun' => $data['tahun'],
            'minggu' => $data['minggu'],
        ])->with('ok', 'Hasil audit '.$area->nama.' berhasil disimpan.');
    }

    private function destroyForArea(Request $request, AuditSidak $audit, string $jenis): RedirectResponse
    {
        $area = $this->areaForAudit($request->user(), $jenis);
        abort_unless((int) $audit->area_id === (int) $area->id, 404);

        $tahun = $audit->tahun;
        $audit->delete();

        return redirect()->route($this->routeName($jenis, 'index'), ['tahun' => $tahun])
            ->with('ok', 'Riwayat audit '.$area->nama.' berhasil dihapus.');
    }

    public function export(Request $request, AuditExcelExporter $exporter): BinaryFileResponse|RedirectResponse
    {
        return $this->exportForArea($request, $exporter, 'mixer');
    }

    public function dippingExport(Request $request, AuditExcelExporter $exporter): BinaryFileResponse|RedirectResponse
    {
        return $this->exportForArea($request, $exporter, 'dipping');
    }

    public function officeExport(Request $request, AuditExcelExporter $exporter): BinaryFileResponse|RedirectResponse
    {
        return $this->exportForArea($request, $exporter, 'office');
    }

    public function fieldSupportExport(Request $request, AuditExcelExporter $exporter): BinaryFileResponse|RedirectResponse
    {
        return $this->exportForArea($request, $exporter, 'field-support');
    }

    public function workshopExport(Request $request, AuditExcelExporter $exporter): BinaryFileResponse|RedirectResponse
    {
        return $this->exportForArea($request, $exporter, 'workshop');
    }

    private function exportForArea(Request $request, AuditExcelExporter $exporter, string $jenis): BinaryFileResponse|RedirectResponse
    {
        $tahun = $request->validate([
            'tahun' => ['required', 'integer', 'between:2020,2100'],
        ])['tahun'];
        $area = $this->areaForAudit($request->user(), $jenis);
        $audits = AuditSidak::with('lokasi')
            ->where('area_id', $area->id)
            ->where('tahun', $tahun)
            ->orderBy('bulan')
            ->orderBy('minggu')
            ->get();

        if ($audits->isEmpty()) {
            return redirect()->route($this->routeName($jenis, 'index'), ['tahun' => $tahun])
                ->with('error', 'Belum ada hasil audit '.$area->nama.' yang tersimpan untuk tahun '.$tahun.'.');
        }

        return $exporter->download($audits, $area->lokasi()->get(), (int) $tahun, $jenis);
    }

    private function areaForAudit(User $user, string $jenis): Area
    {
        $namaArea = match ($jenis) {
            'mixer' => 'mixer',
            'dipping' => 'dipping',
            'office' => 'office',
            'field-support' => 'field support',
            'workshop' => 'workshop',
            default => abort(404),
        };
        $area = $user->area()->firstOrFail();
        $namaAreaAktual = strtolower(trim($area->nama));
        abort_unless($namaAreaAktual === $namaArea || str_starts_with($namaAreaAktual, $namaArea.' '), 403, 'Form audit tidak tersedia untuk area '.$area->nama.'.');

        return $area;
    }

    /** @return array{parameter_maksimum: int|float, skala: array<int, string>, kelompok: array<int, array<string, mixed>>} */
    private function auditConfiguration(string $jenis): array
    {
        return config(match ($jenis) {
            'mixer' => 'audit',
            'dipping' => 'audit-dipping',
            'office' => 'audit-office',
            'field-support' => 'audit-field-support',
            'workshop' => 'audit-workshop',
            default => abort(404),
        });
    }

    private function routeName(string $jenis, string $aksi): string
    {
        $prefix = match ($jenis) {
            'mixer' => 'audit',
            'dipping' => 'audit.dipping',
            'office' => 'audit.office',
            'field-support' => 'audit.field-support',
            'workshop' => 'audit.workshop',
            default => abort(404),
        };

        return $prefix.'.'.$aksi;
    }
}
