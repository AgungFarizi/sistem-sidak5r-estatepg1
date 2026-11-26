<?php

namespace App\Http\Controllers;

use App\Models\Lokasi;
use App\Models\Penilaian;
use App\Services\NilaiStat;
use Illuminate\Http\Request;

/**
 * Penilaian 5R manual (nilai 1-5) per lokasi. Hanya mandor yang menilai, dan hanya
 * untuk lokasi di areanya sendiri. Admin, Kabag, dan Manajemen hanya melihat.
 */
class PenilaianController extends Controller
{
    public function index(Request $r)
    {
        $u = $r->user();
        $areaId = in_array($u->role, ['admin', 'manajemen', 'kabag'], true) && $r->filled('area_id') ? (int) $r->area_id : null;
        $area = NilaiStat::untuk($u, $areaId);

        $riwayat = Penilaian::with(['area', 'lokasi', 'mandor'])->visibleTo($u)
            ->when($areaId, fn ($q) => $q->where('area_id', $areaId))
            ->when($r->filled('lokasi_id'), fn ($q) => $q->where('lokasi_id', $r->lokasi_id))
            ->orderByDesc('dinilai_at')->orderByDesc('id')->paginate(10)->withQueryString();

        $semuaLokasi = $area->flatMap(fn ($a) => $a['lokasi']);

        return view('penilaian.index', [
            'areas'     => $area,
            'riwayat'   => $riwayat,
            'ringkas'   => [
                'naik'  => $semuaLokasi->where('arah', 'naik')->count(),
                'turun' => $semuaLokasi->where('arah', 'turun')->count(),
                'tetap' => $semuaLokasi->where('arah', 'tetap')->count(),
                'belum' => $semuaLokasi->where('arah', 'kosong')->count(),
            ],
            'pilihArea' => in_array($u->role, ['admin', 'manajemen', 'kabag'], true) ? NilaiStat::untuk($u)->pluck('area') : collect(),
            'pilihLokasi' => $semuaLokasi->pluck('lokasi'),
        ]);
    }

    public function create(Request $r)
    {
        $u = $r->user();
        abort_unless($u->area_id, 403, 'Akun mandor Anda belum memiliki area. Hubungi Admin.');
        $area = NilaiStat::area($u->area->load('lokasi'));

        return view('penilaian.create', ['area' => $area]);
    }

    public function store(Request $r)
    {
        $u = $r->user();
        abort_unless($u->area_id, 403, 'Akun mandor Anda belum memiliki area. Hubungi Admin.');

        // Lokasi yang dibiarkan kosong dilewati; minimal satu lokasi harus dinilai
        $nilai = array_filter((array) $r->input('nilai', []), fn ($v) => $v !== null && $v !== '');
        $r->merge(['nilai' => $nilai]);
        $r->validate([
            'nilai'     => ['required', 'array', 'min:1'],
            'nilai.*'   => ['integer', 'between:1,5'],
            'catatan.*' => ['nullable', 'string', 'max:500'],
        ], [
            'nilai.required' => 'Beri nilai minimal untuk satu lokasi.',
            'nilai.min'      => 'Beri nilai minimal untuk satu lokasi.',
            'nilai.*.integer' => 'Nilai harus berupa angka 1 sampai 5.',
            'nilai.*.between' => 'Nilai harus antara 1 sampai 5.',
        ]);

        $boleh = Lokasi::where('area_id', $u->area_id)->pluck('id')->all();
        foreach (array_keys($nilai) as $id) {
            abort_unless(in_array((int) $id, $boleh, true), 403, 'Anda hanya dapat menilai lokasi di area Anda sendiri.');
        }

        $catatan = (array) $r->input('catatan', []);
        $waktu = now();
        foreach ($nilai as $id => $v) {
            Penilaian::create([
                'area_id'    => $u->area_id,
                'lokasi_id'  => (int) $id,
                'mandor_id'  => $u->id,
                'nilai'      => (int) $v,
                'catatan'    => trim((string) ($catatan[$id] ?? '')) ?: null,
                'dinilai_at' => $waktu,
            ]);
        }

        return redirect()->route('penilaian.index')->with('ok', 'Penilaian tersimpan untuk ' . count($nilai) . ' lokasi.');
    }
}
