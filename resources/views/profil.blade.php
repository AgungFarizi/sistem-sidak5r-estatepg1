@extends('layouts.app')
@section('title', 'Profil')
@section('content')

<style>
    /* Palet logo GGF: hijau #197B40 · oranye #FBA919 · hijau muda #A6CE39 · kuning #D7DF21 · biru #25AAE1 · putih */
    .pf-card { position: relative; border-radius: 1.5rem; background: #fff; border: 1px solid #E1EBE4; overflow: hidden;
        box-shadow: 0 1px 2px rgba(15,60,35,.04), 0 16px 40px -26px rgba(15,60,35,.4); animation: pf-rise .5s cubic-bezier(.22, 1, .36, 1) backwards; }
    @keyframes pf-rise { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: none; } }

    .pf-card::before { content: ""; position: absolute; inset: 0 0 auto 0; height: 3px; background: linear-gradient(90deg, #197B40 0%, #A6CE39 55%, #FBA919 100%); }
    .pf-head { background: linear-gradient(180deg, #F4FAF6 0%, #FFFFFF 100%); padding: 1.75rem 1.25rem 1.25rem; }
    @media (min-width: 640px) { .pf-head { padding: 2rem 1.5rem 1.5rem; } }

    .pf-avatar { position: relative; display: flex; align-items: center; justify-content: center; flex: 0 0 auto; width: 6.5rem; height: 6.5rem;
        border-radius: 50%; border: 3px solid #fff; background: #E6F3EA; color: #197B40; overflow: hidden; cursor: pointer;
        box-shadow: 0 0 0 1px #CFE3D6, 0 10px 24px -12px rgba(15,60,35,.5); transition: transform .25s ease, box-shadow .25s ease; }
    .pf-avatar:hover { transform: scale(1.04); box-shadow: 0 14px 28px -10px rgba(15,60,35,.6); }
    .pf-avatar:focus-within { outline: 3px solid #25AAE1; outline-offset: 2px; }
    .pf-avatar.is-removing img { opacity: .25; filter: grayscale(1); }
    .pf-cam { position: absolute; right: .1rem; bottom: .1rem; display: grid; place-items: center; width: 1.9rem; height: 1.9rem;
        border-radius: 50%; border: 3px solid #fff; background: #FBA919; color: #3B2600; }

    .pf-role { display: inline-flex; align-items: center; gap: .4rem; border-radius: 999px; background: #E6F3EA; color: #197B40;
        padding: .2rem .7rem; font-size: .75rem; font-weight: 700; }
    .pf-role::before { content: ""; width: .45rem; height: .45rem; border-radius: 50%; background: #197B40; }

    .pf-section { border-top: 1px solid #EDF3EF; padding: 1.25rem; }
    @media (min-width: 640px) { .pf-section { padding: 1.5rem; } }
    .pf-title { display: flex; align-items: center; gap: .7rem; }
    .pf-ico { display: grid; place-items: center; flex: 0 0 auto; width: 2.25rem; height: 2.25rem; border-radius: .75rem; }
    .pf-ico svg { width: 1.1rem; height: 1.1rem; }
    .pf-ico-green { background: #E6F3EA; color: #197B40; }
    .pf-ico-blue { background: #E1F4FC; color: #0B7DAF; }
    .pf-ico-orange { background: #FEF1D9; color: #B36B00; }

    .pf-form input.input, .pf-form input[type=file].input { border-radius: .75rem; transition: border-color .2s ease, box-shadow .2s ease; }
    .pf-form input.input:focus { border-color: #197B40; box-shadow: 0 0 0 3px rgba(37,170,225,.22); outline: none; }
    .pf-form input[type=file]::file-selector-button { margin-right: .75rem; border: 0; border-radius: .55rem; background: #E6F3EA; color: #197B40;
        padding: .35rem .8rem; font-weight: 700; font-size: .8rem; cursor: pointer; transition: background-color .2s ease; }
    .pf-form input[type=file]::file-selector-button:hover { background: #197B40; color: #fff; }

    .pf-pass { display: flex; align-items: center; height: 2.75rem; width: 100%; border: 1px solid #DCE8E0; border-radius: .75rem; background: #fff;
        transition: border-color .2s ease, box-shadow .2s ease; }
    .pf-pass:focus-within { border-color: #197B40; box-shadow: 0 0 0 3px rgba(37,170,225,.22); }
    .pf-pass input { height: 100%; min-width: 0; flex: 1; border: 0 !important; background: transparent; padding: .6rem .5rem .6rem .8rem; font-size: .875rem; box-shadow: none !important; }
    .pf-pass input:focus { outline: none; }
    .pf-eye { display: grid; place-items: center; flex: 0 0 auto; width: 2rem; height: 2rem; margin-right: .3rem; border-radius: .6rem; color: #6C8176; transition: background-color .15s ease, color .15s ease; }
    .pf-eye:hover { background: #E6F3EA; color: #197B40; }
    .pf-eye:focus-visible { outline: 2px solid #25AAE1; }

    .pf-meter { display: grid; grid-template-columns: repeat(4, 1fr); gap: .3rem; margin-top: .5rem; }
    .pf-meter i { height: .3rem; border-radius: 999px; background: #E3EBE6; transition: background-color .25s ease; }
    .pf-hint { margin-top: .35rem; font-size: .75rem; color: #5F6F66; }

    .pf-chip { display: inline-flex; align-items: center; gap: .4rem; border-radius: 999px; padding: .2rem .65rem; font-size: .75rem; font-weight: 700; }
    .pf-chip::before { content: ""; width: .45rem; height: .45rem; border-radius: 50%; background: currentColor; }
    .pf-chip-ok { background: #E6F3EA; color: #197B40; }
    .pf-chip-warn { background: #FEF1D9; color: #B36B00; }

    .pf-check { display: flex; align-items: center; gap: .6rem; margin-top: .6rem; border-radius: .75rem; border: 1px solid #E5EDE8; background: #FAFCFB; padding: .55rem .75rem;
        font-size: .8rem; color: #4D6358; cursor: pointer; transition: border-color .2s ease, background-color .2s ease; }
    .pf-check:hover { border-color: #FBA919; background: #FFFBF1; }
    .pf-check input { accent-color: #E8890C; width: 1rem; height: 1rem; flex: 0 0 auto; }

    .pf-btn { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; min-height: 2.9rem; padding: .6rem 1.5rem; border-radius: .85rem; border: 0; cursor: pointer;
        background: #2563EB; color: #fff; font-size: .9rem; font-weight: 700; box-shadow: 0 8px 18px -8px rgba(37,99,235,.55);
        transition: transform .15s ease, background-color .2s ease; }
    .pf-btn:hover { background: #1D4ED8; transform: translateY(-1px); }
    .pf-btn:focus-visible { outline: 2px solid #25AAE1; outline-offset: 2px; }

    @media (prefers-reduced-motion: reduce) { .pf-card { animation: none; } .pf-avatar, .pf-btn { transition: none; } }
</style>

<div class="mx-auto w-full max-w-3xl">
<x-page-heading title="Profile" :subtitle="$user->username.' · '.$user->role_label" />

<form method="POST" action="{{ route('profil.update') }}" enctype="multipart/form-data" class="pf-card pf-form mt-6 w-full">
    @csrf

    {{-- ===== Kepala profil: avatar + identitas ===== --}}
    <div class="pf-head">
        <div class="flex flex-col items-start gap-4 sm:flex-row sm:items-center">
            <label for="profile_photo" title="Klik untuk mengganti foto profil" class="pf-avatar" data-avatar>
                @if($user->profile_photo_path)
                    <img data-profile-photo-preview src="{{ $user->profilePhotoUrl() }}" alt="" class="h-full w-full object-cover transition">
                @else
                    <img data-profile-photo-preview alt="" class="hidden h-full w-full object-cover transition">
                    <span data-profile-photo-placeholder class="flex h-full w-full items-center justify-center"><x-icon name="user" class="h-10 w-10"/></span>
                @endif
                <span class="pf-cam"><x-icon name="camera" class="h-4 w-4"/></span>
                <span class="sr-only">Klik untuk mengganti foto profil</span>
            </label>
            <div class="min-w-0 flex-1">
                <h2 class="truncate text-xl font-bold leading-tight text-ink sm:text-2xl">{{ $user->name }}</h2>
                <div class="mt-1 flex flex-wrap items-center gap-2">
                    <span class="text-sm text-muted">{{ '@'.$user->username }}</span>
                    <span class="pf-role">{{ $user->role_label }}</span>
                </div>
            </div>
        </div>

        <div class="mt-5">
            <label class="label" for="profile_photo">Foto profil</label>
            <input id="profile_photo" data-profile-photo-input type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp" class="input">
            <p class="mt-1 text-xs text-muted">Klik foto atau pilih berkas untuk melihat pratinjau sebelum disimpan. Format JPG, PNG, atau WebP; maksimal 2 MB.</p>
            @error('profile_photo')<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
            @if($user->profile_photo_path)
                <label class="pf-check"><input type="checkbox" name="hapus_foto_profil" value="1" data-remove-photo> Hapus foto profil (kembali ke ikon default)</label>
            @endif
        </div>
    </div>

    {{-- ===== Informasi dasar ===== --}}
    <div class="pf-section">
        <div class="pf-title">
            <span class="pf-ico pf-ico-green" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></span>
            <h3 class="font-semibold">Informasi dasar</h3>
        </div>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label" for="name">Nama</label>
                <input id="name" name="name" value="{{ old('name', $user->name) }}" class="input" required>
                @error('name')<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label" for="no_wa">Nomor WhatsApp</label>
                <input id="no_wa" name="no_wa" value="{{ old('no_wa', $user->no_wa) }}" class="input" placeholder="0812xxxxxxx" inputmode="tel">
                @error('no_wa')<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
            </div>
        </div>
    </div>

    @if($user->isRole('mandor'))
    {{-- ===== Gateway WhatsApp ===== --}}
    <div class="pf-section">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div class="pf-title">
                <span class="pf-ico pf-ico-blue" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a8 8 0 0 1-11.6 7.1L3 21l1.9-6.2A8 8 0 1 1 21 12z"/></svg></span>
                <h3 class="font-semibold">Gateway WhatsApp (nomor pribadi)</h3>
            </div>
            <span class="pf-chip {{ $user->wa_token ? 'pf-chip-ok' : 'pf-chip-warn' }}">Status: {{ $user->wa_token ? 'token sudah tersimpan' : 'token belum diisi' }}</span>
        </div>
        <p class="mt-3 text-xs leading-relaxed text-muted">Pesan ke PIC dikirim dari nomor WhatsApp Anda lewat gateway (mis. Fonnte). Hubungkan nomor Anda di dashboard gateway lalu tempel tokennya di sini. Token disimpan terenkripsi.</p>
        <div class="pf-pass mt-3">
            <input id="wa_token" name="wa_token" type="password" class="input" placeholder="Tempel token baru (kosongkan bila tidak diubah)" autocomplete="off">
            <button type="button" data-password-toggle="wa_token" aria-label="Tampilkan token WhatsApp" class="pf-eye">
                <x-icon name="eye" class="h-4 w-4" data-password-visible/>
                <x-icon name="eye-off" class="hidden h-4 w-4" data-password-hidden/>
            </button>
        </div>
        @error('wa_token')<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
        @if($user->wa_token)<label class="pf-check"><input type="checkbox" name="hapus_token" value="1"> Hapus token tersimpan</label>@endif
    </div>
    @endif

    {{-- ===== Keamanan ===== --}}
    <div class="pf-section">
        <div class="pf-title">
            <span class="pf-ico pf-ico-orange" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg></span>
            <div>
                <h3 class="font-semibold leading-tight">Keamanan</h3>
                <p class="text-xs text-muted">Kosongkan bila tidak ingin mengganti password.</p>
            </div>
        </div>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label" for="password">Password baru</label>
                <div class="pf-pass">
                    <input id="password" type="password" name="password" class="input" autocomplete="new-password" placeholder="Kosongkan bila tidak diubah">
                    <button type="button" data-password-toggle="password" aria-label="Tampilkan password" class="pf-eye">
                        <x-icon name="eye" class="h-4 w-4" data-password-visible/>
                        <x-icon name="eye-off" class="hidden h-4 w-4" data-password-hidden/>
                    </button>
                </div>
                <div class="pf-meter" data-meter hidden><i></i><i></i><i></i><i></i></div>
                <p class="pf-hint" data-meter-text hidden></p>
                @error('password')<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label" for="password_confirmation">Ulangi password baru</label>
                <div class="pf-pass">
                    <input id="password_confirmation" type="password" name="password_confirmation" class="input" autocomplete="new-password">
                    <button type="button" data-password-toggle="password_confirmation" aria-label="Tampilkan password" class="pf-eye">
                        <x-icon name="eye" class="h-4 w-4" data-password-visible/>
                        <x-icon name="eye-off" class="hidden h-4 w-4" data-password-hidden/>
                    </button>
                </div>
                <p class="pf-hint" data-match-text hidden></p>
            </div>
        </div>
    </div>

    <div class="flex justify-end border-t border-line bg-[#F7FAF8] px-5 py-4 sm:px-6">
        <button class="pf-btn w-full sm:w-auto">Simpan profil</button>
    </div>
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

    (() => {
        // Indikator kekuatan password & kecocokan (hanya bantuan tampilan)
        const pw = document.getElementById('password');
        const konfirmasi = document.getElementById('password_confirmation');
        const meter = document.querySelector('[data-meter]');
        const teks = document.querySelector('[data-meter-text]');
        const cocok = document.querySelector('[data-match-text]');
        if (pw && meter && teks) {
            const warna = ['#FBA919', '#D7DF21', '#A6CE39', '#197B40'];
            const label = ['Lemah', 'Cukup', 'Baik', 'Kuat'];
            const nilai = (v) => {
                let s = 0;
                if (v.length >= 8) s++;
                if (/[a-z]/.test(v) && /[A-Z]/.test(v)) s++;
                if (/\d/.test(v)) s++;
                if (/[^A-Za-z0-9]/.test(v) || v.length >= 12) s++;
                return Math.max(1, s);
            };
            const perbarui = () => {
                const v = pw.value;
                meter.hidden = teks.hidden = v === '';
                if (v !== '') {
                    const s = nilai(v);
                    meter.querySelectorAll('i').forEach((el, i) => { el.style.background = i < s ? warna[s - 1] : ''; });
                    teks.textContent = 'Kekuatan password: ' + label[s - 1];
                }
                cekCocok();
            };
            const cekCocok = () => {
                if (!konfirmasi || !cocok) return;
                const ada = konfirmasi.value !== '';
                cocok.hidden = !ada;
                if (ada) {
                    const sama = konfirmasi.value === pw.value;
                    cocok.textContent = sama ? 'Password cocok' : 'Password belum sama';
                    cocok.style.color = sama ? '#197B40' : '#B36B00';
                }
            };
            pw.addEventListener('input', perbarui);
            konfirmasi?.addEventListener('input', cekCocok);
        }

        // Pratinjau foto diredupkan saat "Hapus foto profil" dicentang
        const hapus = document.querySelector('[data-remove-photo]');
        const avatar = document.querySelector('[data-avatar]');
        hapus?.addEventListener('change', () => avatar?.classList.toggle('is-removing', hapus.checked));
    })();
</script>
@endpush
@endsection
