<?php

namespace App\Http\Controllers;

use App\Services\NilaiAkumulasi;
use Illuminate\Http\Request;

/**
 * Akumulasi penilaian 5R dari seluruh mandor. Hanya Admin (semua area) dan Kabag (areanya sendiri)
 * yang dapat melihat; halaman ini hanya membaca data, tidak mengubah apa pun.
 */
class AkumulasiController extends Controller
{
    public function index(Request $r)
    {
        $periode = NilaiAkumulasi::periodeValid($r->query('periode'));
        $areaId = $r->integer('area_id') ?: null;

        return view('akumulasi.index', [
            'data' => NilaiAkumulasi::hitung($r->user(), $periode, $areaId),
            'periodeList' => NilaiAkumulasi::PERIODE,
        ]);
    }
}
