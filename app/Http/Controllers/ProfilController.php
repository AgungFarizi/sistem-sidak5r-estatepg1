<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ProfilController extends Controller
{
    public function edit(Request $r)
    {
        return view('profil', ['user' => $r->user()]);
    }

    public function update(Request $r)
    {
        $d = $r->validate([
            'name'     => 'required|string|max:100',
            'no_wa'    => 'nullable|string|max:20',
            'wa_token' => 'nullable|string|max:255',
            'password' => 'nullable|string|min:6|confirmed',
        ]);
        $u = $r->user();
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

        return back()->with('ok', 'Profil diperbarui.');
    }
}
