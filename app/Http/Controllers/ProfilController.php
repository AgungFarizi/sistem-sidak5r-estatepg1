<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfilController extends Controller
{
    public function edit(Request $r): View
    {
        return view('profil', ['user' => $r->user()]);
    }

    public function update(Request $r): RedirectResponse
    {
        $d = $r->validate([
            'name' => 'required|string|max:100',
            'no_wa' => 'nullable|string|max:20',
            'wa_token' => 'nullable|string|max:255',
            'password' => 'nullable|string|min:6|confirmed',
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
        $u = $r->user();
        $fotoProfilLama = $u->profile_photo_path;
        $fotoProfilBaru = null;
        $hapusFotoProfil = false;

        if ($r->hasFile('profile_photo')) {
            $fotoProfilBaru = $r->file('profile_photo')->store('profile-photos/'.$u->id, 'public');
            if (! $fotoProfilBaru) {
                return back()
                    ->withErrors(['profile_photo' => 'Foto profil gagal disimpan.'])
                    ->withInput($r->only(['name', 'no_wa']));
            }

            $u->profile_photo_path = $fotoProfilBaru;
        } elseif ($r->boolean('hapus_foto_profil') && $fotoProfilLama) {
            // Kembali ke ikon default; berkas lama dihapus setelah data tersimpan
            $u->profile_photo_path = null;
            $hapusFotoProfil = true;
        }

        $u->name = $d['name'];
        $u->no_wa = $d['no_wa'] ?? null;
        if (! empty($d['wa_token'])) {
            $u->wa_token = $d['wa_token'];
        }
        if ($r->boolean('hapus_token')) {
            $u->wa_token = null;
        }
        if (! empty($d['password'])) {
            $u->password = $d['password'];
        }
        $u->save();

        if (($fotoProfilBaru || $hapusFotoProfil) && $fotoProfilLama) {
            Storage::disk('public')->delete($fotoProfilLama);
        }

        return back()->with('ok', 'Profil diperbarui.');
    }
}
