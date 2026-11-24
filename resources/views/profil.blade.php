@extends('layouts.app')
@section('title', 'Profil')
@section('content')
<h1 class="text-2xl font-bold">Profil &amp; WhatsApp</h1>
<p class="mt-1 text-sm text-muted">{{ $user->username }} · {{ $user->role_label }}</p>

<form method="POST" action="{{ route('profil.update') }}" class="card mt-6 max-w-2xl space-y-5 border-t-4 border-t-brand p-5 sm:p-6">
    @csrf
    <div class="grid gap-4 sm:grid-cols-2">
        <div><label class="label" for="name">Nama</label><input id="name" name="name" value="{{ old('name', $user->name) }}" class="input" required></div>
        <div><label class="label" for="no_wa">Nomor WhatsApp</label><input id="no_wa" name="no_wa" value="{{ old('no_wa', $user->no_wa) }}" class="input" placeholder="0812xxxxxxx"></div>
    </div>

    @if($user->isRole('mandor', 'admin'))
    <div class="rounded-xl bg-pill p-4">
        <div class="text-sm font-semibold">Gateway WhatsApp (nomor pribadi)</div>
        <p class="mt-1 text-xs text-muted">Pesan ke PIC dikirim dari nomor WhatsApp Anda lewat gateway (mis. Fonnte). Hubungkan nomor Anda di dashboard gateway lalu tempel tokennya di sini. Token disimpan terenkripsi.</p>
        <p class="mt-2 text-xs {{ $user->wa_token ? 'text-brand' : 'text-red-700' }}">Status: {{ $user->wa_token ? 'token sudah tersimpan' : 'token belum diisi' }}</p>
        <input name="wa_token" type="password" class="input mt-2" placeholder="Tempel token baru (kosongkan bila tidak diubah)" autocomplete="off">
        @if($user->wa_token)<label class="mt-2 flex items-center gap-2 text-xs text-muted"><input type="checkbox" name="hapus_token" value="1" class="rounded border-line text-brand"> Hapus token tersimpan</label>@endif
    </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2">
        <div><label class="label" for="password">Password baru</label><input id="password" type="password" name="password" class="input" autocomplete="new-password" placeholder="Kosongkan bila tidak diubah"></div>
        <div><label class="label" for="password_confirmation">Ulangi password baru</label><input id="password_confirmation" type="password" name="password_confirmation" class="input" autocomplete="new-password"></div>
    </div>
    <button class="btn-primary">Simpan profil</button>
</form>
@endsection
