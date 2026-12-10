@extends('layouts.app')
@section('title', $def['title'])
@section('content')
@php
    $totalRows = method_exists($rows, 'total') ? $rows->total() : count($rows);
@endphp

<style>
    /* Palet logo GGF: hijau #197B40 · oranye #FBA919 · hijau muda #A6CE39 · biru #25AAE1 · putih */
    .ms-btn { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; min-height: 2.5rem; padding: .5rem 1rem;
        border-radius: .75rem; font-size: .875rem; font-weight: 600; line-height: 1.2; border: 1px solid transparent; cursor: pointer;
        transition: transform .15s ease, box-shadow .2s ease, background-color .2s ease, border-color .2s ease; }
    .ms-btn:hover { transform: translateY(-1px); }
    .ms-btn:active { transform: translateY(0); }
    .ms-btn:focus-visible { outline: 2px solid #25AAE1; outline-offset: 2px; }
    .ms-btn-solid { background: #2563EB; color: #fff; box-shadow: 0 6px 16px -8px rgba(37,99,235,.45); }
    .ms-btn-solid:hover { background: #1D4ED8; }
    .ms-btn-line { background: #fff; color: #197B40; border-color: #CFE3D6; }
    .ms-btn-line:hover { background: #F2F8F4; border-color: #197B40; }
    .ms-btn-warn { background: #E8890C; color: #fff; box-shadow: 0 6px 16px -8px rgba(232,137,12,.8); }
    .ms-btn-warn:hover { background: #CF7708; }

    .ms-card { position: relative; border-radius: 1.25rem; background: #fff; border: 1px solid #E1EBE4; overflow: hidden;
        box-shadow: 0 1px 2px rgba(15,60,35,.04), 0 12px 32px -22px rgba(15,60,35,.35); }
    .ms-card::before { content: ""; position: absolute; inset: 0 0 auto 0; height: 3px; background: linear-gradient(90deg, #197B40 0%, #A6CE39 55%, #FBA919 100%); }

    .ms-toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; padding: 1.1rem 1.1rem .9rem; }
    .ms-count { display: inline-flex; align-items: center; gap: .4rem; border-radius: 999px; background: #EAF5EE; color: #146534;
        padding: .3rem .75rem; font-size: .8rem; font-weight: 700; }
    .ms-count::before { content: ""; width: .5rem; height: .5rem; border-radius: 50%; background: #197B40; }
    .ms-find { position: relative; width: 100%; max-width: 20rem; }
    .ms-find svg { position: absolute; left: .85rem; top: 50%; transform: translateY(-50%); width: 1rem; height: 1rem; color: #6C8176; pointer-events: none; }
    .ms-find input { width: 100%; min-height: 2.6rem; padding: .5rem .9rem .5rem 2.4rem; border-radius: .8rem; border: 1px solid #DCE8E0; background: #F7FAF8;
        font-size: .875rem; transition: border-color .2s ease, box-shadow .2s ease, background-color .2s ease; }
    .ms-find input:focus { outline: none; background: #fff; border-color: #197B40; box-shadow: 0 0 0 3px rgba(37,170,225,.22); }
    @media (max-width: 639px) { .ms-find { max-width: none; } }

    .ms-table { border-collapse: separate; border-spacing: 0; }
    .ms-table thead th { background: #F4F9F6; color: #4D6358; border-top: 1px solid #E1EBE4; border-bottom: 1px solid #E1EBE4; white-space: nowrap; }
    .ms-table tbody td { background: #fff; border-bottom: 1px solid #EDF3EF; transition: background-color .15s ease; }
    .ms-table tbody tr:last-child td { border-bottom: 0; }
    .ms-table tbody tr:hover td { background: #F5FAF7; }
    .ms-table tbody tr.is-edit td { background: #EAF5EE; }
    .ms-table tbody tr.is-edit td:first-child { box-shadow: inset 3px 0 0 #197B40; }
    .ms-row { animation: ms-in .4s ease backwards; animation-delay: calc(var(--n, 0) * 35ms); }
    @keyframes ms-in { from { opacity: 0; } to { opacity: 1; } }

    .ms-badge { display: inline-flex; align-items: center; gap: .4rem; border-radius: 999px; padding: .2rem .65rem; font-size: .75rem; font-weight: 700; }
    .ms-badge::before { content: ""; width: .4rem; height: .4rem; border-radius: 50%; background: currentColor; }
    .ms-badge-on { background: #E6F3EA; color: #197B40; }
    .ms-badge-off { background: #EEF2EF; color: #5F6F66; }

    .ms-act { display: grid; place-items: center; width: 2.5rem; height: 2.5rem; border-radius: .7rem; transition: transform .15s ease, background-color .2s ease, color .2s ease; }
    .ms-act:hover { transform: translateY(-1px); }
    .ms-act:focus-visible { outline: 2px solid #25AAE1; outline-offset: 2px; }
    @media (min-width: 640px) { .ms-act { width: 2.25rem; height: 2.25rem; } }
    .ms-act-edit { background: #E1F4FC; color: #0B7DAF; }
    .ms-act-edit:hover { background: #0B7DAF; color: #fff; }
    .ms-act-del { background: #FEF1D9; color: #B36B00; }
    .ms-act-del:hover { background: #E8890C; color: #fff; }

    .ms-empty { padding: 2.75rem 1rem; text-align: center; }
    .ms-empty svg { margin: 0 auto; width: 5.5rem; height: 5.5rem; animation: ms-float 3.6s ease-in-out infinite; }
    @keyframes ms-float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-6px); } }

    /* Modal */
    .ms-overlay { position: fixed; inset: 0; z-index: 50; display: grid; place-items: center; overflow-y: auto; padding: .75rem;
        background: rgba(8, 40, 22, .55); backdrop-filter: blur(3px); -webkit-backdrop-filter: blur(3px); animation: ms-fade .2s ease; }
    @media (min-width: 640px) { .ms-overlay { padding: 1.5rem; } }
    .ms-dialog { width: 100%; background: #fff; border-radius: 1.25rem; border: 1px solid #E1EBE4; overflow: hidden;
        box-shadow: 0 30px 60px -20px rgba(8,40,22,.5); animation: ms-pop .28s cubic-bezier(.22, 1, .36, 1); }
    .ms-dialog::before { content: ""; display: block; height: 4px; background: linear-gradient(90deg, #197B40, #A6CE39, #FBA919); }
    @keyframes ms-fade { from { opacity: 0; } to { opacity: 1; } }
    @keyframes ms-pop { from { opacity: 0; transform: translateY(14px) scale(.97); } to { opacity: 1; transform: none; } }
    .ms-ico { display: grid; place-items: center; flex: 0 0 auto; width: 2.5rem; height: 2.5rem; border-radius: .8rem; }
    .ms-ico-green { background: #E6F3EA; color: #197B40; }
    .ms-ico-orange { background: #FEF1D9; color: #B36B00; }
    .ms-close { display: grid; place-items: center; width: 2.5rem; height: 2.5rem; border-radius: .7rem; color: #5F6F66; transition: background-color .2s ease, color .2s ease; }
    .ms-close:hover { background: #F1F6F3; color: #146534; }

    .ms-form input.input, .ms-form select.input { border-radius: .75rem; transition: border-color .2s ease, box-shadow .2s ease; }
    .ms-form input.input:focus, .ms-form select.input:focus { border-color: #197B40; box-shadow: 0 0 0 3px rgba(37,170,225,.22); outline: none; }
    .ms-form select.input { appearance: none; -webkit-appearance: none; padding-right: 2.4rem;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none' stroke='%23197B40' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M5 8l5 5 5-5'/%3E%3C/svg%3E");
        background-repeat: no-repeat; background-position: right .8rem center; background-size: 1rem; }
    .ms-password-field { position: relative; }
    .ms-password-field input.input { padding-right: 3rem; }
    .ms-password-toggle { position: absolute; top: 50%; right: .35rem; display: grid; width: 2.25rem; height: 2.25rem; place-items: center; transform: translateY(-50%); border-radius: .65rem; color: #5F6F66; }
    .ms-password-toggle:hover { background: #F1F6F3; color: #146534; }
    .ms-password-toggle:focus-visible { outline: 2px solid #25AAE1; outline-offset: 1px; }

    .ms-opts { display: grid; gap: .4rem; max-height: 11rem; overflow-y: auto; padding: .5rem; border: 1px solid #DCE8E0; border-radius: .85rem; background: #FAFCFB; }
    .ms-opt { display: flex; align-items: center; gap: .6rem; padding: .5rem .65rem; border-radius: .6rem; border: 1px solid transparent; background: #fff; font-size: .875rem; cursor: pointer;
        transition: background-color .15s ease, border-color .15s ease; }
    .ms-opt:hover { border-color: #CFE3D6; }
    .ms-opt:has(input:checked) { background: #EAF5EE; border-color: #197B40; color: #146534; font-weight: 600; }
    .ms-opt input, .ms-switch input.ms-native { accent-color: #197B40; width: 1rem; height: 1rem; }

    .ms-switch { display: flex; align-items: center; gap: .65rem; cursor: pointer; font-size: .875rem; padding: .7rem .85rem; border: 1px solid #DCE8E0; border-radius: .85rem; background: #fff; }
    .ms-switch:hover { border-color: #197B40; }
    .ms-track { position: relative; flex: 0 0 auto; width: 2.5rem; height: 1.4rem; border-radius: 999px; background: #CBD8CF; transition: background-color .2s ease; }
    .ms-track::after { content: ""; position: absolute; top: .2rem; left: .2rem; width: 1rem; height: 1rem; border-radius: 50%; background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,.25); transition: transform .2s ease; }
    .ms-switch input:checked + .ms-track { background: #197B40; }
    .ms-switch input:checked + .ms-track::after { transform: translateX(1.1rem); }
    .ms-switch input:focus-visible + .ms-track { outline: 2px solid #25AAE1; outline-offset: 2px; }

    @media (max-width: 639px) {
        .ms-page-heading { align-items: stretch; gap: .75rem; margin-bottom: 1rem; }
        .ms-page-heading > div:first-child { width: 100%; flex: 1 1 100%; padding-left: .75rem; }
        .ms-page-heading h1 { font-size: 1.35rem; line-height: 1.25; }
        .ms-page-heading > div:last-child { width: 100%; }
        .ms-page-heading .ms-btn { width: 100%; min-height: 2.75rem; }
        .ms-toolbar { align-items: stretch; padding: .9rem; }
        .ms-table { min-width: 34rem; }
    }

    @media (prefers-reduced-motion: reduce) {
        .ms-row, .ms-overlay, .ms-dialog, .ms-empty svg { animation: none !important; }
        .ms-btn, .ms-act { transition: none; }
    }
</style>

<x-page-heading :title="$def['title']" :subtitle="$def['hint']" class="ms-page-heading">
    <a href="{{ route('master.index', [$entity, 'create' => 1]) }}" class="ms-btn ms-btn-solid"><x-icon name="plus"/> Tambah data</a>
</x-page-heading>

<div class="mt-6">
    <section class="ms-card">
        <div class="ms-toolbar">
            <span class="ms-count" data-ms-count data-total="{{ $totalRows }}">{{ $totalRows }} data</span>
            @if(count($rows) > 0)
                <div class="ms-find">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    <input type="search" placeholder="Cari di tabel ini…" aria-label="Cari di tabel ini" data-ms-search autocomplete="off">
                </div>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="ms-table w-full min-w-[32rem]">
                <thead><tr>
                    @foreach($def['cols'] as $label)<th class="th-cell">{{ $label }}</th>@endforeach
                    <th class="th-cell sticky right-0 z-20 w-28 text-right">Aksi</th>
                </tr></thead>
                <tbody>
                @forelse($rows as $row)
                    <tr class="ms-row {{ $edit && $edit->id === $row->id ? 'is-edit' : '' }}" data-ms-row style="--n: {{ min($loop->index, 12) }}">
                        @foreach($def['cols'] as $key => $label)
                            @php $v = data_get($row, $key); @endphp
                            <td class="td-cell {{ $loop->first ? 'font-semibold text-ink' : '' }}">
                                @if(is_bool($v))
                                    <span class="ms-badge {{ $v ? 'ms-badge-on' : 'ms-badge-off' }}">{{ $v ? 'Aktif' : 'Nonaktif' }}</span>
                                @else
                                    {{ $v !== null && $v !== '' ? $v : '-' }}
                                @endif
                            </td>
                        @endforeach
                        <td class="td-cell sticky right-0 z-10">
                            <div class="flex justify-end gap-1.5">
                                <a href="{{ route('master.index', [$entity, 'edit' => $row->id]) }}" class="ms-act ms-act-edit" title="Ubah" aria-label="Ubah data"><x-icon name="pencil"/></a>
                                @if($entity !== 'users' || $row->id !== auth()->id())
                                    <a href="{{ route('master.index', [$entity, 'delete' => $row->id]) }}" class="ms-act ms-act-del" title="Hapus" aria-label="Hapus data"><x-icon name="trash"/></a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ count($def['cols']) + 1 }}" class="!bg-white">
                        <div class="ms-empty">
                            <svg viewBox="0 0 120 120" fill="none" aria-hidden="true">
                                <rect x="22" y="30" width="76" height="62" rx="10" fill="#fff" stroke="#197B40" stroke-width="3"/>
                                <path d="M22 48h76" stroke="#197B40" stroke-width="3"/>
                                <rect x="22" y="30" width="76" height="18" rx="10" fill="#A6CE39" opacity=".35"/>
                                <path d="M36 64h30M36 76h20" stroke="#CFE3D6" stroke-width="4" stroke-linecap="round"/>
                                <circle cx="88" cy="86" r="14" fill="#fff" stroke="#FBA919" stroke-width="4"/>
                                <path d="M88 80v12M82 86h12" stroke="#FBA919" stroke-width="3.5" stroke-linecap="round"/>
                            </svg>
                            <p class="mt-3 font-semibold text-ink">Belum ada data.</p>
                            <p class="mt-1 text-sm text-muted">Tambahkan data pertama untuk mulai mengisi daftar ini.</p>
                            <a href="{{ route('master.index', [$entity, 'create' => 1]) }}" class="ms-btn ms-btn-solid mt-4"><x-icon name="plus"/> Tambah data</a>
                        </div>
                    </td></tr>
                @endforelse
                <tr data-ms-noresult hidden><td colspan="{{ count($def['cols']) + 1 }}" class="px-3 py-10 text-center text-sm text-muted">Tidak ada data yang cocok dengan pencarian.</td></tr>
                </tbody>
            </table>
        </div>
    </section>
</div>

@if($edit || $tambah)
    <div class="ms-overlay" data-ms-modal data-close-url="{{ route('master.index', $entity) }}">
        <section role="dialog" aria-modal="true" aria-labelledby="judul-form-master" class="ms-dialog max-h-[calc(100dvh-1.5rem)] max-w-2xl overflow-y-auto sm:max-h-[calc(100dvh-3rem)]">
            <div class="sticky top-0 z-10 flex items-center justify-between gap-3 border-b border-line bg-white px-5 py-4">
                <div class="flex items-center gap-3">
                    <span class="ms-ico ms-ico-green"><x-icon name="{{ $edit ? 'pencil' : 'plus' }}"/></span>
                    <div>
                        <h2 id="judul-form-master" class="font-semibold leading-tight">{{ $edit ? 'Ubah data' : 'Tambah data' }} · {{ $def['title'] }}</h2>
                        @if($edit)<p class="mt-0.5 text-xs text-muted">{{ data_get($edit, array_key_first($def['cols'])) }}</p>@endif
                    </div>
                </div>
                <a href="{{ route('master.index', $entity) }}" class="ms-close" aria-label="Tutup"><x-icon name="x"/></a>
            </div>

            <form method="POST" action="{{ $edit ? route('master.update', [$entity, $edit->id]) : route('master.store', $entity) }}" class="ms-form grid gap-4 p-5 sm:grid-cols-2">
                @csrf
                @foreach($def['fields'] as $f)
                    @php
                        $n = $f['name'];
                        $nilaiEdit = $edit ? match ($n) {
                            'pic_ids' => $edit->pics->modelKeys(),
                            'area_ids' => $edit->areas->modelKeys(),
                            default => $f['type'] === 'password' ? '' : data_get($edit, $n),
                        } : ($f['default'] ?? null);
                        $val = old($n, $nilaiEdit);
                    @endphp
                    @if($f['type'] === 'check')
                        <label class="ms-switch sm:col-span-2"><input type="checkbox" name="{{ $n }}" value="1" @checked($val) class="sr-only"><span class="ms-track" aria-hidden="true"></span><span>{{ $f['label'] }}</span></label>
                    @elseif($f['type'] === 'multi')
                        <div class="sm:col-span-2">
                            <label class="label">{{ $f['label'] }}</label>
                            <div class="ms-opts">
                                @forelse($f['options'] as $k => $o)
                                    <label class="ms-opt"><input type="checkbox" name="{{ $n }}[]" value="{{ $k }}" @checked(in_array($k, (array) $val)) class="ms-native"> {{ $o }}</label>
                                @empty<span class="p-2 text-sm text-muted">Belum ada pilihan.</span>@endforelse
                            </div>
                            @error($n)<p class="mt-1 text-xs text-red-700">{{ __($message) }}</p>@enderror
                        </div>
                    @else
                        <div>
                            <label class="label" for="modal-f-{{ $n }}">{{ $f['label'] }}</label>
                            @if($f['type'] === 'select')
                                <select id="modal-f-{{ $n }}" name="{{ $n }}" class="input"><option value="">Pilih</option>@foreach($f['options'] as $k => $o)<option value="{{ $k }}" @selected((string) $val === (string) $k)>{{ $o }}</option>@endforeach</select>
                            @elseif($entity === 'users' && $n === 'password')
                                <div class="ms-password-field">
                                    <input id="modal-f-{{ $n }}" type="password" name="{{ $n }}" value="" class="input" autocomplete="new-password">
                                    <button type="button" class="ms-password-toggle" data-ms-toggle-password aria-label="Tampilkan kata sandi" aria-pressed="false">
                                        <x-icon name="eye" class="h-5 w-5" data-password-eye-open/>
                                        <x-icon name="eye-off" class="hidden h-5 w-5" data-password-eye-closed/>
                                    </button>
                                </div>
                            @else
                                <input id="modal-f-{{ $n }}" type="{{ $f['type'] }}" name="{{ $n }}" value="{{ $f['type'] === 'password' ? '' : $val }}" class="input" @if($f['type'] === 'password') autocomplete="new-password" @endif>
                            @endif
                            @error($n)<p class="mt-1 text-xs text-red-700">{{ __($message) }}</p>@enderror
                        </div>
                    @endif
                @endforeach
                <div class="flex gap-2 sm:col-span-2">
                    <button class="ms-btn ms-btn-solid flex-1">{{ $edit ? 'Simpan perubahan' : 'Tambahkan' }}</button>
                    <a href="{{ route('master.index', $entity) }}" class="ms-btn ms-btn-line">Batal</a>
                </div>
            </form>
        </section>
    </div>
@endif

@if($hapus)
    @php
        $labelHapus = match ($entity) {
            'lokasi' => $hapus->nama.' ('.$hapus->area?->nama.')',
            default => data_get($hapus, array_key_first($def['cols'])) ?? $hapus->getKey(),
        };
    @endphp
    <div class="ms-overlay" data-ms-modal data-close-url="{{ route('master.index', $entity) }}">
        <section role="dialog" aria-modal="true" aria-labelledby="judul-hapus-master" class="ms-dialog max-w-md p-5 sm:p-6">
            <div class="flex items-start gap-3">
                <span class="ms-ico ms-ico-orange"><x-icon name="trash"/></span>
                <div>
                    <h2 id="judul-hapus-master" class="text-lg font-bold leading-tight">Hapus data?</h2>
                    <p class="mt-2 text-sm text-muted">Data <strong class="text-ink">{{ $labelHapus }}</strong> akan dihapus. Tindakan ini tidak dapat dibatalkan.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('master.destroy', [$entity, $hapus->id]) }}" class="mt-5 flex gap-2">
                @csrf @method('DELETE')
                <a href="{{ route('master.index', $entity) }}" class="ms-btn ms-btn-line flex-1">Batal</a>
                <button class="ms-btn ms-btn-warn flex-1">Ya, hapus</button>
            </form>
        </section>
    </div>
@endif
@endsection

@push('scripts')
<script>
(() => {
    // Pencarian cepat di baris yang sedang tampil (tanpa mengubah alur server)
    const input = document.querySelector('[data-ms-search]');
    const rows = [...document.querySelectorAll('[data-ms-row]')];
    const kosong = document.querySelector('[data-ms-noresult]');
    const penghitung = document.querySelector('[data-ms-count]');
    input?.addEventListener('input', () => {
        const kata = input.value.trim().toLowerCase();
        let cocok = 0;
        rows.forEach((tr) => {
            const tampil = kata === '' || tr.textContent.toLowerCase().includes(kata);
            tr.hidden = !tampil;
            if (tampil) cocok++;
        });
        if (kosong) kosong.hidden = cocok !== 0;
        if (penghitung) {
            const total = penghitung.dataset.total;
            penghitung.textContent = kata === '' ? total + ' data' : cocok + ' dari ' + rows.length + ' data';
        }
    });

    document.querySelectorAll('[data-ms-toggle-password]').forEach((tombol) => {
        tombol.addEventListener('click', () => {
            const input = tombol.closest('.ms-password-field')?.querySelector('input');
            const mataTerbuka = tombol.querySelector('[data-password-eye-open]');
            const mataTertutup = tombol.querySelector('[data-password-eye-closed]');
            if (!input) return;

            const tampil = input.type === 'password';
            input.type = tampil ? 'text' : 'password';
            tombol.setAttribute('aria-pressed', String(tampil));
            tombol.setAttribute('aria-label', tampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            mataTerbuka?.classList.toggle('hidden', tampil);
            mataTertutup?.classList.toggle('hidden', !tampil);
        });
    });

    // Modal: Esc / klik latar = sama seperti tombol Batal
    const modal = document.querySelector('[data-ms-modal]');
    if (modal) {
        const url = modal.dataset.closeUrl;
        document.documentElement.style.overflow = 'hidden';
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') window.location.href = url; });
        modal.addEventListener('mousedown', (e) => { if (e.target === modal) window.location.href = url; });
        modal.querySelector('input:not([type=hidden]):not([type=checkbox]), select')?.focus({ preventScroll: true });
    }
})();
</script>
@endpush
