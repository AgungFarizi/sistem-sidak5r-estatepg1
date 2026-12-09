<?php

namespace App\Http\Controllers;

use App\Services\ProgresAudit;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Menampilkan progres nilai persentase hasil audit 5R per area dan per minggu
 * dalam grafik bagan lilin (candlestick) beserta filter periode, area, dan lokasi.
 */
class ProgresController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'area_id' => ['nullable', 'integer'],
            'lokasi_id' => ['nullable', 'integer'],
            'tahun' => ['nullable', 'integer', 'between:2020,2100'],
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'minggu' => ['nullable', 'integer', 'in:1,2'],
        ]);

        return view('progres.index', [
            'data' => ProgresAudit::hitung($request->user(), $validated),
        ]);
    }
}
