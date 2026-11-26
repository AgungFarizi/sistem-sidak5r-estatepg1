<?php

namespace App\Http\Controllers;

use App\Models\Temuan;
use App\Services\NilaiStat;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $r)
    {
        $u = $r->user();
        $hitung = Temuan::visibleTo($u)->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
        $overdue = Temuan::visibleTo($u)->where('status', '!=', 'closed')->where('deadline_terbaru', '<', now())->count();

        $recent = Temuan::with(['area', 'lokasi', 'kategori', 'fotoSebelum'])->visibleTo($u)->latest('tanggal_temuan')->limit(6)->get();

        $perluVerifikasi = $u->role === 'mandor'
            ? Temuan::with(['area', 'lokasi'])->where('mandor_id', $u->id)->where('status', 'menunggu_verifikasi')->get()
            : collect();

        // Nilai 5R manual (1-5) per lokasi: mandor melihat areanya, kabag areanya, admin & manajemen semuanya
        $nilai = NilaiStat::untuk($u);

        return view('dashboard', compact('hitung', 'overdue', 'recent', 'perluVerifikasi', 'nilai'));
    }
}
