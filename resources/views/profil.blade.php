@extends('layouts.app')
@section('title', 'Profil')
@section('content')
<div class="mx-auto w-full max-w-2xl">
<x-page-heading title="Profile" :subtitle="$user->username.' · '.$user->role_label" />

<form method="POST" action="{{ route('profil.update') }}" enctype="multipart/form-data" class="card mt-6 w-full space-y-5 border-t-4 border-t-brand p-5 sm:p-6">
    @csrf
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
        <label for="profile_photo" title="Klik untuk mengganti foto profil" class="group relative flex h-24 w-24 shrink-0 cursor-pointer items-center justify-center overflow-hidden rounded-full border border-line bg-brand-50 text-brand transition hover:ring-2 hover:ring-brand/40">
            @if($user->profile_photo_path)
                <img data-profile-photo-preview src="{{ $user->profilePhotoUrl() }}" alt="" class="h-full w-full object-cover">
            @else
                <img data-profile-photo-preview alt="" class="hidden h-full w-full object-cover">
                <span data-profile-photo-placeholder class="flex h-full w-full items-center justify-center"><x-icon name="user" class="h-10 w-10"/></span>
            @endif
            <span class="absolute bottom-0 right-0 flex h-7 w-7 items-center justify-center rounded-full border-2 border-white bg-brand text-white"><x-icon name="camera" class="h-4 w-4"/></span>
            <span class="sr-only">Klik untuk mengganti foto profil</span>
        </label>
        <div class="min-w-0 flex-1">
            <label class="label" for="profile_photo">Foto profil</label>
            <input id="profile_photo" data-profile-photo-input type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp" class="input">
            <p class="mt-1 text-xs text-muted">Klik foto atau pilih berkas untuk melihat pratinjau sebelum disimpan. Format JPG, PNG, atau WebP; maksimal 2 MB.</p>
            @error('profile_photo')<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
            @if($user->profile_photo_path)
                <label class="mt-2 flex items-center gap-2 text-xs text-muted"><input type="checkbox" name="hapus_foto_profil" value="1" class="rounded border-line text-brand"> Hapus foto profil (kembali ke ikon default)</label>
            @endif
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div><label class="label" for="name">Nama</label><input id="name" name="name" value="{{ old('name', $user->name) }}" class="input" required></div>
        <div><label class="label" for="no_wa">Nomor WhatsApp</label><input id="no_wa" name="no_wa" value="{{ old('no_wa', $user->no_wa) }}" class="input" placeholder="0812xxxxxxx"></div>
    </div>

    @if($user->isRole('mandor'))
    <div class="rounded-xl bg-pill p-4">
        <div class="text-sm font-semibold">Gateway WhatsApp (nomor pribadi)</div>
        <p class="mt-1 text-xs text-muted">Pesan ke PIC dikirim dari nomor WhatsApp Anda lewat gateway (mis. Fonnte). Hubungkan nomor Anda di dashboard gateway lalu tempel tokennya di sini. Token disimpan terenkripsi.</p>
        <p class="mt-2 text-xs {{ $user->wa_token ? 'text-brand' : 'text-red-700' }}">Status: {{ $user->wa_token ? 'token sudah tersimpan' : 'token belum diisi' }}</p>
        <div class="mt-2 flex h-11 w-full items-center rounded-lg border border-line bg-white focus-within:border-brand focus-within:ring-2 focus-within:ring-brand/20">
            <input id="wa_token" name="wa_token" type="password" class="h-full min-w-0 flex-1 rounded-lg border-0 bg-transparent px-3 py-2.5 pr-1 text-sm text-ink placeholder:text-muted/70 focus:outline-none focus:ring-0" placeholder="Tempel token baru (kosongkan bila tidak diubah)" autocomplete="off">
            <button type="button" data-password-toggle="wa_token" aria-label="Tampilkan token WhatsApp" class="mr-1 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-muted transition hover:bg-pill hover:text-ink">
                <x-icon name="eye" class="h-4 w-4" data-password-visible/>
                <x-icon name="eye-off" class="hidden h-4 w-4" data-password-hidden/>
            </button>
        </div>
        @if($user->wa_token)<label class="mt-2 flex items-center gap-2 text-xs text-muted"><input type="checkbox" name="hapus_token" value="1" class="rounded border-line text-brand"> Hapus token tersimpan</label>@endif
    </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label class="label" for="password">Password baru</label>
            <div class="flex h-11 w-full items-center rounded-lg border border-line bg-white focus-within:border-brand focus-within:ring-2 focus-within:ring-brand/20">
                <input id="password" type="password" name="password" class="h-full min-w-0 flex-1 rounded-lg border-0 bg-transparent px-3 py-2.5 pr-1 text-sm text-ink placeholder:text-muted/70 focus:outline-none focus:ring-0" autocomplete="new-password" placeholder="Kosongkan bila tidak diubah">
                <button type="button" data-password-toggle="password" aria-label="Tampilkan password" class="mr-1 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-muted transition hover:bg-pill hover:text-ink">
                    <x-icon name="eye" class="h-4 w-4" data-password-visible/>
                    <x-icon name="eye-off" class="hidden h-4 w-4" data-password-hidden/>
                </button>
            </div>
        </div>
        <div>
            <label class="label" for="password_confirmation">Ulangi password baru</label>
            <div class="flex h-11 w-full items-center rounded-lg border border-line bg-white focus-within:border-brand focus-within:ring-2 focus-within:ring-brand/20">
                <input id="password_confirmation" type="password" name="password_confirmation" class="h-full min-w-0 flex-1 rounded-lg border-0 bg-transparent px-3 py-2.5 pr-1 text-sm text-ink placeholder:text-muted/70 focus:outline-none focus:ring-0" autocomplete="new-password">
                <button type="button" data-password-toggle="password_confirmation" aria-label="Tampilkan password" class="mr-1 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-muted transition hover:bg-pill hover:text-ink">
                    <x-icon name="eye" class="h-4 w-4" data-password-visible/>
                    <x-icon name="eye-off" class="hidden h-4 w-4" data-password-hidden/>
                </button>
            </div>
        </div>
    </div>
    <button class="btn-primary bg-blue-600 hover:bg-blue-700">Simpan profil</button>
</form>
</div>
@push('scripts')
<script>
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        const input = document.getElementById(button.dataset.passwordToggle);
        const iconVisible = button.querySelector('[data-password-visible]');
        const iconHidden = button.querySelector('[data-password-hidden]');

        button.addEventListener('click', () => {
            const tampilkan = input.type === 'password';
            input.type = tampilkan ? 'text' : 'password';
            iconVisible.classList.toggle('hidden', tampilkan);
            iconHidden.classList.toggle('hidden', ! tampilkan);
            button.setAttribute('aria-label', tampilkan ? 'Sembunyikan password' : 'Tampilkan password');
        });
    });
</script>
@endpush
@endsection
