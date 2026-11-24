<?php

namespace App\Http\Controllers;

use App\Services\Skor5R;
use Carbon\Carbon;
use Illuminate\Http\Request;

class SkorController extends Controller
{
    public function index(Request $r)
    {
        $bulan = preg_match('/^\d{4}-\d{2}$/', (string) $r->bulan) ? $r->bulan : now()->format('Y-m');
        $dari = Carbon::createFromFormat('Y-m-d', $bulan . '-01')->startOfMonth();
        $u = $r->user();

        return view('skor', [
            'bulan' => $bulan,
            'skor'  => Skor5R::hitung($dari, $dari->copy()->endOfMonth(), $u->role === 'kabag' ? $u->id : null, $u->role === 'mandor' ? ($u->area_id ?: 0) : null),
            'bobot' => Skor5R::bobot(),
        ]);
    }
}
