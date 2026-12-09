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
        .report-description { display: -webkit-box; overflow: hidden; -webkit-box-orient: vertical; -webkit-line-clamp: 1; }
        .classification-badge { print-color-adjust: exact; -webkit-print-color-adjust: exact; }

        @media print {
            body { background: #fff !important; }
            header, footer, .no-print { display: none !important; }
            .report-main { width: 100% !important; max-width: none !important; padding: 0 !important; }
            .report-logo { width: 12mm; height: 12mm; }
            .report-logo-sidak { width: 75px; height: 75px; }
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
        <div class="no-print mb-5 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('temuan.index') }}" class="inline-flex items-center gap-1 text-sm text-muted hover:text-ink">
                <x-icon name="arrow-left"/> Kembali ke daftar temuan
            </a>
            <a href="{{ route('temuan.laporan-foto', array_merge($filter, ['cetak' => 1])) }}" target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#FA3518] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#e02f16] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-300">
                <x-icon name="download"/> Cetak / Simpan PDF
            </a>
        </div>

        <section class="card px-3 py-2 sm:px-4 sm:py-2.5">
            <div class="grid grid-cols-[auto_minmax(0,1fr)_auto] items-center gap-x-2 gap-y-1 sm:grid-cols-[minmax(0,1fr)_minmax(0,2fr)_minmax(0,1fr)] sm:gap-2">
                <div class="col-start-1 row-start-1 flex items-center gap-1 border-l-4 border-brand pl-1.5 sm:gap-2 sm:pl-2">
                    <img src="{{ asset('images/logo-ggp.png') }}" alt="Logo GGP" class="report-logo">
                    <img src="{{ asset('images/logopg1.png') }}" alt="Logo PG1" class="report-logo">
                </div>
                <div class="col-span-3 col-start-1 row-start-2 min-w-0 text-center sm:col-span-1 sm:col-start-2 sm:row-start-1">
                    <p class="text-[9px] font-semibold uppercase tracking-wider text-brand">Sidak Internal 5R - Estate PG1</p>
                    <h1 class="mt-0.5 text-lg font-bold leading-tight tracking-tight text-ink sm:text-xl">REPORT HASIL TEMUAN SIDAK INTERNAL 5R PG 1</h1>
                </div>
                <div class="col-start-3 row-start-1 flex justify-end">
                    <img src="{{ asset('images/logo-sidak5r.png') }}" alt="Logo Sidak 5R" class="report-logo report-logo-sidak">
                </div>
            </div>

            @if($errors->any())
                <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">{{ $errors->first() }}</div>
            @endif

            <form method="GET" action="{{ route('temuan.laporan-foto') }}" class="no-print mt-5 rounded-xl border border-line bg-pill p-4">
                <p class="mb-3 text-sm font-semibold">Pilih periode laporan</p>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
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
                    <div>
                        <label for="filter-klasifikasi" class="label">Klasifikasi temuan</label>
                        <select id="filter-klasifikasi" name="klasifikasi" class="input">
                            <option value="">Internal dan eksternal</option>
                            <option value="internal" @selected(($filter['klasifikasi'] ?? '') === 'internal')>Internal</option>
                            <option value="eksternal" @selected(($filter['klasifikasi'] ?? '') === 'eksternal')>Eksternal</option>
                        </select>
                    </div>
                </div>
                <p class="mt-2 text-xs text-muted">Filter tanggal, bulan, tahun, dan klasifikasi dapat digabung. Jika dikosongkan, semua temuan yang dapat Anda akses akan ditampilkan.</p>
                <div class="mt-4 flex flex-wrap gap-2">
                    <button class="btn-primary bg-blue-600 hover:bg-blue-700"><x-icon name="check"/> Tampilkan laporan</button>
                    <a href="{{ route('temuan.laporan-foto') }}" class="btn-outline">Atur ulang</a>
                </div>
            </form>
        </section>

        @if(! $cetakSemua && $items->total() > 0)
            <p class="no-print mt-3 text-sm text-muted">Menampilkan {{ $items->firstItem() }}–{{ $items->lastItem() }} dari {{ $items->total() }} temuan.</p>
        @endif

        <div class="report-table-wrap mt-5 overflow-x-auto rounded-xl border border-line bg-white">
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
                                <span class="badge classification-badge {{ $temuan->eksternal ? 'bg-violet-50 text-violet-700' : 'bg-sky-50 text-sky-700' }}">
                                    {{ $temuan->eksternal ? 'Eksternal' : 'Internal' }}
                                </span>
                            </td>
                            <td class="px-3 py-3"><span class="badge {{ $temuan->statusClass() }}">{{ $temuan->statusLabel() }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-sm text-muted">Tidak ada temuan pada periode yang dipilih.</td>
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
</body>
</html>
