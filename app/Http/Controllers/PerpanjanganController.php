<?php

namespace App\Http\Controllers;

use App\Models\Perpanjangan;
use App\Services\Notifier;
use App\Services\WorkTime;
use Illuminate\Http\Request;

/** K3 / Admin memutuskan pengajuan perpanjangan deadline dari Kabag */
class PerpanjanganController extends Controller
{
    public function index()
    {
        return view('admin.perpanjangan', [
            'menunggu' => Perpanjangan::with(['temuan.area', 'pengaju'])->where('status', 'menunggu')->latest()->get(),
            'riwayat'  => Perpanjangan::with(['temuan.area', 'pengaju', 'pemutus'])->where('status', '!=', 'menunggu')->latest('diputuskan_at')->limit(20)->get(),
        ]);
    }

    public function putuskan(Request $r, Perpanjangan $perpanjangan)
    {
        abort_unless($perpanjangan->status === 'menunggu', 422, 'Pengajuan sudah diputuskan.');
        $d = $r->validate(['keputusan' => 'required|in:setuju,tolak', 'catatan' => 'nullable|string|max:500']);
        $u = $r->user();
        $t = $perpanjangan->temuan;

        $perpanjangan->update([
            'status'            => $d['keputusan'] === 'setuju' ? 'disetujui' : 'ditolak',
            'diputuskan_oleh'   => $u->id,
            'catatan_keputusan' => $d['catatan'] ?? null,
            'diputuskan_at'     => now(),
        ]);

        if ($d['keputusan'] === 'setuju') {
            $awal = $t->deadline_terbaru->gt(now()) ? $t->deadline_terbaru : now();
            $t->update([
                'deadline_terbaru' => WorkTime::addMinutes($awal, $perpanjangan->tambahan_jam * 60),
                'mulai_hitung_at'  => now(),
                'reminder1_at'     => null,
                'reminder2_at'     => null,
                'eskalasi_at'      => null,
                'status'           => $t->status === 'eskalasi_kabag' ? 'dikirim_ke_pic' : $t->status,
            ]);
            $t->log('perpanjangan disetujui', "+{$perpanjangan->tambahan_jam} jam kerja oleh {$u->name}", $u->id);
            Notifier::deadlineDiperpanjang($t->fresh());
        } else {
            $t->log('perpanjangan ditolak', $d['catatan'] ?? null, $u->id);
        }

        return back()->with('ok', 'Keputusan tersimpan.');
    }
}
