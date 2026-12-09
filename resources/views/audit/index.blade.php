@extends('layouts.app')
@section('title', 'Audit Internal '.$area->nama)
@section('content')
@php
    $jumlahPoin = collect($kelompok)->sum(fn ($bagian) => count($bagian['poin']));
    $nilaiTersimpan = $audit?->nilai ?? [];
    $lokasiAktif = $lokasiList->firstWhere('id', $lokasiId);
    $warnaKelompok = ['blue', 'violet', 'teal', 'amber', 'rose', 'indigo', 'cyan'];
@endphp

<style>
    /* Warna skor 0-5: merah -> oranye -> kuning -> hijau muda -> hijau -> hijau tua (5 diberi cincin emas) */
    .skor-0 { --skor: #dc2626; --skor-teks: #fff; --skor-latar: #fef2f2; --skor-garis: #fecaca; }
    .skor-1 { --skor: #f97316; --skor-teks: #fff; --skor-latar: #fff7ed; --skor-garis: #fed7aa; }
    .skor-2 { --skor: var(--color-accent, #f9aa1d); --skor-teks: #1f2937; --skor-latar: var(--color-accent-50, #fffbeb); --skor-garis: #fde7a8; }
    .skor-3 { --skor: #65a30d; --skor-teks: #fff; --skor-latar: #f7fee7; --skor-garis: #d9f0b0; }
    .skor-4 { --skor: var(--color-brand, #18833d); --skor-teks: #fff; --skor-latar: var(--color-brand-50, #eaf3ec); --skor-garis: #bfdcc6; }
    .skor-5 { --skor: #0b5a28; --skor-teks: #fff; --skor-latar: #e3f1e8; --skor-garis: #a9d2b6; }
    .skor-card { background: var(--skor-latar); border-color: var(--skor-garis); }
    .skor-chip { background: var(--skor); color: var(--skor-teks); }
    .skor-5 .skor-chip { box-shadow: 0 0 0 2px #fff, 0 0 0 4px var(--color-accent, #f9aa1d); }
    .skor-pilih input:checked + .skor-tile { background: var(--skor); color: var(--skor-teks); border-color: transparent; }
    .skor-5.skor-pilih input:checked + .skor-tile { box-shadow: 0 0 0 2px #fff, 0 0 0 4px var(--color-accent, #f9aa1d); }
    [data-audit-tone="blue"] { --audit-tone: #2563eb; --audit-tint: #eff6ff; --audit-line: #bfdbfe; }
    [data-audit-tone="violet"] { --audit-tone: #7c3aed; --audit-tint: #f5f3ff; --audit-line: #ddd6fe; }
    [data-audit-tone="teal"] { --audit-tone: #0f766e; --audit-tint: #f0fdfa; --audit-line: #99f6e4; }
    [data-audit-tone="amber"] { --audit-tone: #b45309; --audit-tint: #fffbeb; --audit-line: #fde68a; }
    [data-audit-tone="rose"] { --audit-tone: #be123c; --audit-tint: #fff1f2; --audit-line: #fecdd3; }
    [data-audit-tone="indigo"] { --audit-tone: #4f46e5; --audit-tint: #eef2ff; --audit-line: #c7d2fe; }
    [data-audit-tone="cyan"] { --audit-tone: #0e7490; --audit-tint: #ecfeff; --audit-line: #a5f3fc; }
    .audit-group > header { background-color: var(--audit-tint); }
    .audit-group[data-lengkap] { border-top-color: var(--audit-tone); }
    .audit-group [data-group-number] { background-color: var(--audit-tone); }
    .audit-group [data-group-focus],
    .audit-group [data-point-code],
    [data-ringkas-row] [data-summary-badge] {
        background-color: var(--audit-tint);
        color: var(--audit-tone);
    }
    .audit-group [data-group-progress-bar],
    [data-ringkas-row] [data-ringkas-bar] { background-color: var(--audit-tone); }
    .audit-group [data-audit-item][data-terisi] {
        border-left-color: var(--audit-tone);
        background-color: var(--audit-tint);
    }
    .audit-group [data-group-score],
    [data-ringkas-row] [data-ringkas-nilai] { color: var(--audit-tone); }
    [data-chip][data-lengkap] {
        border-color: var(--audit-line);
        background-color: var(--audit-tint);
        color: var(--audit-tone);
    }
    @media (prefers-reduced-motion: reduce) { [data-gauge-ring] { transition: none !important; } }
</style>

<a href="{{ route('dashboard') }}" class="mb-3 inline-flex min-h-11 items-center gap-2 rounded-lg pr-3 text-sm font-medium text-muted transition hover:text-ink"><x-icon name="arrow-left"/> Kembali</a>

{{-- ===== Banner ===== --}}
<section class="hero-card rise overflow-hidden rounded-3xl p-5 text-white sm:p-7">
    <div class="relative z-10 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0 max-w-2xl">
            <p class="inline-flex items-center gap-2 rounded-full border border-amber-100/25 bg-amber-100/10 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.14em] text-amber-100">
                <x-icon name="shield" class="h-3.5 w-3.5"/> Audit Internal Estate PG1
            </p>
            <h1 class="mt-2 text-2xl font-bold leading-tight tracking-tight sm:text-4xl">Audit Internal 5R - {{ $area->nama }}</h1>
            <p class="mt-2 text-sm leading-relaxed text-white/85 sm:text-base">Form penilaian area {{ $area->nama }} mengikuti standar audit area.</p>
        </div>
        <span class="inline-flex w-fit shrink-0 items-center gap-1.5 rounded-full bg-white/15 px-3.5 py-2 text-sm font-semibold backdrop-blur-sm"><x-icon name="check" class="h-4 w-4"/> {{ $jumlahPoin }} butir</span>
    </div>
    @if($lokasiAktif)
        <div class="relative z-10 mt-4 flex flex-wrap gap-2 text-xs font-semibold">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1.5 backdrop-blur-sm"><x-icon name="pin" class="h-3.5 w-3.5"/> {{ $lokasiAktif->nama }}</span>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1.5 backdrop-blur-sm"><x-icon name="calendar" class="h-3.5 w-3.5"/> {{ $bulanList[$bulan] ?? $bulan }} {{ $tahun }}</span>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1.5 backdrop-blur-sm"><x-icon name="clock" class="h-3.5 w-3.5"/> Minggu {{ $minggu }}</span>
        </div>
    @endif
</section>

@if(session('error'))
    <div role="alert" class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">
        {{ session('error') }}
    </div>
@endif

{{-- ===== Pilih lokasi dan periode ===== --}}
<details class="group card mt-4 overflow-hidden" data-periode-panel @if($lokasiList->isEmpty()) open @endif>
    <summary class="flex min-h-[60px] cursor-pointer list-none items-center gap-3 px-4 py-3 transition hover:bg-slate-50 [&::-webkit-details-marker]:hidden">
        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand"><x-icon name="calendar" class="h-5 w-5"/></span>
        <span class="min-w-0 flex-1">
            <span class="block text-sm font-semibold text-ink">Lokasi &amp; periode audit</span>
            <span class="block truncate text-xs text-muted">{{ $lokasiAktif?->nama ?? 'Pilih lokasi' }} · {{ $bulanList[$bulan] ?? $bulan }} {{ $tahun }} · Minggu {{ $minggu }}</span>
        </span>
        <span class="shrink-0 text-sm font-semibold text-brand group-open:hidden">Ubah</span>
        <svg class="h-5 w-5 shrink-0 text-muted transition-transform duration-200 group-open:rotate-180" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 7.5l5 5 5-5"/></svg>
    </summary>
    <form method="GET" action="{{ route($routeIndexName) }}" class="grid gap-3 border-t border-line p-4 sm:grid-cols-2 sm:p-5 lg:grid-cols-5 lg:items-end">
        <div>
            <label class="label" for="lokasi_id">Lokasi {{ $area->nama }}</label>
            <select id="lokasi_id" name="lokasi_id" class="input" required>
                @foreach($lokasiList as $lokasi)
                    <option value="{{ $lokasi->id }}" @selected($lokasiId === $lokasi->id)>{{ $lokasi->nama }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label" for="bulan">Bulan</label>
            <select id="bulan" name="bulan" class="input" required>
                @foreach($bulanList as $nomorBulan => $namaBulan)
                    <option value="{{ $nomorBulan }}" @selected($bulan === $nomorBulan)>{{ $namaBulan }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label" for="tahun">Tahun</label>
            <input id="tahun" name="tahun" type="number" min="2020" max="2100" value="{{ $tahun }}" class="input" required>
        </div>
        <div>
            <label class="label" for="minggu">Periode audit</label>
            <select id="minggu" name="minggu" class="input" required>
                <option value="1" @selected($minggu === 1)>Minggu 1</option>
                <option value="2" @selected($minggu === 2)>Minggu 2</option>
            </select>
        </div>
        <button class="btn-accent min-h-11 sm:col-span-2 lg:col-span-1"><x-icon name="calendar"/> Muat periode</button>
    </form>
</details>

@if($lokasiList->isEmpty())
    <section class="card mt-4 p-5 text-sm text-muted">Belum ada lokasi terdaftar pada area {{ $area->nama }}.</section>
@else
    @if($audit)
        <div class="mt-4 flex items-start gap-3 rounded-2xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900">
            <span class="mt-0.5 grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-blue-100 text-blue-700"><x-icon name="check" class="h-4 w-4"/></span>
            <div class="min-w-0">
                <p>Penilaian periode ini sudah tersimpan oleh auditor <strong>{{ $audit->mandor->name }}</strong>. Simpan kembali untuk memperbarui nilainya.</p>
                <p class="mt-1 text-xs text-blue-800/80">Tersimpan: {{ number_format((float) $audit->hasil_total, 2) }} / {{ $parameterMaksimum }} ({{ number_format((float) $audit->persentase, 2) }}%) · diperbarui {{ $audit->updated_at->format('d/m/Y H:i') }}</p>
            </div>
        </div>
    @endif

    {{-- ===== Panduan skala dan cara perhitungan ===== --}}
    <details class="group card mt-4 overflow-hidden">
        <summary class="flex min-h-[56px] cursor-pointer list-none items-center gap-3 px-4 py-3 transition hover:bg-slate-50 [&::-webkit-details-marker]:hidden">
            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-accent-50 text-accent-ink"><x-icon name="star" class="h-[18px] w-[18px]"/></span>
            <span class="flex-1 text-sm font-semibold text-ink">Panduan skala penilaian</span>
            <svg class="h-5 w-5 shrink-0 text-muted transition-transform duration-200 group-open:rotate-180" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 7.5l5 5 5-5"/></svg>
        </summary>
        <div class="grid gap-2.5 border-t border-line p-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($skala as $angka => $keterangan)
                <div class="skor-{{ (int) $angka }} skor-card flex items-start gap-3 rounded-xl border p-3 text-[13px] leading-5 text-ink">
                    <span class="skor-chip grid h-8 w-8 shrink-0 place-items-center rounded-lg text-sm font-bold">{{ $angka }}</span>
                    <span class="pt-0.5">{{ $keterangan }}</span>
                </div>
            @endforeach
        </div>
    </details>

    <div class="mt-3 flex items-start gap-2.5 rounded-xl border border-accent/30 bg-accent-50 px-4 py-3 text-xs leading-5 text-amber-900">
        <x-icon name="clock" class="mt-0.5 h-4 w-4 shrink-0 text-amber-600"/>
        <p>Perhitungan menggunakan total nilai poin yang masuk subtotal pada tiap kelompok dikalikan bobot kelompoknya. Nilai akhir dibagi parameter maksimum untuk mendapatkan persentase.</p>
    </div>

    {{-- ===== Form penilaian ===== --}}
    <form method="POST" action="{{ route($routeStoreName) }}" id="form-audit" class="mt-4 lg:grid lg:grid-cols-[minmax(0,1fr)_21rem] lg:items-start lg:gap-6" data-form-audit data-parameter-maksimum="{{ $parameterMaksimum }}">
        @csrf
        <input type="hidden" name="lokasi_id" value="{{ $lokasiId }}">
        <input type="hidden" name="bulan" value="{{ $bulan }}">
        <input type="hidden" name="tahun" value="{{ $tahun }}">
        <input type="hidden" name="minggu" value="{{ $minggu }}">

        <div class="min-w-0 space-y-4">

            {{-- Progres dan lompat antar kelompok (layar kecil) --}}
            <div class="sticky top-0 z-20 -mx-4 border-b border-line bg-white/95 px-4 py-2.5 shadow-sm backdrop-blur sm:-mx-6 sm:px-6 lg:hidden">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm text-muted"><strong class="text-base text-ink" data-terisi-count>0</strong> / {{ $jumlahPoin }} butir terisi</p>
                    <button type="button" data-lompat-kosong class="inline-flex min-h-9 items-center gap-1.5 rounded-lg bg-accent-50 px-3 text-xs font-semibold text-accent-ink transition active:scale-95 disabled:opacity-50">
                        <span data-lompat-label>Butir belum diisi</span>
                    </button>
                </div>
                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-line"><div class="h-full w-0 rounded-full bg-brand transition-all duration-500" data-progress-bar></div></div>
                <nav class="mt-2 flex gap-1.5 overflow-x-auto pb-0.5 [scrollbar-width:none]" aria-label="Lompat ke kelompok">
                    @foreach($kelompok as $gi => $bagian)
                        <a href="#kelompok-{{ $gi }}" data-chip="{{ $gi }}" data-audit-tone="{{ $warnaKelompok[$gi % count($warnaKelompok)] }}" class="inline-flex min-h-9 shrink-0 items-center gap-1.5 rounded-lg border border-line bg-white px-3 text-xs font-semibold text-muted transition active:scale-95">
                            <span>{{ $bagian['nama'] }}</span>
                            <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-bold text-slate-600" data-chip-hitung>0/{{ count($bagian['poin']) }}</span>
                        </a>
                    @endforeach
                </nav>
            </div>

            @php
                $nomorPoin = 0;
            @endphp
            @foreach($kelompok as $gi => $bagian)
                <section id="kelompok-{{ $gi }}" data-audit-tone="{{ $warnaKelompok[$gi % count($warnaKelompok)] }}" class="card audit-group scroll-mt-40 overflow-hidden border-t-4 border-t-line transition-colors lg:scroll-mt-4" data-audit-group data-bobot="{{ $bagian['bobot'] }}">
                    <header class="flex items-start gap-3 bg-pill px-4 py-4 sm:px-5">
                        <span data-group-number class="grid h-11 w-11 shrink-0 place-items-center rounded-xl text-base font-bold text-white">{{ $bagian['kode'] }}</span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <h2 class="text-lg font-bold leading-tight text-ink">{{ $bagian['nama'] }}</h2>
                                <span class="badge bg-white text-muted ring-1 ring-line">Bobot {{ number_format($bagian['bobot'] * 100, 0) }}%</span>
                            </div>
                            <p class="mt-1 text-[13px] leading-5 text-muted">{{ $bagian['deskripsi'] }}</p>
                            <p data-group-focus class="mt-1.5 inline-flex gap-1.5 rounded-lg bg-accent-50 px-2.5 py-1 text-xs leading-5">
                                <x-icon name="pin" class="mt-0.5 h-3.5 w-3.5 shrink-0"/>
                                <span><strong class="font-semibold">Fokus area:</strong> {{ $bagian['fokus'] }}</span>
                            </p>
                        </div>
                        <div class="shrink-0 text-right">
                            <span class="block text-[11px] text-muted">Terisi</span>
                            <span class="text-sm font-bold text-ink" data-grup-hitung>0/{{ count($bagian['poin']) }}</span>
                        </div>
                    </header>

                    <div class="divide-y divide-line">
                        @foreach($bagian['poin'] as $butir)
                            @php
                                $nilaiPoin = old('nilai.'.$nomorPoin, $nilaiTersimpan[$butir['kode']] ?? null);
                            @endphp
                            <fieldset class="grid gap-3 border-l-4 border-l-transparent p-4 transition-colors data-terisi:border-l-brand sm:grid-cols-[minmax(0,1fr)_minmax(18rem,22rem)] sm:items-start sm:gap-5 sm:px-5" data-audit-item data-masuk-rumus="{{ ($butir['masuk_rumus'] ?? true) ? '1' : '0' }}">
                                <legend class="sr-only">Nilai {{ $butir['kode'] }}: {{ $butir['judul'] }}</legend>
                                <div class="flex items-start gap-2.5">
                                    <span data-point-code class="shrink-0 rounded-lg bg-brand-50 px-2 py-1 text-xs font-bold">{{ $butir['kode'] }}</span>
                                    <div class="min-w-0">
                                        <h3 class="pt-0.5 text-[15px] font-semibold leading-snug text-ink">{{ $butir['judul'] }}</h3>
                                    </div>
                                </div>
                                <div>
                                    <div class="grid grid-cols-6 gap-1.5 sm:gap-2">
                                        @foreach($skala as $angka => $keterangan)
                                            <label class="skor-{{ (int) $angka }} skor-pilih cursor-pointer">
                                                <input
                                                    class="peer sr-only"
                                                    type="radio"
                                                    name="nilai[{{ $nomorPoin }}]"
                                                    value="{{ $angka }}"
                                                    title="{{ $keterangan }}"
                                                    data-keterangan="{{ $keterangan }}"
                                                    aria-label="{{ $butir['kode'] }} nilai {{ $angka }}: {{ $keterangan }}"
                                                    @checked((string) $nilaiPoin === (string) $angka)
                                                    required
                                                >
                                                <span class="skor-tile grid h-12 place-items-center rounded-xl border border-line bg-white text-base font-bold text-muted shadow-sm transition duration-150 hover:border-brand/50 active:scale-95 peer-checked:-translate-y-0.5 peer-checked:shadow-md peer-focus-visible:ring-2 peer-focus-visible:ring-brand/40">{{ $angka }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                    <p class="mt-2 min-h-5 text-xs leading-5 text-muted" data-caption aria-live="polite">Ketuk angka 0–5 untuk menilai</p>
                                </div>
                            </fieldset>
                            @php
                                $nomorPoin++;
                            @endphp
                        @endforeach
                    </div>

                    <div class="h-1.5 bg-slate-100"><div class="h-full w-0 transition-all duration-300" data-group-progress-bar></div></div>
                    <div class="flex items-center justify-between gap-3 border-t border-line bg-pill px-4 py-3 text-xs text-muted sm:px-5">
                        <span>Total nilai kelompok × bobot {{ number_format($bagian['bobot'] * 100, 0) }}%</span>
                        <span>Nilai kelompok: <strong data-nilai-kelompok data-group-score data-rumus-tooltip="" aria-describedby="audit-rumus-tooltip" tabindex="0" class="cursor-pointer text-base underline decoration-dotted underline-offset-4" aria-label="Arahkan kursor untuk melihat rumus nilai kelompok">0</strong></span>
                    </div>
                </section>
            @endforeach

            {{-- Bilah total dan simpan (layar kecil) --}}
            <section class="card sticky bottom-3 z-10 flex items-center justify-between gap-3 border-t-4 border-t-brand p-3.5 shadow-lg lg:hidden">
                <div class="min-w-0">
                    <div class="text-sm font-bold text-ink">Total audit: <span data-total-audit>0.00</span> / {{ $parameterMaksimum }}</div>
                    <p class="mt-0.5 text-xs text-muted">Persentase: <strong data-persentase-audit>0.00%</strong></p>
                </div>
                <button class="btn-primary min-h-12 shrink-0 bg-blue-600 px-5 hover:bg-blue-700"><x-icon name="check"/> Simpan hasil audit</button>
            </section>
        </div>

        {{-- Ringkasan skor (layar lebar) --}}
        <aside class="hidden lg:sticky lg:top-4 lg:block">
            <div class="card overflow-hidden border-t-4 border-t-brand lg:max-h-[calc(100dvh-2rem)] lg:overflow-y-auto">
                <div class="p-5">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-muted">Skor audit</p>
                    <div class="mt-3 flex items-center gap-4">
                        <div class="relative h-24 w-24 shrink-0">
                            <svg viewBox="0 0 88 88" class="h-full w-full -rotate-90" aria-hidden="true">
                                <circle cx="44" cy="44" r="36" fill="none" stroke-width="8" class="stroke-line"/>
                                <circle cx="44" cy="44" r="36" fill="none" stroke-width="8" stroke-linecap="round" class="stroke-brand transition-[stroke-dasharray] duration-500" style="stroke-dasharray: 0 226.19" data-gauge-ring/>
                            </svg>
                            <div class="absolute inset-0 grid place-items-center text-center"><span class="text-lg font-extrabold text-ink" data-gauge-persen>0%</span></div>
                        </div>
                        <div class="min-w-0">
                            <div class="text-2xl font-extrabold leading-none text-ink"><span data-ringkas-total>0.00</span></div>
                            <div class="mt-1 text-xs text-muted">dari {{ $parameterMaksimum }} poin</div>
                            <div class="mt-2 text-xs text-muted">Persentase <strong class="text-ink" data-ringkas-persen>0.00%</strong></div>
                        </div>
                    </div>
                    <div class="mt-4">
                        <div class="flex items-center justify-between text-xs text-muted"><span><strong class="text-ink" data-terisi-count>0</strong> / {{ $jumlahPoin }} butir terisi</span></div>
                        <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-line"><div class="h-full w-0 rounded-full bg-brand transition-all duration-500" data-progress-bar></div></div>
                    </div>
                </div>
                <ul class="divide-y divide-line border-t border-line">
                    @foreach($kelompok as $gi => $bagian)
                        <li>
                            <a href="#kelompok-{{ $gi }}" data-ringkas-row="{{ $gi }}" data-audit-tone="{{ $warnaKelompok[$gi % count($warnaKelompok)] }}" class="block px-5 py-2.5 transition hover:bg-slate-50">
                                <div class="flex items-center justify-between gap-3 text-sm">
                                    <span class="flex min-w-0 items-center gap-2"><span data-summary-badge class="grid h-6 w-6 shrink-0 place-items-center rounded-md text-[11px] font-bold">{{ $bagian['kode'] }}</span><span class="truncate font-medium text-ink">{{ $bagian['nama'] }}</span></span>
                                    <span class="shrink-0 text-xs text-muted"><span data-ringkas-hitung>0/{{ count($bagian['poin']) }}</span> · <strong class="text-ink" data-ringkas-nilai>0.00</strong></span>
                                </div>
                                <div class="mt-1.5 h-1 overflow-hidden rounded-full bg-line"><div class="h-full w-0 rounded-full transition-all duration-500" data-ringkas-bar></div></div>
                            </a>
                        </li>
                    @endforeach
                </ul>
                <div class="space-y-2 border-t border-line p-4">
                    <button type="button" data-lompat-kosong class="inline-flex min-h-11 w-full items-center justify-center gap-1.5 rounded-xl bg-accent-50 px-3 text-sm font-semibold text-accent-ink transition hover:bg-accent/20 disabled:opacity-50">
                        <span data-lompat-label>Butir belum diisi</span>
                    </button>
                    <button class="btn-primary min-h-12 w-full bg-blue-600 hover:bg-blue-700"><x-icon name="check"/> Simpan hasil audit</button>
                </div>
            </div>
        </aside>
    </form>

    {{-- ===== Riwayat ===== --}}
    @if($riwayat->isNotEmpty())
        @php
            $warnaBulan = [
                1 => 'bg-rose-50 border-rose-400',
                2 => 'bg-orange-50 border-orange-400',
                3 => 'bg-amber-50 border-amber-400',
                4 => 'bg-lime-50 border-lime-400',
                5 => 'bg-green-50 border-green-400',
                6 => 'bg-emerald-50 border-emerald-400',
                7 => 'bg-teal-50 border-teal-400',
                8 => 'bg-cyan-50 border-cyan-400',
                9 => 'bg-sky-50 border-sky-400',
                10 => 'bg-blue-50 border-blue-400',
                11 => 'bg-violet-50 border-violet-400',
                12 => 'bg-fuchsia-50 border-fuchsia-400',
            ];
            $baris = $riwayat->map(function ($itemRiwayat) use ($kelompok, $parameterMaksimum, $warnaBulan) {
                $rincianRumus = [];
                foreach ($kelompok as $kelompokRumus) {
                    $subtotalRumus = 0;
                    foreach ($kelompokRumus['poin'] as $poinRumus) {
                        if (($poinRumus['masuk_rumus'] ?? true) === false) {
                            continue;
                        }

                        $nilaiPoinRumus = (int) ($itemRiwayat->nilai[$poinRumus['kode']] ?? 0);
                        $subtotalRumus += $nilaiPoinRumus;
                    }

                    $rincianRumus[] = [
                        'nama' => $kelompokRumus['nama'],
                        'subtotal' => $subtotalRumus,
                        'bobot' => $kelompokRumus['bobot'],
                        'kontribusi' => $subtotalRumus * $kelompokRumus['bobot'],
                    ];
                }
                $persentaseRumus = ((float) $itemRiwayat->hasil_total / $parameterMaksimum) * 100;
                $rincianRumusTooltip = collect($rincianRumus)
                    ->map(fn (array $rincian): string => $rincian['nama'].': '.$rincian['subtotal'].' x '.number_format($rincian['bobot'] * 100, 0).'% = '.number_format($rincian['kontribusi'], 2))
                    ->join("\n");

                return [
                    'item' => $itemRiwayat,
                    'warna' => $warnaBulan[(int) $itemRiwayat->bulan] ?? 'bg-white border-slate-300',
                    'persentase' => $persentaseRumus,
                    'rumus' => 'Perhitungan total:'."\n".$rincianRumusTooltip."\nTotal: ".number_format((float) $itemRiwayat->hasil_total, 2),
                    'rumusPersentase' => 'Persentase: '.number_format((float) $itemRiwayat->hasil_total, 2).' / '.$parameterMaksimum.' x 100 = '.number_format($persentaseRumus, 2).'%',
                ];
            });
        @endphp
        <section class="mt-8">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-violet-50 text-violet-600"><x-icon name="list" class="h-5 w-5"/></span>
                <div>
                    <h2 class="text-lg font-bold leading-tight text-ink sm:text-xl">Riwayat audit {{ $area->nama }}</h2>
                    <p class="text-sm text-muted">Maksimal 12 penilaian terakhir.</p>
                </div>
                </div>
                @if($routeExportName)
                    <a href="{{ route($routeExportName, ['tahun' => $tahun]) }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-brand px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:opacity-90">
                        <x-icon name="download" class="h-4 w-4" />
                        Export Excel {{ $tahun }}
                    </a>
                @endif
            </div>

            {{-- Kartu (layar kecil) --}}
            <div class="mt-4 space-y-3 md:hidden">
                @foreach($baris as $b)
                    @php $r = $b['item']; @endphp
                    <article class="overflow-hidden rounded-2xl border-l-4 p-4 shadow-sm ring-1 ring-line {{ $b['warna'] }}">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="truncate text-base font-bold text-ink">{{ $r->lokasi->nama }}</h3>
                                <p class="text-sm text-muted">{{ $bulanList[$r->bulan] }} {{ $r->tahun }} · Minggu {{ $r->minggu }}</p>
                            </div>
                            <div class="flex shrink-0 items-center gap-2">
                                <a href="{{ route($routeIndexName, ['lokasi_id' => $r->lokasi_id, 'bulan' => $r->bulan, 'tahun' => $r->tahun, 'minggu' => $r->minggu]) }}" class="inline-flex min-h-11 items-center rounded-xl bg-white px-4 text-sm font-semibold text-brand shadow-sm ring-1 ring-line">Buka</a>
                                <form method="POST" action="{{ route($routeDeleteName, ['audit' => $r->id]) }}" onsubmit="return confirm('Yakin ingin menghapus hasil audit ini? Tindakan ini tidak dapat dibatalkan.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-danger min-h-11 px-3">Hapus</button>
                                </form>
                            </div>
                        </div>
                        <div class="mt-3 grid grid-cols-2 gap-2">
                            <div class="rounded-xl bg-white/80 px-3 py-2">
                                <div class="text-[11px] text-muted">Total</div>
                                <span data-rumus-tooltip="{{ $b['rumus'] }}" aria-describedby="audit-rumus-tooltip" tabindex="0" class="cursor-pointer whitespace-nowrap text-base font-bold text-brand underline decoration-dotted underline-offset-4" aria-label="Total {{ number_format((float) $r->hasil_total, 2) }} dari {{ $parameterMaksimum }}. Ketuk untuk melihat rincian nilai.">{{ number_format((float) $r->hasil_total, 2) }} / {{ $parameterMaksimum }}</span>
                            </div>
                            <div class="rounded-xl bg-white/80 px-3 py-2">
                                <div class="text-[11px] text-muted">Persentase</div>
                                <span data-rumus-tooltip="{{ $b['rumusPersentase'] }}" aria-describedby="audit-rumus-tooltip" tabindex="0" class="cursor-pointer whitespace-nowrap text-base font-bold text-brand underline decoration-dotted underline-offset-4" aria-label="Persentase {{ number_format($b['persentase'], 2) }} persen. Ketuk untuk melihat rumus persentase.">{{ number_format($b['persentase'], 2) }}%</span>
                            </div>
                        </div>
                        <p class="mt-2.5 text-xs text-muted">Dinilai oleh {{ $r->mandor->name }}</p>
                    </article>
                @endforeach
            </div>

            {{-- Tabel (layar sedang ke atas) --}}
            <div class="card mt-4 hidden overflow-hidden md:block">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[640px] text-left text-sm">
                        <thead class="bg-pill text-xs text-muted">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Lokasi</th>
                                <th class="px-4 py-3 font-semibold">Bulan</th>
                                <th class="px-4 py-3 font-semibold">Minggu</th>
                                <th class="px-4 py-3 font-semibold">Total</th>
                                <th class="px-4 py-3 font-semibold">Persentase</th>
                                <th class="px-4 py-3 font-semibold">Dinilai oleh</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach($baris as $b)
                                @php $r = $b['item']; @endphp
                                <tr class="{{ $b['warna'] }}">
                                    <td class="border-l-4 px-4 py-3 font-medium {{ $b['warna'] }}">{{ $r->lokasi->nama }}</td>
                                    <td class="px-4 py-3">{{ $bulanList[$r->bulan] }} {{ $r->tahun }}</td>
                                    <td class="px-4 py-3">{{ $r->minggu }}</td>
                                    <td class="px-4 py-3">
                                        <span data-rumus-tooltip="{{ $b['rumus'] }}" aria-describedby="audit-rumus-tooltip" tabindex="0" class="cursor-pointer whitespace-nowrap font-medium text-brand underline decoration-dotted underline-offset-4" aria-label="Total {{ number_format((float) $r->hasil_total, 2) }} dari {{ $parameterMaksimum }}. Arahkan kursor untuk melihat rincian nilai.">{{ number_format((float) $r->hasil_total, 2) }} / {{ $parameterMaksimum }}</span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span data-rumus-tooltip="{{ $b['rumusPersentase'] }}" aria-describedby="audit-rumus-tooltip" tabindex="0" class="cursor-pointer whitespace-nowrap font-medium text-brand underline decoration-dotted underline-offset-4" aria-label="Persentase {{ number_format($b['persentase'], 2) }} persen. Arahkan kursor untuk melihat rumus persentase.">{{ number_format($b['persentase'], 2) }}%</span>
                                    </td>
                                    <td class="px-4 py-3">{{ $r->mandor->name }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="inline-flex items-center gap-3">
                                            <a href="{{ route($routeIndexName, ['lokasi_id' => $r->lokasi_id, 'bulan' => $r->bulan, 'tahun' => $r->tahun, 'minggu' => $r->minggu]) }}" class="text-sm font-semibold text-brand hover:underline">Buka</a>
                                            <form method="POST" action="{{ route($routeDeleteName, ['audit' => $r->id]) }}" onsubmit="return confirm('Yakin ingin menghapus hasil audit ini? Tindakan ini tidak dapat dibatalkan.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-sm font-semibold text-red-700 hover:underline">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    @endif
@endif
<div id="audit-rumus-tooltip" role="tooltip" aria-hidden="true" class="pointer-events-none fixed left-0 top-0 z-[100] hidden max-h-[70vh] w-[min(28rem,calc(100vw-2rem))] overflow-y-auto whitespace-pre-line rounded-xl border border-line bg-white p-4 text-xs leading-5 text-ink shadow-xl"></div>
@endsection

@push('scripts')
<script>
(() => {
    // Panel lokasi & periode: terbuka otomatis di layar lebar, tertutup (ringkas) di HP
    const panel = document.querySelector('[data-periode-panel]');
    if (panel && window.matchMedia('(min-width: 640px)').matches) panel.open = true;

    const form = document.querySelector('[data-form-audit]');
    if (form) {
        const KELILING = 226.19;
        const TEKS_KOSONG = 'Ketuk angka 0–5 untuk menilai';
        const semuaButir = [...form.querySelectorAll('[data-audit-item]')];
        const semuaKelompok = [...form.querySelectorAll('[data-audit-group]')];

        // Perhitungan nilai (logika asli, tidak diubah)
        const hitung = () => {
            let total = 0;
            form.querySelectorAll('[data-audit-group]').forEach((kelompok) => {
                let subtotal = 0;
                kelompok.querySelectorAll('[data-audit-item]').forEach((butir) => {
                    const terpilih = butir.querySelector('input[type="radio"]:checked');
                    if (terpilih && butir.dataset.masukRumus !== '0') subtotal += Number(terpilih.value);
                });

                const nilaiKelompok = subtotal * Number(kelompok.dataset.bobot);
                const tampilanNilaiKelompok = kelompok.querySelector('[data-nilai-kelompok]');
                const bobotPersen = Number(kelompok.dataset.bobot) * 100;
                const namaKelompok = kelompok.querySelector('h2')?.textContent.trim() || 'Kelompok';
                tampilanNilaiKelompok.textContent = nilaiKelompok.toFixed(2);
                tampilanNilaiKelompok.dataset.rumusTooltip = namaKelompok + ': subtotal ' + subtotal + ' x ' + bobotPersen + '% = ' + nilaiKelompok.toFixed(2);
                total += nilaiKelompok;
            });

            const persentase = total / Number(form.dataset.parameterMaksimum) * 100;
            form.querySelector('[data-total-audit]').textContent = total.toFixed(2);
            form.querySelector('[data-persentase-audit]').textContent = persentase.toFixed(2) + '%';

            return { total, persentase };
        };

        // Tampilan pendamping: status butir, progres, ringkasan, dan jam skor
        const perbarui = () => {
            const { total, persentase } = hitung();
            let terisiSemua = 0;

            semuaButir.forEach((butir) => {
                const pilih = butir.querySelector('input[type="radio"]:checked');
                const caption = butir.querySelector('[data-caption]');
                if (pilih) {
                    butir.dataset.terisi = '';
                    caption.textContent = 'Nilai ' + pilih.value + ' · ' + pilih.dataset.keterangan;
                    caption.classList.add('font-medium', 'text-ink');
                    caption.classList.remove('text-muted');
                    terisiSemua++;
                } else {
                    delete butir.dataset.terisi;
                    caption.textContent = TEKS_KOSONG;
                    caption.classList.remove('font-medium', 'text-ink');
                    caption.classList.add('text-muted');
                }
            });

            semuaKelompok.forEach((kelompok, i) => {
                const jumlah = kelompok.querySelectorAll('[data-audit-item]').length;
                const isi = kelompok.querySelectorAll('[data-audit-item][data-terisi]').length;
                const teks = isi + '/' + jumlah;
                const lengkap = isi === jumlah;
                const progressKelompok = kelompok.querySelector('[data-group-progress-bar]');

                if (lengkap) kelompok.dataset.lengkap = ''; else delete kelompok.dataset.lengkap;
                kelompok.querySelector('[data-grup-hitung]').textContent = teks;
                progressKelompok.style.width = (jumlah ? isi / jumlah * 100 : 0) + '%';

                const chip = form.querySelector('[data-chip="' + i + '"]');
                if (chip) {
                    chip.querySelector('[data-chip-hitung]').textContent = teks;
                    if (lengkap) chip.dataset.lengkap = ''; else delete chip.dataset.lengkap;
                }

                const baris = form.querySelector('[data-ringkas-row="' + i + '"]');
                if (baris) {
                    baris.querySelector('[data-ringkas-hitung]').textContent = teks;
                    baris.querySelector('[data-ringkas-nilai]').textContent = kelompok.querySelector('[data-nilai-kelompok]').textContent;
                    baris.querySelector('[data-ringkas-bar]').style.width = (jumlah ? isi / jumlah * 100 : 0) + '%';
                }
            });

            const sisa = semuaButir.length - terisiSemua;
            form.querySelectorAll('[data-terisi-count]').forEach((el) => { el.textContent = terisiSemua; });
            form.querySelectorAll('[data-progress-bar]').forEach((el) => { el.style.width = (semuaButir.length ? terisiSemua / semuaButir.length * 100 : 0) + '%'; });
            form.querySelectorAll('[data-lompat-kosong]').forEach((tombol) => {
                tombol.disabled = sisa === 0;
                tombol.querySelector('[data-lompat-label]').textContent = sisa === 0 ? 'Semua butir terisi' : 'Butir belum diisi (' + sisa + ')';
            });

            form.querySelectorAll('[data-ringkas-total]').forEach((el) => { el.textContent = total.toFixed(2); });
            form.querySelectorAll('[data-ringkas-persen]').forEach((el) => { el.textContent = persentase.toFixed(2) + '%'; });
            form.querySelectorAll('[data-gauge-persen]').forEach((el) => { el.textContent = Math.round(persentase) + '%'; });
            form.querySelectorAll('[data-gauge-ring]').forEach((el) => {
                el.style.strokeDasharray = (Math.min(Math.max(persentase, 0), 100) / 100 * KELILING).toFixed(2) + ' ' + KELILING;
            });
        };

        form.querySelectorAll('input[type="radio"]').forEach((radio) => {
            radio.dataset.wasChecked = radio.checked ? 'true' : 'false';
        });

        form.addEventListener('click', (event) => {
            const target = event.target instanceof Element ? event.target : event.target.parentElement;
            const radio = target?.closest('input[type="radio"]')
                || target?.closest('label')?.querySelector('input[type="radio"]');

            if (!radio || radio.dataset.wasChecked !== 'true') return;

            setTimeout(() => {
                if (!radio.checked) return;

                radio.checked = false;
                radio.dispatchEvent(new Event('change', { bubbles: true }));
            }, 0);
        });

        form.addEventListener('change', (event) => {
            if (event.target.matches('input[type="radio"]')) {
                form.querySelectorAll('input[type="radio"]').forEach((radio) => {
                    if (radio.name === event.target.name) {
                        radio.dataset.wasChecked = radio.checked ? 'true' : 'false';
                    }
                });
            }

            event.target.closest('[data-audit-item]')?.classList.remove('bg-red-50');
            perbarui();
        });

        // Lompat ke butir pertama yang belum diisi
        form.querySelectorAll('[data-lompat-kosong]').forEach((tombol) => {
            tombol.addEventListener('click', () => {
                const kosong = semuaButir.find((butir) => !butir.querySelector('input[type="radio"]:checked'));
                if (!kosong) return;
                kosong.scrollIntoView({ behavior: 'smooth', block: 'center' });
                kosong.classList.add('bg-accent-50');
                setTimeout(() => kosong.classList.remove('bg-accent-50'), 1600);
            });
        });

        // Validasi bawaan browser tetap dipakai; butir yang belum diisi hanya diberi tanda
        form.addEventListener('invalid', (event) => {
            event.target.closest('[data-audit-item]')?.classList.add('bg-red-50');
        }, true);

        perbarui();
    }

    const tooltip = document.getElementById('audit-rumus-tooltip');
    const targets = [...document.querySelectorAll('[data-rumus-tooltip]')];
    if (!tooltip || targets.length === 0) return;

    document.body.appendChild(tooltip);
    let targetAktif = null;

    const sembunyikanTooltip = () => {
        tooltip.classList.add('hidden');
        tooltip.setAttribute('aria-hidden', 'true');
        targetAktif = null;
    };

    const tampilkanTooltip = (target) => {
        targetAktif = target;
        tooltip.textContent = target.dataset.rumusTooltip;
        tooltip.classList.remove('hidden');
        tooltip.setAttribute('aria-hidden', 'false');
        tooltip.style.left = '12px';
        tooltip.style.top = '12px';

        const targetRect = target.getBoundingClientRect();
        const tooltipRect = tooltip.getBoundingClientRect();
        const jarak = 12;
        const posisiKiri = Math.min(Math.max(jarak, targetRect.left), window.innerWidth - tooltipRect.width - jarak);
        const posisiAtas = targetRect.bottom + tooltipRect.height + jarak <= window.innerHeight
            ? targetRect.bottom + jarak
            : Math.max(jarak, targetRect.top - tooltipRect.height - jarak);

        tooltip.style.left = posisiKiri + 'px';
        tooltip.style.top = posisiAtas + 'px';
    };

    targets.forEach((target) => {
        target.addEventListener('mouseenter', () => tampilkanTooltip(target));
        target.addEventListener('mouseleave', sembunyikanTooltip);
        target.addEventListener('focus', () => tampilkanTooltip(target));
        target.addEventListener('blur', sembunyikanTooltip);
        target.addEventListener('click', () => {
            if (targetAktif === target) {
                sembunyikanTooltip();
            } else {
                tampilkanTooltip(target);
            }
        });
    });

    document.addEventListener('scroll', sembunyikanTooltip, { passive: true, capture: true });
    window.addEventListener('resize', sembunyikanTooltip);
    document.addEventListener('pointerdown', (event) => {
        if (!event.target.closest('[data-rumus-tooltip]')) {
            sembunyikanTooltip();
        }
    });
})();
</script>
@endpush
