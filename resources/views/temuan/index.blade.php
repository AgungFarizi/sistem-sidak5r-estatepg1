@extends('layouts.app')
@section('title', 'Daftar Hasil Sidak')
@section('content')
@php
    // Ringkasan filter aktif (hanya dari request yang sudah ada; alur filter tidak berubah)
    $petaStatus = \App\Models\Temuan::STATUS;
    $petaTingkat = \App\Models\Temuan::SEVERITY;
    $chips = [];
    if (request()->filled('q')) {
        $chips[] = ['q', 'Cari: “'.\Illuminate\Support\Str::limit(request('q'), 24).'”'];
    }
    if (request()->filled('status')) {
        $chips[] = ['status', 'Status: '.($petaStatus[request('status')] ?? request('status'))];
    }
    if (request()->filled('area_id')) {
        $chips[] = ['area_id', 'Area: '.($areas->firstWhere('id', (int) request('area_id'))?->nama ?? '-')];
    }
    if (request()->filled('lokasi_id')) {
        $chips[] = ['lokasi_id', 'Lokasi: '.($lokasiList->firstWhere('id', (int) request('lokasi_id'))?->nama ?? '-')];
    }
    if (request()->filled('kategori_id')) {
        $chips[] = ['kategori_id', 'Kategori: '.($kategoris->firstWhere('id', (int) request('kategori_id'))?->nama ?? '-')];
    }
    if (request()->filled('severity')) {
        $chips[] = ['severity', 'Tingkat: '.($petaTingkat[request('severity')] ?? request('severity'))];
    }
    if (request()->filled('dari')) {
        $chips[] = ['dari', 'Dari '.request('dari')];
    }
    if (request()->filled('sampai')) {
        $chips[] = ['sampai', 'Sampai '.request('sampai')];
    }
    if (request()->filled('overdue')) {
        $chips[] = ['overdue', 'Melewati deadline'];
    }
    $jumlahFilter = count($chips);
@endphp

