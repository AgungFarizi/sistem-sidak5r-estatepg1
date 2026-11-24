<?php

namespace App\Http\Controllers;

use App\Models\Pic;
use App\Models\Temuan;
use App\Services\Notifier;
use Illuminate\Http\Request;

/** Tindakan Kabag setelah temuan dieskalasi */
class KabagController extends Controller
{
    protected function izin(Request $r, Temuan $t): void
    {
        $t->loadMissing('area');
        abort_unless($t->area->kabag_id === $r->user()->id, 403, 'Anda bukan Kabag area ini.');
        abort_unless($t->status === 'eskalasi_kabag', 422, 'Tindakan Kabag hanya tersedia untuk temuan berstatus Eskalasi ke Kabag.');
    }

    public function perintah(Request $r, Temuan $temuan)
    {
        $this->izin($r, $temuan);
        Notifier::perintahKabag($temuan, $r->user());
        $temuan->log('perintah kabag', 'Kabag memerintahkan PIC menyelesaikan segera', $r->user()->id);

        return back()->with('ok', 'Perintah dikirim ke PIC lewat WhatsApp.');
    }

    public function gantiPic(Request $r, Temuan $temuan)
    {
        $this->izin($r, $temuan);
        $d = $r->validate(['pic_ids' => 'required|array|min:1', 'pic_ids.*' => 'exists:pics,id'], ['pic_ids.required' => 'Pilih minimal satu PIC.']);
        $temuan->pics()->sync($d['pic_ids']);
        $temuan->load('pics');
        Notifier::temuanBaru($temuan, '[Sidak 5R - atas arahan Kabag ' . $r->user()->name . ']');
        $temuan->log('ganti PIC', 'PIC diganti menjadi: ' . $temuan->pics->pluck('nama')->join(', '), $r->user()->id);

        return back()->with('ok', 'PIC diganti dan notifikasi dikirim ke PIC baru.');
    }

    public function upload(Request $r, Temuan $temuan)
    {
        $this->izin($r, $temuan);
        $d = $r->validate(['fotos' => 'required|array|min:1|max:5', 'fotos.*' => 'image|max:10240', 'catatan' => 'nullable|string|max:1000']);
        foreach ($r->file('fotos') as $f) {
            $temuan->foto()->create(['jenis' => 'sesudah', 'path' => $f->store("temuan/{$temuan->id}", 'public'), 'uploader' => $r->user()->name]);
        }
        $temuan->tindakLanjut()->create(['user_id' => $r->user()->id, 'catatan' => $d['catatan'] ?? 'Diunggah oleh Kabag']);
        $temuan->update(['status' => 'menunggu_verifikasi']);
        $temuan->log('foto perbaikan', 'Foto perbaikan diunggah oleh Kabag ' . $r->user()->name, $r->user()->id);
        Notifier::fotoMasuk($temuan, 'Kabag ' . $r->user()->name);

        return back()->with('ok', 'Foto perbaikan diunggah dan menunggu verifikasi mandor.');
    }

    public function ajukanPerpanjangan(Request $r, Temuan $temuan)
    {
        $this->izin($r, $temuan);
        abort_if($temuan->perpanjangan()->where('status', 'menunggu')->exists(), 422, 'Masih ada pengajuan yang menunggu keputusan K3.');
        $d = $r->validate(['alasan' => 'required|string|max:1000', 'tambahan_jam' => 'required|integer|min:1|max:72']);
        $temuan->perpanjangan()->create([...$d, 'diajukan_oleh' => $r->user()->id]);
        $temuan->log('pengajuan perpanjangan', "{$d['tambahan_jam']} jam kerja. Alasan: {$d['alasan']}", $r->user()->id);

        return back()->with('ok', 'Pengajuan perpanjangan dikirim ke K3 untuk disetujui.');
    }
}
