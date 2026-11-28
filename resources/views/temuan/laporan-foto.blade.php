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
    $labelPeriode = $bagianPeriode === [] ? 'Semua periode' : implode(' · ', $bagianPeriode);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Hasil Sidak ({{ now()->format('d-m-Y') }})</title>
    <meta name="theme-color" content="#18833d">
    @include('partials.favicon')
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        .report-table { font-family: "Times New Roman", Times, serif; font-size: 11pt; }
        .report-photo { width: 100%; aspect-ratio: 4 / 3; object-fit: cover; }
        .report-photo-missing { display: grid; width: 100%; aspect-ratio: 4 / 3; place-items: center; padding: 8px; background: #f1f5f9; color: #64748b; text-align: center; }
        .report-logo { width: 52px; height: 52px; flex: none; object-fit: contain; }

        @media print {
            body { background: #fff !important; }
            header, footer, .no-print { display: none !important; }
            .report-main { width: 100% !important; max-width: none !important; padding: 0 !important; }
            .report-logo { width: 16mm; height: 16mm; }
            .report-table-wrap { overflow: visible !important; border: 0 !important; }
            .report-table { width: 100% !important; min-width: 0 !important; table-layout: fixed; border-collapse: collapse !important; }
            .report-table th, .report-table td { border: 1px solid #cbd5e1 !important; padding: 5px !important; font-family: "Times New Roman", Times, serif !important; font-size: 11pt !important; vertical-align: top; }
            .report-table th { background: #eaf3ec !important; color: #17231b !important; print-color-adjust: exact; }
            .report-table th:nth-child(1) { width: 4% !important; }
            .report-table th:nth-child(2) { width: 12% !important; }
            .report-table th:nth-child(3) { width: 15% !important; }
            .report-table th:nth-child(4) { width: 28% !important; }
            .report-table th:nth-child(5) { width: 29% !important; }
            .report-table th:nth-child(6) { width: 12% !important; }
            .report-table td:last-child .badge { display: inline-flex; max-width: 100%; white-space: normal !important; overflow-wrap: anywhere; font-family: "Times New Roman", Times, serif !important; font-size: 11pt !important; line-height: 1.25; }
            .report-photo-grid { display: block; }
            .report-photo-grid figure { margin-bottom: 3mm; break-inside: avoid; page-break-inside: avoid; }
            .report-photo { height: 48mm; max-height: none; aspect-ratio: auto; object-fit: contain; background: #f8fafc; }
            .report-photo-missing { height: 48mm; aspect-ratio: auto; }
            .report-row { break-inside: auto; page-break-inside: auto; }
            .report-note { font-size: 8pt !important; }
        }
    </style>
    @if($cetakSemua)
        <script>
            window.addEventListener('load', () => window.print());
        </script>
    @endif
</head>
<body class="min-h-screen bg-canvas text-ink antialiased">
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

        <section class="card p-5 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="flex min-w-0 items-center gap-3 border-l-4 border-brand pl-4 sm:gap-4">
                    <img src="{{ asset('images/logo-ggp.png') }}" alt="Logo GGP" class="report-logo">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-wider text-brand">Sidak Internal 5R - Estate PG1</p>
                        <h1 class="mt-1 text-2xl font-bold tracking-tight text-ink sm:text-3xl">Laporan Hasil Sidak</h1>
                        <p class="mt-1 text-sm text-muted">Bukti dokumentasi temuan inspeksi, informasi dari mandor, dokumentasi kondisi setelah perbaikan, serta rekam tindak lanjut atas setiap temuan.</p>
                    </div>
                </div>
                <div class="rounded-xl bg-brand-50 px-4 py-2 text-sm text-brand">
                    <span class="font-semibold">{{ $jumlahTemuan }}</span> temuan <span class="mx-1 text-brand/50">·</span> {{ $labelPeriode }}
                </div>
            </div>

            @if($errors->any())
                <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">{{ $errors->first() }}</div>
            @endif

            <form method="GET" action="{{ route('temuan.laporan-foto') }}" class="no-print mt-5 rounded-xl border border-line bg-pill p-4">
                <p class="mb-3 text-sm font-semibold">Pilih periode laporan</p>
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
                <p class="mt-2 text-xs text-muted">Filter tanggal, bulan, dan tahun dapat digabung. Jika dikosongkan, semua periode yang dapat Anda akses akan ditampilkan.</p>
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
            <table class="report-table min-w-[1100px] w-full border-collapse text-left text-xs">
                <thead class="bg-brand-50 text-ink">
                    <tr>
                        <th class="w-10 px-3 py-3 font-semibold">No.</th>
                        <th class="w-32 px-3 py-3 font-semibold">Tanggal / Tiket</th>
                        <th class="w-44 px-3 py-3 font-semibold">Area / Pelapor</th>
                        <th class="w-[27%] px-3 py-3 font-semibold">Foto saat sidak - keterangan mandor</th>
                        <th class="w-[29%] px-3 py-3 font-semibold">Foto setelah tindakan - catatan</th>
                        <th class="w-32 px-3 py-3 font-semibold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse($items as $nomor => $temuan)
                        <tr class="report-row align-top">
                            <td class="px-3 py-3 font-semibold">{{ $cetakSemua ? $loop->iteration : $items->firstItem() + $loop->index }}</td>
                            <td class="px-3 py-3">
                                <div class="font-semibold">{{ $temuan->tanggal_temuan->format('d/m/Y H:i') }}</div>
                                <div class="mt-1 text-muted">{{ $temuan->no_tiket }}</div>
                            </td>
                            <td class="px-3 py-3">
                                <div class="font-semibold">{{ $temuan->area?->nama ?? '-' }}</div>
                                <div>{{ $temuan->lokasi?->nama ?? 'Tanpa lokasi' }}</div>
                                <div class="mt-2 text-muted">Mandor: {{ $temuan->mandor?->name ?? '-' }}</div>
                                <div class="mt-1 text-muted">Kategori: {{ $temuan->kategori?->nama ?? '-' }}</div>
                            </td>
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
                                                <figcaption class="report-note mt-1 truncate text-[10px] text-muted">{{ $foto->uploader ?: ($temuan->mandor?->name ?? 'Mandor') }}</figcaption>
                                            </figure>
                                        @endforeach
                                    </div>
                                @else
                                    <p class="text-muted">Tidak ada foto saat sidak.</p>
                                @endif
                                <div class="report-note mt-2 rounded-lg bg-pill p-2">
                                    <strong>Keterangan mandor</strong>
                                    <p class="mt-1 whitespace-pre-line">{{ $temuan->deskripsi }}</p>
                                </div>
                            </td>
                            <td class="px-3 py-3">
                                @php($fotoSesudahAda = $temuan->fotoSesudah->isNotEmpty())
                                @php($catatanTindakLanjut = $temuan->tindakLanjut->filter(fn ($tindakLanjut) => filled($tindakLanjut->catatan)))
                                @if(! $fotoSesudahAda && $catatanTindakLanjut->isEmpty())
                                    <p class="font-semibold text-red-700">Belum ada tindakan.</p>
                                @else
                                @if($fotoSesudahAda)
                                    <div class="report-photo-grid grid grid-cols-2 gap-2">
                                        @foreach($temuan->fotoSesudah as $foto)
                                            <figure class="min-w-0">
                                                @if($foto->tersedia())
                                                    <img src="{{ $foto->url() }}" alt="Foto setelah tindakan {{ $temuan->no_tiket }}" class="report-photo rounded-lg border border-line" loading="{{ $cetakSemua ? 'eager' : 'lazy' }}">
                                                @else
                                                    <div class="report-photo-missing rounded-lg">Foto sudah dihapus sesuai masa simpan</div>
                                                @endif
                                                <figcaption class="report-note mt-1 truncate text-[10px] text-muted">{{ $foto->uploader ?: 'PIC' }}</figcaption>
                                            </figure>
                                        @endforeach
                                    </div>
                                @else
                                    <p class="text-red-700">Belum ada foto setelah tindakan.</p>
                                @endif

                                @forelse($catatanTindakLanjut as $tindakLanjut)
                                    <div class="report-note mt-2 rounded-lg bg-pill p-2">
                                        <div class="text-[10px] text-muted">{{ $tindakLanjut->created_at?->format('d/m/Y H:i') }} · {{ $tindakLanjut->pic?->nama ?? $tindakLanjut->user?->name ?? 'Pelaksana' }}</div>
                                        <p class="mt-1 whitespace-pre-line">{{ $tindakLanjut->catatan }}</p>
                                    </div>
                                @empty
                                    @if($fotoSesudahAda)
                                        <p class="report-note mt-2 text-red-700">Belum ada keterangan tindakan.</p>
                                    @endif
                                @endforelse
                                @endif
                            </td>
                            <td class="px-3 py-3"><span class="badge {{ $temuan->statusClass() }}">{{ $temuan->statusLabel() }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-sm text-muted">Tidak ada temuan pada periode yang dipilih.</td>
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
