<?php

namespace App\Http\Controllers;

use App\Models\Temuan;
use App\Services\EskalasiTemuan;
use App\Services\Notifier;
use Illuminate\Http\Request;

/** Halaman PIC (tanpa login) lewat link unik di WhatsApp */
class PublicTindakLanjutController extends Controller
{
    protected function cari(string $token): Temuan
    {
        return Temuan::with(['area', 'lokasi', 'kategori', 'mandor', 'pics', 'fotoSebelum', 'tindakLanjut'])->where('token', $token)->firstOrFail();
    }

    public function show(string $token)
    {
        return view('public.tindak-lanjut', ['temuan' => $this->cari($token)]);
    }

    public function store(Request $r, string $token)
    {
        $t = $this->cari($token);
        abort_unless($t->menungguPic(), 422, 'Temuan ini sudah tidak menerima foto perbaikan.');

        $d = $r->validate([
            'pic_id' => 'required|in:'.$t->pics->pluck('id')->join(','),
            'catatan' => 'nullable|string|max:1000',
            'fotos' => 'required|array|min:1|max:3',
            'fotos.*' => 'image|max:10240',
        ], [
            'pic_id.required' => 'Pilih nama Anda.',
            'pic_id.in' => 'Nama PIC tidak valid.',
            'fotos.required' => 'Foto perbaikan wajib diisi.',
            'fotos.max' => 'Foto perbaikan maksimal 3 gambar.',
        ]);

        $pic = $t->pics->firstWhere('id', (int) $d['pic_id']);
        foreach ($r->file('fotos') as $f) {
            $t->foto()->create(['jenis' => 'sesudah', 'path' => $f->store("temuan/{$t->id}", 'public'), 'uploader' => $pic->nama]);
        }
        $t->tindakLanjut()->create(['pic_id' => $pic->id, 'catatan' => $d['catatan'] ?? null]);
        $t->update(['status' => 'menunggu_verifikasi']);
        $t->log('foto perbaikan', "Foto perbaikan diunggah oleh PIC {$pic->nama}");
        Notifier::fotoMasuk($t, $pic->nama);
        app(EskalasiTemuan::class)->proses($t, true);

        return back()->with('ok', 'Terima kasih. Foto perbaikan sudah terkirim dan menunggu verifikasi auditor.');
    }
}
