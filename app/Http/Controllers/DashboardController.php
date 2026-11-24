<?php

namespace App\Http\Controllers;

use App\Models\Temuan;
use App\Services\Skor5R;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $r)
    {
        $u = $r->user();
        $hitung = Temuan::visibleTo($u)->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
        $overdue = Temuan::visibleTo($u)->where('status', '!=', 'closed')->where('deadline_terbaru', '<', now())->count();

        $recent = Temuan::with(['area', 'kategori', 'fotoSebelum'])->visibleTo($u)->latest('tanggal_temuan')->limit(6)->get();

        $perluVerifikasi = $u->role === 'mandor'
            ? Temuan::with('area')->where('mandor_id', $u->id)->where('status', 'menunggu_verifikasi')->get()
            : collect();

        $skor = in_array($u->role, ['admin', 'manajemen', 'kabag'], true)
            ? Skor5R::hitung(now()->startOfMonth(), now()->endOfMonth(), $u->role === 'kabag' ? $u->id : null)
            : [];

        return view('dashboard', compact('hitung', 'overdue', 'recent', 'perluVerifikasi', 'skor'));
    }
}