<style>
    /* Palet logo GGF: hijau #197B40 · oranye #FBA919 · hijau muda #A6CE39 · biru #25AAE1 · putih */
    .tm-btn { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; min-height: 2.5rem; padding: .5rem 1rem;
        border-radius: .75rem; font-size: .875rem; font-weight: 600; line-height: 1.2; border: 1px solid transparent;
        transition: transform .15s ease, box-shadow .2s ease, background-color .2s ease, border-color .2s ease; cursor: pointer; }
    .tm-btn:hover { transform: translateY(-1px); }
    .tm-btn:active { transform: translateY(0); }
    .tm-btn:focus-visible { outline: 2px solid #25AAE1; outline-offset: 2px; }
    .tm-btn-solid { background: #197B40; color: #fff; box-shadow: 0 6px 16px -8px rgba(25,123,64,.7); }
    .tm-btn-solid:hover { background: #146534; }
    .tm-btn-blue { background: #2563EB; color: #fff; border-color: #2563EB; box-shadow: 0 6px 16px -8px rgba(37,99,235,.45); }
    .tm-btn-blue:hover { background: #1D4ED8; border-color: #1D4ED8; }
    .tm-btn-warm { background: #FBA919; color: #3B2600; box-shadow: 0 6px 16px -8px rgba(251,169,25,.8); }
    .tm-btn-warm:hover { background: #F29A00; }
    .tm-btn-line { background: #fff; color: #197B40; border-color: #CFE3D6; }
    .tm-btn-line:hover { background: #F2F8F4; border-color: #197B40; }

    .tm-panel-card { position: relative; border-radius: 1.25rem; background: #fff; border: 1px solid #E1EBE4;
        box-shadow: 0 1px 2px rgba(15,60,35,.04), 0 12px 32px -22px rgba(15,60,35,.35); overflow: hidden; }
    .tm-panel-card::before { content: ""; position: absolute; inset: 0 0 auto 0; height: 3px;
        background: linear-gradient(90deg, #197B40 0%, #A6CE39 55%, #FBA919 100%); }

    .tm-label { display: block; margin-bottom: .3rem; font-size: .75rem; font-weight: 600; color: #4D6358; }

    .tm-search { position: relative; }
    .tm-search svg { position: absolute; left: .95rem; top: 50%; transform: translateY(-50%); width: 1.1rem; height: 1.1rem; color: #6C8176; pointer-events: none; }
    .tm-search input.input { padding-left: 2.75rem; min-height: 3rem; border-radius: .9rem; background: #F7FAF8; }
    .tm-search input.input:focus { background: #fff; }

    .tm-panel input.input, .tm-panel select.input { border-radius: .75rem; transition: border-color .2s ease, box-shadow .2s ease, background-color .2s ease; }
    .tm-panel input.input:focus, .tm-panel select.input:focus, .tm-search input.input:focus { border-color: #197B40; box-shadow: 0 0 0 3px rgba(37,170,225,.22); outline: none; }
    .tm-panel select.input { appearance: none; -webkit-appearance: none; padding-right: 2.4rem;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none' stroke='%23197B40' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M5 8l5 5 5-5'/%3E%3C/svg%3E");
        background-repeat: no-repeat; background-position: right .8rem center; background-size: 1rem; }

    .tm-pills { display: flex; gap: .5rem; overflow-x: auto; padding: .15rem .1rem .35rem; scrollbar-width: none; -webkit-overflow-scrolling: touch; }
    .tm-pills::-webkit-scrollbar { display: none; }
    .tm-pill { flex: 0 0 auto; cursor: pointer; }
    .tm-pill span { display: inline-flex; align-items: center; border-radius: 999px; border: 1px solid #DCE8E0; background: #fff; padding: .4rem .9rem;
        font-size: .8125rem; font-weight: 600; color: #3F5148; transition: all .2s ease; white-space: nowrap; }
    .tm-pill:hover span { border-color: #197B40; color: #197B40; }
    .tm-pill input:checked + span { background: #197B40; border-color: #197B40; color: #fff; box-shadow: 0 6px 14px -8px rgba(25,123,64,.8); }
    .tm-pill input:focus-visible + span { outline: 2px solid #25AAE1; outline-offset: 2px; }

    .tm-switch-box { display: flex; align-items: center; min-height: 2.75rem; padding: 0 .85rem; border: 1px solid #DCE8E0; border-radius: .75rem; background: #fff; transition: border-color .2s ease; }
    .tm-switch-box:hover { border-color: #FBA919; }
    .tm-switch { display: flex; align-items: center; gap: .65rem; width: 100%; cursor: pointer; font-size: .875rem; color: #26382F; }
    .tm-track { position: relative; flex: 0 0 auto; width: 2.5rem; height: 1.4rem; border-radius: 999px; background: #CBD8CF; transition: background-color .2s ease; }
    .tm-track::after { content: ""; position: absolute; top: .2rem; left: .2rem; width: 1rem; height: 1rem; border-radius: 50%; background: #fff;
        box-shadow: 0 1px 3px rgba(0,0,0,.25); transition: transform .2s ease; }
    .tm-switch input:checked + .tm-track { background: #FBA919; }
    .tm-switch input:checked + .tm-track::after { transform: translateX(1.1rem); }
    .tm-switch input:focus-visible + .tm-track { outline: 2px solid #25AAE1; outline-offset: 2px; }

    .tm-chip { display: inline-flex; align-items: center; gap: .35rem; max-width: 100%; border-radius: 999px; background: #EAF5EE; color: #146534;
        border: 1px solid #CDE4D5; padding: .25rem .35rem .25rem .7rem; font-size: .75rem; font-weight: 600; transition: background-color .2s ease; animation: tm-pop .3s ease backwards; }
    .tm-chip:hover { background: #DDEFE3; }
    .tm-chip b { font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .tm-chip i { display: grid; place-items: center; width: 1.1rem; height: 1.1rem; border-radius: 50%; background: rgba(25,123,64,.14); font-style: normal; font-size: .8rem; line-height: 1; }
    .tm-chip:hover i { background: #197B40; color: #fff; }
    @keyframes tm-pop { from { opacity: 0; transform: scale(.85); } to { opacity: 1; transform: none; } }

    .tm-count { display: inline-grid; place-items: center; min-width: 1.25rem; height: 1.25rem; padding: 0 .3rem; border-radius: 999px; background: #FBA919; color: #3B2600; font-size: .7rem; font-weight: 700; }

    .tm-panel { animation: tm-fade .35s ease backwards; }
    @keyframes tm-fade { from { opacity: 0; transform: translateY(-4px); } to { opacity: 1; transform: none; } }
    @media (max-width: 1023px) { .tm-panel.is-collapsed { display: none; } }
    @media (min-width: 1024px) { .tm-toggle { display: none; } }

    .tm-list > .tm-item { animation: tm-rise .5s cubic-bezier(.22, 1, .36, 1) backwards; animation-delay: calc(var(--n, 0) * 45ms); transition: transform .2s ease, filter .2s ease; }
    .tm-list > .tm-item:hover { transform: translateY(-2px); filter: drop-shadow(0 10px 18px rgba(15,60,35,.12)); }
    @keyframes tm-rise { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }

    .tm-empty { border-radius: 1.25rem; border: 1.5px dashed #CFE0D5; background: linear-gradient(180deg, #F7FBF8, #fff); padding: 2.5rem 1.25rem; text-align: center; }
    .tm-empty svg { margin: 0 auto; width: 6.5rem; height: 6.5rem; animation: tm-float 3.6s ease-in-out infinite; }
    @keyframes tm-float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-6px); } }

    @media (prefers-reduced-motion: reduce) {
        .tm-list > .tm-item, .tm-chip, .tm-panel, .tm-empty svg { animation: none !important; }
        .tm-btn, .tm-list > .tm-item { transition: none; }
    }
</style>

<x-page-heading title="Daftar Hasil Sidak" :subtitle="$items->total().' temuan ditemukan'">
    @if(auth()->user()->isRole('admin', 'mandor', 'kabag'))<a href="{{ route('temuan.laporan-foto') }}" class="tm-btn tm-btn-line"><x-icon name="download"/> Laporan Foto</a>@endif
    @if(auth()->user()->isRole('mandor'))<a href="{{ route('temuan.create') }}" class="tm-btn tm-btn-warm"><x-icon name="plus"/> Temuan baru</a>@endif
</x-page-heading>

<form method="GET" class="tm-panel-card mt-5 p-4 sm:p-5" data-temuan-filter>
    {{-- Pencarian + tombol buka/tutup filter (mobile) --}}
    <div class="flex items-center gap-2">
        <div class="tm-search flex-1">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input name="q" value="{{ request('q') }}" placeholder="Cari tiket / deskripsi" class="input w-full" aria-label="Cari tiket atau deskripsi">
        </div>
        <button type="button" class="tm-btn tm-btn-line tm-toggle" data-filter-toggle aria-expanded="{{ $jumlahFilter ? 'true' : 'false' }}" aria-controls="panel-filter">
            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 5h18l-7 8v6l-4 2v-8z"/></svg>
            Filter
            @if($jumlahFilter)<span class="tm-count">{{ $jumlahFilter }}</span>@endif
        </button>
    </div>

    <div id="panel-filter" class="tm-panel mt-4 {{ $jumlahFilter ? '' : 'is-collapsed' }}" data-filter-panel>
        {{-- Status sebagai pilihan cepat --}}
        <span class="tm-label">Status</span>
        <div class="tm-pills" role="radiogroup" aria-label="Status temuan">
            <label class="tm-pill"><input type="radio" name="status" value="" class="sr-only" @checked(! request()->filled('status'))><span>Semua status</span></label>
            @foreach(\App\Models\Temuan::STATUS as $k => $v)
                <label class="tm-pill"><input type="radio" name="status" value="{{ $k }}" class="sr-only" @checked(request('status') === $k)><span>{{ $v }}</span></label>
            @endforeach
        </div>

        <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label class="tm-label" for="f-area">Area</label>
                <select id="f-area" name="area_id" class="input w-full"><option value="">Semua area</option>@foreach($areas as $a)<option value="{{ $a->id }}" @selected(request('area_id') == $a->id)>{{ $a->nama }}</option>@endforeach</select>
            </div>
            <div>
                <label class="tm-label" for="f-lokasi">Lokasi</label>
                <select id="f-lokasi" name="lokasi_id" class="input w-full"><option value="">Semua lokasi</option>@foreach($lokasiList as $l)<option value="{{ $l->id }}" @selected(request('lokasi_id') == $l->id)>{{ $l->nama }}{{ auth()->user()->role === 'mandor' ? '' : ' (' . $areas->firstWhere('id', $l->area_id)?->nama . ')' }}</option>@endforeach</select>
            </div>
            <div>
                <label class="tm-label" for="f-kategori">Kategori 5R</label>
                <select id="f-kategori" name="kategori_id" class="input w-full"><option value="">Semua kategori 5R</option>@foreach($kategoris as $k)<option value="{{ $k->id }}" @selected(request('kategori_id') == $k->id)>{{ $k->nama }}</option>@endforeach</select>
            </div>
            <div>
                <label class="tm-label" for="f-tingkat">Tingkat</label>
                <select id="f-tingkat" name="severity" class="input w-full"><option value="">Semua tingkat</option>@foreach(\App\Models\Temuan::SEVERITY as $k => $v)<option value="{{ $k }}" @selected(request('severity') === $k)>{{ $v }}</option>@endforeach</select>
            </div>

            <div>
                <label class="tm-label" for="f-dari">Dari tanggal</label>
                <input id="f-dari" type="date" name="dari" value="{{ request('dari') }}" class="input w-full">
            </div>
            <div>
                <label class="tm-label" for="f-sampai">Sampai tanggal</label>
                <input id="f-sampai" type="date" name="sampai" value="{{ request('sampai') }}" class="input w-full">
            </div>
            <div class="sm:col-span-2 lg:col-span-1">
                <span class="tm-label">Tenggat</span>
                <div class="tm-switch-box">
                    <label class="tm-switch">
                        <input type="checkbox" name="overdue" value="1" class="sr-only" @checked(request()->filled('overdue'))>
                        <span class="tm-track" aria-hidden="true"></span>
                        <span>Hanya yang melewati deadline</span>
                    </label>
                </div>
            </div>
            <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-1">
                <button class="tm-btn tm-btn-blue flex-1">Terapkan filter</button>
                <a href="{{ route('temuan.index') }}" class="tm-btn tm-btn-line">Atur ulang</a>
            </div>
        </div>
    </div>

    {{-- Filter aktif: klik untuk melepas satu per satu --}}
    @if($jumlahFilter)
        <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-line pt-3">
            <span class="text-xs font-semibold text-muted">Filter aktif:</span>
            @foreach($chips as $i => [$param, $label])
                <a href="{{ route('temuan.index', request()->except($param, 'page')) }}" class="tm-chip" style="animation-delay: {{ $i * 40 }}ms" title="Hapus filter ini">
                    <b>{{ $label }}</b><i aria-hidden="true">×</i><span class="sr-only">Hapus filter</span>
                </a>
            @endforeach
           <a href="{{ route('temuan.index') }}" class="ml-1 text-xs font-semibold text-red-600 hover:text-red-700 underline-offset-2 hover:underline">hapus semua</a>

        </div>
    @endif
</form>

@if($items->count() > 0)
    <p class="mt-5 text-xs text-muted">Menampilkan <strong class="text-ink">{{ $items->firstItem() }}–{{ $items->lastItem() }}</strong> dari <strong class="text-ink">{{ $items->total() }}</strong> temuan</p>
@endif

<div class="tm-list mt-3 space-y-3">
    @forelse($items as $t)
        <div class="tm-item" style="--n: {{ min($loop->index, 10) }}">
            @include('temuan._baris', ['t' => $t])
        </div>
    @empty
        <div class="tm-empty">
            <svg viewBox="0 0 120 120" fill="none" aria-hidden="true">
                <rect x="26" y="18" width="58" height="76" rx="9" fill="#fff" stroke="#197B40" stroke-width="3"/>
                <rect x="42" y="12" width="26" height="12" rx="5" fill="#A6CE39" stroke="#197B40" stroke-width="3"/>
                <path d="M38 44h34M38 58h24M38 72h18" stroke="#CFE3D6" stroke-width="4" stroke-linecap="round"/>
                <circle cx="82" cy="80" r="17" fill="#fff" stroke="#FBA919" stroke-width="4"/>
                <path d="m94 92 12 12" stroke="#FBA919" stroke-width="5" stroke-linecap="round"/>
                <circle cx="82" cy="80" r="6" fill="#25AAE1" opacity=".25"/>
            </svg>
            <p class="mt-4 font-semibold text-ink">{{ $jumlahFilter ? 'Tidak ada temuan yang cocok dengan filter.' : 'Belum ada temuan tercatat.' }}</p>
            <p class="mx-auto mt-1 max-w-sm text-sm text-muted">{{ $jumlahFilter ? 'Coba longgarkan rentang tanggal atau lepas beberapa filter di atas.' : 'Temuan hasil sidak akan muncul di sini setelah diinput.' }}</p>
            @if($jumlahFilter)
                <div class="mt-4 flex flex-wrap justify-center gap-2">
                    <a href="{{ route('temuan.index') }}" class="tm-btn tm-btn-line">Atur ulang filter</a>
                </div>
            @endif
        </div>
    @endforelse
</div>
<div class="mt-6">{{ $items->links() }}</div>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.querySelector('[data-temuan-filter]');
    if (!form) return;

    // Buka/tutup panel filter di layar kecil
    const tombol = form.querySelector('[data-filter-toggle]');
    const panel = form.querySelector('[data-filter-panel]');
    tombol?.addEventListener('click', () => {
        const tertutup = panel.classList.toggle('is-collapsed');
        tombol.setAttribute('aria-expanded', tertutup ? 'false' : 'true');
    });

    // Pilih status langsung menerapkan filter (nilai kolom lain ikut terkirim)
    form.querySelectorAll('input[name="status"]').forEach((radio) => {
        radio.addEventListener('change', () => form.requestSubmit());
    });
})();
</script>
@endpush
