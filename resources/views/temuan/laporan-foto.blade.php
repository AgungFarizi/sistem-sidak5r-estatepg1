@php
    $bagianPeriode = [];
    $tanggalTerpilih = null;
    if (! empty($filter['tanggal'])) {
        $tanggalTerpilih = \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $filter['tanggal']);
        $namaBulanTanggal = $bulanList[(int) $tanggalTerpilih->format('n')];
        $bagianPeriode[] = $tanggalTerpilih->format('d') . ' ' . $namaBulanTanggal . ' ' . $tanggalTerpilih->format('Y');
    }

    $bulanBerbedaDariTanggal = $tanggalTerpilih !== null
        && ! empty($filter['bulan'])
        && (int) $filter['bulan'] !== (int) $tanggalTerpilih->format('n');
    $tahunBerbedaDariTanggal = $tanggalTerpilih !== null
        && ! empty($filter['tahun'])
        && (int) $filter['tahun'] !== (int) $tanggalTerpilih->format('Y');

    if ($tanggalTerpilih === null) {
        $bagianRentang = [];
        if (! empty($filter['bulan'])) {
            $bagianRentang[] = $bulanList[(int) $filter['bulan']];
        }
        if (! empty($filter['tahun'])) {
            $bagianRentang[] = $filter['tahun'];
        }
        if ($bagianRentang !== []) {
            $bagianPeriode[] = implode(' ', $bagianRentang);
        }
    }

    if ($bulanBerbedaDariTanggal) {
        $bagianPeriode[] = 'Bulan ' . $bulanList[(int) $filter['bulan']];
    }
    if ($tahunBerbedaDariTanggal) {
        $bagianPeriode[] = 'Tahun ' . $filter['tahun'];
    }
    if (! empty($filter['klasifikasi'])) {
        $bagianPeriode[] = 'Klasifikasi ' . ucfirst($filter['klasifikasi']);
    }
    $labelPeriode = $bagianPeriode === [] ? 'Semua periode' : implode(' · ', $bagianPeriode);

    // Pilihan periode cepat (hanya mengisi parameter filter yang sudah ada)
    $sekarang = now();
    $bulanLalu = now()->subMonthNoOverflow();
    $tetapKlasifikasi = array_filter(['klasifikasi' => $filter['klasifikasi'] ?? null]);
    $presetPeriode = [
        'Hari ini' => ['tanggal' => $sekarang->format('Y-m-d')],
        'Kemarin' => ['tanggal' => $sekarang->copy()->subDay()->format('Y-m-d')],
        'Bulan ini' => ['bulan' => $sekarang->month, 'tahun' => $sekarang->year],
        'Bulan lalu' => ['bulan' => $bulanLalu->month, 'tahun' => $bulanLalu->year],
        'Tahun ini' => ['tahun' => $sekarang->year],
        'Semua periode' => [],
    ];
    $presetAktif = fn (array $p): bool => (string) ($filter['tanggal'] ?? '') === (string) ($p['tanggal'] ?? '')
        && (string) ($filter['bulan'] ?? '') === (string) ($p['bulan'] ?? '')
        && (string) ($filter['tahun'] ?? '') === (string) ($p['tahun'] ?? '');
    $adaFilterManual = ! empty($filter['tanggal']) || ! empty($filter['bulan']) || ! empty($filter['tahun']);
    $klasifikasiAktif = $filter['klasifikasi'] ?? '';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Hasil Sidak</title>
    <meta name="theme-color" content="#18833d">
    @include('partials.favicon')
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @page { size: A4 landscape; margin: 8mm; }
        .report-table { font-family: "Times New Roman", Times, serif; font-size: 11pt; text-align: center; }
        .report-photo { width: 100%; aspect-ratio: 4 / 3; object-fit: cover; }
        .report-photo-missing { display: grid; width: 100%; aspect-ratio: 4 / 3; place-items: center; padding: 8px; background: #f1f5f9; color: #64748b; text-align: center; }
        .report-logo { width: 28px; height: 28px; flex: none; object-fit: contain; }
        @media (min-width: 640px) { .report-logo { width: 40px; height: 40px; } }
        .report-logo-sidak { width: 36px; height: 36px; }
        @media (min-width: 640px) { .report-logo-sidak { width: 75px; height: 75px; } }
        .report-brand-header { display: grid; grid-template-columns: minmax(54px, .8fr) minmax(0, 2.4fr) minmax(64px, .8fr); align-items: center; gap: 8px; min-height: 60px; padding: 6px 12px; overflow: hidden; border-radius: 12px; background: #003f3b; color: #fff; }
        .report-brand-main { display: block; width: 100%; max-width: 100px; max-height: 38px; object-fit: contain; object-position: left center; }
        .report-brand-copy { min-width: 0; text-align: center; }
        .report-brand-copy p { color: rgba(255,255,255,.8); }
        .report-brand-copy h1 { color: #fff; }
        .report-brand-side { display: flex; align-items: center; justify-content: flex-end; gap: 2px; }
        .report-brand-pg-badge { display: grid; width: 32px; height: 32px; flex: none; place-items: center; overflow: hidden; border-radius: 50%; background: #ffd500; }
        .report-brand-pg { width: 25px; height: 25px; object-fit: contain; }
        .report-brand-5r { width: 70px; height: 70px; flex: none; object-fit: contain; }
        @media (max-width: 639px) {
            .report-main { padding: 16px 10px !important; }
            .report-actions { display: grid; grid-template-columns: 1fr; justify-items: stretch; gap: 8px; margin-bottom: 12px; }
            .report-actions > a { justify-content: center; }
            .report-brand-header { grid-template-columns: minmax(0, 1fr) auto; gap: 6px 8px; min-height: 0; padding: 9px 10px; }
            .report-brand-header > div:first-child { grid-column: 1; grid-row: 1; }
            .report-brand-main { max-width: 78px; max-height: 34px; }
            .report-brand-copy { grid-column: 1 / -1; grid-row: 2; padding: 2px 4px 1px; }
            .report-brand-copy h1 { margin-top: 3px; font-size: 12px; line-height: 1.25; text-wrap: balance; }
            .report-brand-side { grid-column: 2; grid-row: 1; }
            .report-brand-pg-badge { width: 30px; height: 30px; }
            .report-brand-pg { width: 23px; height: 23px; }
            .report-brand-5r { width: 38px; height: 38px; }
            .report-filter { margin-top: 12px; padding: 12px; }
            .report-table-wrap { margin-top: 12px; }
        }
        .report-description { display: -webkit-box; overflow: hidden; -webkit-box-orient: vertical; -webkit-line-clamp: 1; }
        .classification-badge { print-color-adjust: exact; -webkit-print-color-adjust: exact; }

        @media print {
            body { background: #fff !important; }
            header, footer, .no-print { display: none !important; }
            .report-main { width: 100% !important; max-width: none !important; padding: 0 !important; }
            .report-logo { width: 12mm; height: 12mm; }
            .report-logo-sidak { width: 90px; height: 90px; }
            .report-brand-header { min-height: 25mm; padding: 2mm 3mm; border-radius: 0; background: #003f3b !important; color: #fff !important; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            .report-brand-main { width: 22mm; max-width: none; max-height: 10mm; }
            .report-brand-copy p, .report-brand-copy h1 { color: #fff !important; }
            .report-brand-side { gap: 0.5mm; }
            .report-brand-pg-badge { width: 12mm; height: 12mm; background: #ffd500 !important; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            .report-brand-pg { width: 9mm; height: 9mm; }
            .report-brand-5r { width: 25mm; height: 25mm; }
            .report-table-wrap { overflow: visible !important; border: 0 !important; }
            .report-table { width: 100% !important; min-width: 0 !important; table-layout: fixed; border-collapse: collapse !important; }
            .report-table th, .report-table td { border: 1px solid #cbd5e1 !important; padding: 3px !important; font-family: "Times New Roman", Times, serif !important; font-size: 10pt !important; line-height: 1.2; text-align: center !important; vertical-align: top; }
            .report-table th { background: #dff0e4 !important; color: #17231b !important; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            .report-table th:nth-child(1) { width: 9% !important; }
            .report-table th:nth-child(2) { width: 17% !important; }
            .report-table th:nth-child(3) { width: 19% !important; }
            .report-table th:nth-child(4) { width: 15% !important; }
            .report-table th:nth-child(5) { width: 19% !important; }
            .report-table th:nth-child(6) { width: 10% !important; }
            .report-table th:nth-child(7) { width: 11% !important; }
            .report-table td:last-child .badge { display: inline-flex; max-width: 100%; white-space: normal !important; overflow-wrap: anywhere; font-family: "Times New Roman", Times, serif !important; font-size: 10pt !important; line-height: 1.2; }
            .report-photo-grid { display: block; }
            .report-photo-grid figure { margin-bottom: 1mm; break-inside: avoid; page-break-inside: avoid; }
            .report-photo { height: 52mm; max-height: none; aspect-ratio: auto; object-fit: contain; background: #f8fafc; }
            .report-photo-missing { height: 52mm; aspect-ratio: auto; }
            .report-row { break-inside: auto; page-break-inside: auto; }
            .report-note { font-size: 8pt !important; }
        }
    </style>

    {{-- Tampilan layar saja (tidak memengaruhi hasil cetak). Palet logo GGF: hijau #197B40 · oranye #FBA919 · biru #25AAE1 · putih --}}
    <style>
        @media screen {
            .rp-btn { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; min-height: 2.6rem; padding: .55rem 1.1rem; border-radius: .8rem;
                font-size: .875rem; font-weight: 700; line-height: 1.2; border: 1px solid transparent; cursor: pointer; text-decoration: none;
                transition: transform .15s ease, box-shadow .2s ease, background-color .2s ease, border-color .2s ease, color .2s ease; }
            .rp-btn:hover { transform: translateY(-1px); }
            .rp-btn:focus-visible { outline: 2px solid #25AAE1; outline-offset: 2px; }
            .rp-btn-warm { background: #FBA919; color: #3B2600; box-shadow: 0 8px 18px -8px rgba(251,169,25,.9); }
            .rp-btn-warm:hover { background: #F29A00; }
            .rp-btn-solid { background: #2563EB; color: #fff; box-shadow: 0 8px 18px -8px rgba(37,99,235,.5); }
            .rp-btn-solid:hover { background: #1D4ED8; }
            .rp-btn-line { background: #fff; color: #197B40; border-color: #CFE3D6; }
            .rp-btn-line:hover { background: #F2F8F4; border-color: #197B40; }
            .rp-back { display: inline-flex; align-items: center; gap: .4rem; border-radius: .7rem; padding: .45rem .8rem; font-size: .875rem; font-weight: 600; color: #4D6358; transition: background-color .2s ease, color .2s ease; }
            .rp-back:hover { background: #E6F3EA; color: #197B40; }

            .rp-filter { position: relative; overflow: hidden; border-radius: 1.25rem; border: 1px solid #E1EBE4; background: #fff; padding: 1.1rem;
                box-shadow: 0 1px 2px rgba(15,60,35,.04), 0 14px 34px -24px rgba(15,60,35,.4); }
            @media (min-width: 640px) { .rp-filter { padding: 1.4rem; } }
            .rp-filter::before { content: ""; position: absolute; inset: 0 0 auto 0; height: 3px; background: linear-gradient(90deg, #197B40 0%, #A6CE39 55%, #FBA919 100%); }
            .rp-title { display: flex; align-items: center; gap: .65rem; }
            .rp-ico { display: grid; place-items: center; width: 2.25rem; height: 2.25rem; flex: 0 0 auto; border-radius: .75rem; background: #E6F3EA; color: #197B40; }
            .rp-ico svg { width: 1.1rem; height: 1.1rem; }
            .rp-sub { margin-top: 1rem; margin-bottom: .45rem; font-size: .75rem; font-weight: 700; color: #4D6358; }

            .rp-chips { display: flex; gap: .5rem; overflow-x: auto; padding: .15rem .1rem .4rem; scrollbar-width: none; -webkit-overflow-scrolling: touch; }
            .rp-chips::-webkit-scrollbar { display: none; }
            .rp-chip { flex: 0 0 auto; display: inline-flex; align-items: center; border-radius: 999px; border: 1px solid #DCE8E0; background: #fff; padding: .45rem .95rem;
                font-size: .8125rem; font-weight: 600; color: #3F5148; white-space: nowrap; text-decoration: none; transition: all .2s ease; }
            .rp-chip:hover { border-color: #197B40; color: #197B40; transform: translateY(-1px); }
            .rp-chip.is-active { background: #197B40; border-color: #197B40; color: #fff; box-shadow: 0 6px 14px -8px rgba(25,123,64,.8); }
            .rp-chip:focus-visible { outline: 2px solid #25AAE1; outline-offset: 2px; }

            .rp-seg { display: inline-grid; grid-auto-flow: column; grid-auto-columns: 1fr; width: 100%; max-width: 24rem; padding: .25rem; gap: .25rem; border-radius: .95rem; background: #EEF4F0; }
            .rp-seg label { cursor: pointer; }
            .rp-seg span { display: block; text-align: center; border-radius: .7rem; padding: .5rem .6rem; font-size: .8125rem; font-weight: 600; color: #4D6358; transition: all .2s ease; }
            .rp-seg input:checked + span { background: #fff; color: #197B40; box-shadow: 0 2px 8px -2px rgba(15,60,35,.25); }
            .rp-seg input:focus-visible + span { outline: 2px solid #25AAE1; outline-offset: 1px; }

            .rp-manual { margin-top: 1rem; border: 1px solid #E5EDE8; border-radius: 1rem; background: #FAFCFB; }
            .rp-manual summary { display: flex; align-items: center; justify-content: space-between; gap: .5rem; padding: .75rem .95rem; font-size: .85rem; font-weight: 700; color: #26382F; cursor: pointer; list-style: none; }
            .rp-manual summary::-webkit-details-marker { display: none; }
            .rp-manual summary svg { width: 1rem; height: 1rem; color: #197B40; transition: transform .25s ease; }
            .rp-manual[open] summary svg { transform: rotate(180deg); }
            .rp-manual summary:focus-visible { outline: 2px solid #25AAE1; outline-offset: -2px; border-radius: 1rem; }
            .rp-manual-body { padding: 0 .95rem .95rem; animation: rp-fade .3s ease; }
            @keyframes rp-fade { from { opacity: 0; transform: translateY(-4px); } to { opacity: 1; transform: none; } }
            .rp-filter input.input, .rp-filter select.input { border-radius: .75rem; transition: border-color .2s ease, box-shadow .2s ease; }
            .rp-filter input.input:focus, .rp-filter select.input:focus { border-color: #197B40; box-shadow: 0 0 0 3px rgba(37,170,225,.22); outline: none; }

            .rp-summary { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .6rem; border-radius: 1rem; border: 1px solid #E1EBE4; background: #F4FAF6; padding: .7rem 1rem; }
            .rp-summary small { display: block; font-size: .7rem; font-weight: 600; color: #6C8176; }
            .rp-summary strong { font-size: .9rem; color: #146534; }
            .rp-count { display: inline-flex; align-items: center; gap: .4rem; border-radius: 999px; background: #fff; border: 1px solid #CFE3D6; padding: .3rem .8rem; font-size: .8rem; font-weight: 700; color: #197B40; }
            .rp-count::before { content: ""; width: .45rem; height: .45rem; border-radius: 50%; background: #FBA919; }

            .report-table-wrap { border-radius: 1.1rem; border-color: #E1EBE4; box-shadow: 0 1px 2px rgba(15,60,35,.04), 0 14px 34px -26px rgba(15,60,35,.4); }
            .report-row { transition: background-color .15s ease; }
            .report-row:hover { background: #F7FBF8; }
            .report-photo { cursor: zoom-in; transition: transform .25s ease, box-shadow .25s ease; }
            .report-photo:hover { transform: scale(1.03); box-shadow: 0 10px 22px -10px rgba(15,60,35,.5); }
            .rp-badge-int { background: #E1F4FC; color: #0B7DAF; }
            .rp-badge-eks { background: #FEF1D9; color: #B36B00; }

            .rp-scroll-hint { display: flex; align-items: center; gap: .4rem; margin-top: .6rem; font-size: .75rem; color: #6C8176; }
            @media (min-width: 1340px) { .rp-scroll-hint { display: none; } }

            .rp-empty svg { margin: 0 auto; width: 5.5rem; height: 5.5rem; }

            .rp-lightbox { position: fixed; inset: 0; z-index: 90; display: grid; place-items: center; padding: 1rem; background: rgba(8,40,22,.82);
                backdrop-filter: blur(4px); -webkit-backdrop-filter: blur(4px); cursor: zoom-out; animation: rp-fade-in .2s ease; }
            .rp-lightbox img { max-width: min(96vw, 1100px); max-height: 88vh; border-radius: 1rem; box-shadow: 0 30px 60px -20px rgba(0,0,0,.6); background: #fff; animation: rp-zoom .25s cubic-bezier(.22,1,.36,1); }
            .rp-lightbox button { position: absolute; top: 1rem; right: 1rem; display: grid; place-items: center; width: 2.6rem; height: 2.6rem; border-radius: 50%; border: 0; background: #fff; color: #146534; font-size: 1.4rem; line-height: 1; cursor: pointer; }
            @keyframes rp-fade-in { from { opacity: 0; } to { opacity: 1; } }
            @keyframes rp-zoom { from { opacity: 0; transform: scale(.94); } to { opacity: 1; transform: none; } }

            @media (prefers-reduced-motion: reduce) {
                .rp-manual-body, .rp-lightbox, .rp-lightbox img { animation: none; }
                .rp-btn, .rp-chip, .report-photo { transition: none; }
            }
        }
    </style>
    @if($cetakSemua)
        <script>
            window.addEventListener('load', () => window.print());
            window.addEventListener('afterprint', () => {
                document.querySelector('[data-export-notice]')?.classList.remove('hidden');
            });
        </script>
    @endif
</head>
<body class="min-h-screen bg-canvas text-ink antialiased">
    @if($cetakSemua)
        <div class="flash-notifications no-print" aria-live="polite">
            <section data-export-notice class="flash-toast hidden" role="status">
                <span class="flash-toast__icon"><x-icon name="check" class="h-5 w-5"/></span>
                <div class="flash-toast__body">
                    <div class="flash-toast__title">Proses cetak selesai</div>
                    <p class="flash-toast__message">Periksa folder Unduhan untuk memastikan laporan PDF sudah tersimpan.</p>
                </div>
                <button type="button" class="flash-toast__close" aria-label="Tutup notifikasi" onclick="this.closest('[data-export-notice]').remove()">
                    <x-icon name="x" class="h-4 w-4"/>
                </button>
            </section>
        </div>
    @endif
    @include('partials.header')

    <main class="report-main mx-auto w-full max-w-[1400px] px-4 py-6 sm:px-8 lg:px-16">
        <div class="report-actions no-print mb-5 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('temuan.index') }}" class="rp-back">
                <x-icon name="arrow-left"/> Kembali ke daftar temuan
            </a>
            <a href="{{ route('temuan.laporan-foto', array_merge($filter, ['cetak' => 1])) }}" target="_blank" rel="noopener" class="rp-btn rp-btn-warm">
                <x-icon name="download"/> Cetak / Simpan PDF
            </a>
        </div>

        <section class="report-brand-header">
            <div class="min-w-0">
                <img src="{{ asset('images/logo.png') }}" alt="Logo GGF" class="report-brand-main">
            </div>
            <div class="report-brand-copy">
                <p class="text-[8px] font-semibold uppercase tracking-wider sm:text-[9px]">Sidak Internal 5R - Estate PG1</p>
                <h1 class="mt-1 text-[11px] font-extrabold leading-tight tracking-tight sm:text-lg">REPORT HASIL TEMUAN SIDAK INTERNAL 5R PG 1</h1>
            </div>
            <div class="report-brand-side">
                <span class="report-brand-pg-badge"><img src="{{ asset('images/logopg1.png') }}" alt="Logo PG1" class="report-brand-pg"></span>
                <img src="{{ asset('images/logo-sidak5r.png') }}" alt="Logo Sidak 5R" class="report-brand-5r">
            </div>
        </section>

        @if($errors->any())
            <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">{{ $errors->first() }}</div>
        @endif

        <form method="GET" action="{{ route('temuan.laporan-foto') }}" class="report-filter rp-filter no-print mt-5" data-laporan-filter>
            <div class="rp-title">
                <span class="rp-ico" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M8 3v4M16 3v4M3 10h18"/></svg></span>
                <div>
                    <p class="text-sm font-bold leading-tight">Pilih periode laporan</p>
                    <p class="text-xs text-muted">Pilih cara tercepat di bawah, atau atur tanggal secara manual.</p>
                </div>
            </div>

            <p class="rp-sub">Periode cepat</p>
            <div class="rp-chips" role="group" aria-label="Periode cepat">
                @foreach($presetPeriode as $namaPreset => $paramPreset)
                    <a href="{{ route('temuan.laporan-foto', array_merge($tetapKlasifikasi, $paramPreset)) }}" class="rp-chip {{ $presetAktif($paramPreset) ? 'is-active' : '' }}" @if($presetAktif($paramPreset)) aria-current="true" @endif>{{ $namaPreset }}</a>
                @endforeach
            </div>

            <p class="rp-sub">Klasifikasi temuan</p>
            <div class="rp-seg" role="radiogroup" aria-label="Klasifikasi temuan">
                <label><input type="radio" name="klasifikasi" value="" class="sr-only" @checked($klasifikasiAktif === '')><span>Semua</span></label>
                <label><input type="radio" name="klasifikasi" value="internal" class="sr-only" @checked($klasifikasiAktif === 'internal')><span>Internal</span></label>
                <label><input type="radio" name="klasifikasi" value="eksternal" class="sr-only" @checked($klasifikasiAktif === 'eksternal')><span>Eksternal</span></label>
            </div>

            <details class="rp-manual" @if($adaFilterManual) open @endif>
                <summary>
                    Atur tanggal, bulan, atau tahun secara manual
                    <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 8l5 5 5-5"/></svg>
                </summary>
                <div class="rp-manual-body">
                    <div class="grid gap-3 sm:grid-cols-3">
                        <div>
                            <label for="filter-tanggal" class="label">Tanggal tertentu</label>
                            <input id="filter-tanggal" type="date" name="tanggal" value="{{ $filter['tanggal'] ?? '' }}" class="input">
                        </div>
                        <div>
                            <label for="filter-bulan" class="label">Bulan</label>
                            <select id="filter-bulan" name="bulan" class="input">
                                <option value="">Semua bulan</option>
                                @foreach($bulanList as $nomorBulan => $namaBulan)
                                    <option value="{{ $nomorBulan }}" @selected((int) ($filter['bulan'] ?? 0) === $nomorBulan)>{{ $namaBulan }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="filter-tahun" class="label">Tahun</label>
                            <input id="filter-tahun" type="number" name="tahun" min="2000" max="2100" value="{{ $filter['tahun'] ?? '' }}" class="input" placeholder="Contoh: {{ now()->year }}">
                        </div>
                    </div>
                    <p class="mt-2 text-xs text-muted">Filter tanggal, bulan, tahun, dan klasifikasi dapat digabung. Jika dikosongkan, semua temuan yang dapat Anda akses akan ditampilkan.</p>
                </div>
            </details>

            <div class="mt-4 flex flex-wrap gap-2">
                <button class="rp-btn rp-btn-solid"><x-icon name="check"/> Tampilkan laporan</button>
                <a href="{{ route('temuan.laporan-foto') }}" class="rp-btn rp-btn-line">Atur ulang</a>
            </div>
        </form>

        <div class="rp-summary no-print mt-4">
            <div>
                <small>Periode laporan</small>
                <strong>{{ $labelPeriode }}</strong>
            </div>
            @if(! $cetakSemua && $items->total() > 0)
                <span class="rp-count">{{ $items->firstItem() }}–{{ $items->lastItem() }} dari {{ $items->total() }} temuan</span>
            @endif
        </div>

        <p class="rp-scroll-hint no-print">
            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M15 8l4 4-4 4M9 8l-4 4 4 4"/></svg>
            Geser ke samping untuk melihat seluruh kolom. Ketuk foto untuk memperbesar.
        </p>

        <div class="report-table-wrap mt-3 overflow-x-auto rounded-xl border border-line bg-white">
            <table class="report-table min-w-[1300px] w-full border-collapse text-center text-xs">
                <thead class="bg-[#dff0e4] text-ink">
                    <tr>
                        <th class="w-[10%] px-3 py-3 font-semibold">Tanggal</th>
                        <th class="w-[18%] px-3 py-3 font-semibold">Keterangan Auditor</th>
                        <th class="w-[16%] px-3 py-3 font-semibold">Foto Temuan</th>
                        <th class="w-[20%] px-3 py-3 font-semibold">Keterangan PIC</th>
                        <th class="w-[16%] px-3 py-3 font-semibold">Foto Perbaikan</th>
                        <th class="w-[10%] px-3 py-3 font-semibold">Klasifikasi</th>
                        <th class="w-[10%] px-3 py-3 font-semibold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse($items as $temuan)
                        <tr class="report-row align-top">
                            <td class="px-3 py-3">
                                <div class="font-semibold">{{ $temuan->tanggal_temuan->format('d/m/Y H:i') }}</div>
                            </td>
                            <td class="px-3 py-3 whitespace-pre-line">{{ $temuan->deskripsi }}</td>
                            <td class="px-3 py-3">
                                @if($temuan->fotoSebelum->isNotEmpty())
                                    <div class="report-photo-grid grid grid-cols-2 gap-2">
                                        @foreach($temuan->fotoSebelum as $foto)
                                            <figure class="min-w-0">
                                                @if($foto->tersedia())
                                                    <img src="{{ $foto->url() }}" alt="Foto saat sidak {{ $temuan->no_tiket }}" class="report-photo rounded-lg border border-line" loading="{{ $cetakSemua ? 'eager' : 'lazy' }}">
                                                @else
                                                    <div class="report-photo-missing rounded-lg">Foto sudah dihapus sesuai masa simpan</div>
                                                @endif
                                            </figure>
                                        @endforeach
                                    </div>
                                @else
                                    <p class="text-muted">Tidak ada foto temuan.</p>
                                @endif
                            </td>
                            <td class="px-3 py-3">
                                @php($catatanTindakLanjut = $temuan->tindakLanjut->filter(fn ($tindakLanjut) => filled($tindakLanjut->catatan)))
                                @forelse($catatanTindakLanjut as $tindakLanjut)
                                    <p class="whitespace-pre-line">{{ $tindakLanjut->catatan }}</p>
                                @empty
                                    <p class="text-muted">Belum ada keterangan perbaikan dari PIC.</p>
                                @endforelse
                            </td>
                            <td class="px-3 py-3">
                                @if($temuan->fotoSesudah->isNotEmpty())
                                    <div class="report-photo-grid grid grid-cols-2 gap-2">
                                        @foreach($temuan->fotoSesudah as $foto)
                                            <figure class="min-w-0">
                                                @if($foto->tersedia())
                                                    <img src="{{ $foto->url() }}" alt="Foto perbaikan {{ $temuan->no_tiket }}" class="report-photo rounded-lg border border-line" loading="{{ $cetakSemua ? 'eager' : 'lazy' }}">
                                                @else
                                                    <div class="report-photo-missing rounded-lg">Foto sudah dihapus sesuai masa simpan</div>
                                                @endif
                                            </figure>
                                        @endforeach
                                    </div>
                                @else
                                    <p class="text-muted">Belum ada foto perbaikan.</p>
                                @endif
                            </td>
                            <td class="px-3 py-3">
                                <span class="badge classification-badge {{ $temuan->eksternal ? 'rp-badge-eks' : 'rp-badge-int' }}">
                                    {{ $temuan->eksternal ? 'Eksternal' : 'Internal' }}
                                </span>
                            </td>
                            <td class="px-3 py-3"><span class="badge {{ $temuan->statusClass() }}">{{ $temuan->statusLabel() }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-sm text-muted">
                                <div class="rp-empty">
                                    <svg viewBox="0 0 120 120" fill="none" aria-hidden="true">
                                        <rect x="26" y="18" width="58" height="76" rx="9" fill="#fff" stroke="#197B40" stroke-width="3"/>
                                        <rect x="42" y="12" width="26" height="12" rx="5" fill="#A6CE39" stroke="#197B40" stroke-width="3"/>
                                        <path d="M38 44h34M38 58h24M38 72h18" stroke="#CFE3D6" stroke-width="4" stroke-linecap="round"/>
                                        <circle cx="82" cy="80" r="17" fill="#fff" stroke="#FBA919" stroke-width="4"/>
                                        <path d="m94 92 12 12" stroke="#FBA919" stroke-width="5" stroke-linecap="round"/>
                                    </svg>
                                    <p class="mt-3 font-semibold text-ink">Tidak ada temuan pada periode yang dipilih.</p>
                                    <a href="{{ route('temuan.laporan-foto') }}" class="rp-btn rp-btn-line no-print mt-3">Tampilkan semua periode</a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if(! $cetakSemua && $items->hasPages())
            <div class="no-print mt-5">{{ $items->links() }}</div>
        @endif
    </main>

    <footer class="border-t border-line bg-white py-4 text-center text-xs text-muted">© 2026 Sidak Internal 5R - Estate PG1 v1.1</footer>

    <script>
        (() => {
            // Ganti klasifikasi langsung memperbarui laporan (nilai tanggal/bulan/tahun ikut terkirim)
            const form = document.querySelector('[data-laporan-filter]');
            form?.querySelectorAll('input[name="klasifikasi"]').forEach((radio) => {
                radio.addEventListener('change', () => form.requestSubmit());
            });

            // Klik foto untuk memperbesar (tidak aktif saat cetak)
            let lightbox = null;
            const tutup = () => { lightbox?.remove(); lightbox = null; };
            document.addEventListener('click', (e) => {
                const img = e.target.closest('img.report-photo');
                if (!img) return;
                tutup();
                lightbox = document.createElement('div');
                lightbox.className = 'rp-lightbox no-print';
                lightbox.setAttribute('role', 'dialog');
                lightbox.setAttribute('aria-label', 'Pratinjau foto');
                const besar = document.createElement('img');
                besar.src = img.currentSrc || img.src;
                besar.alt = img.alt;
                const tombol = document.createElement('button');
                tombol.type = 'button';
                tombol.setAttribute('aria-label', 'Tutup pratinjau');
                tombol.textContent = '×';
                lightbox.append(besar, tombol);
                lightbox.addEventListener('click', tutup);
                document.body.appendChild(lightbox);
            });
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape') tutup(); });
        })();
    </script>
</body>
</html>
