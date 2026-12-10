@extends('layouts.app')
@section('title', 'Progres Sidak 5R')
@section('content')
@php
    $u = auth()->user();
    $fmt = fn (?float $v, int $d = 2): string => $v === null ? '-' : number_format($v, $d, ',', '').'%';
    $fmtDelta = function (?float $v): string {
        if ($v === null) {
            return 'Data awal';
        }
        $prefix = $v > 0 ? '+' : '';

        return $prefix.number_format($v, 2, ',', '').'%';
    };
    $badgeArah = fn (string $arah): string => match ($arah) {
        'naik' => 'bg-[#E6F3EA] text-[#197B40] ring-1 ring-inset ring-[#BFDFCB]',
        'turun' => 'bg-[#FEF1D9] text-[#B36B00] ring-1 ring-inset ring-[#FBD38A]',
        'tetap' => 'bg-[#F7F9D3] text-[#6B7200] ring-1 ring-inset ring-[#E4E98A]',
        'baru' => 'bg-[#E1F4FC] text-[#0B7DAF] ring-1 ring-inset ring-[#A9DDF3]',
        default => 'bg-gray-100 text-gray-600 ring-1 ring-inset ring-gray-200',
    };
    $labelArah = fn (string $arah): string => match ($arah) {
        'naik' => 'Naik',
        'turun' => 'Turun',
        'tetap' => 'Tetap',
        'baru' => 'Awal',
        default => 'Belum ada',
    };
    $simbolArah = fn (string $arah): string => match ($arah) {
        'naik' => '▲',
        'turun' => '▼',
        'tetap' => '●',
        default => '◆',
    };

    $ringkas = $data['ringkas'];
    $adaData = $ringkas['jumlah_audit'] > 0;
    $areaAktif = $data['area_terpilih'];
    $adaFilterAktif = collect(['area_id', 'lokasi_id', 'bulan', 'minggu'])->contains(fn (string $k): bool => request()->filled($k))
        || (request()->filled('tahun') && (int) request('tahun') !== now()->year);

    $namaAreaAudit = strtolower(trim((string) $u->area?->nama));
    $routeAudit = str_starts_with($namaAreaAudit, 'dipping')
        ? 'audit.dipping.index'
        : (str_starts_with($namaAreaAudit, 'office')
            ? 'audit.office.index'
            : (str_starts_with($namaAreaAudit, 'field support')
                ? 'audit.field-support.index'
                : (str_starts_with($namaAreaAudit, 'workshop') ? 'audit.workshop.index' : 'audit.index')));
@endphp

<style>
    /* ===== Palet logo GGF: hijau #197B40, oranye #FBA919, hijau muda #A6CE39, kuning #D7DF21, biru #25AAE1, putih ===== */
    .pg-hero { background:
        radial-gradient(46rem 20rem at 100% -10%, rgba(251,169,25,.34), transparent 60%),
        radial-gradient(40rem 18rem at -10% 125%, rgba(37,170,225,.34), transparent 60%),
        linear-gradient(135deg, #0D4727 0%, #197B40 62%, #2A9553 100%); }
    .pg-kpi-grid { background: rgba(255,255,255,.18); }
    .pg-kpi { background: rgba(7,48,26,.60); transition: background-color .25s ease; }
    .pg-kpi:hover { background: rgba(7,48,26,.44); }
    .pg-apply-btn { background: #2563EB; color: #fff; }
    .pg-apply-btn:hover { background: #1D4ED8; }

    .pg-heading { position: relative; padding-left: .9rem; }
    .pg-heading::before { content: ""; position: absolute; left: 0; top: .2rem; bottom: .2rem; width: 4px; border-radius: 4px;
        background: linear-gradient(180deg, #197B40, #FBA919); }

    .chart-stage { border-radius: 1rem; background: linear-gradient(180deg, #F5FAF6 0%, #FFFFFF 70%); box-shadow: inset 0 0 0 1px rgba(25,123,64,.10); padding: .5rem; }
    .chart-stage svg { overflow: visible; }

    /* Animasi grafik: batang/lilin tumbuh dari dasar secara berurutan */
    .chart-stage.is-armed svg :is(rect, line, path, circle, polyline):not([data-candle]) { opacity: 0; }
    .chart-stage.is-playing svg :is(rect, line, path, circle, polyline):not([data-candle]) {
        transform-box: fill-box; transform-origin: 50% 100%;
        animation: chart-grow .75s cubic-bezier(.22, 1, .36, 1) backwards;
        animation-delay: calc(var(--i, 0) * 26ms);
    }
    .chart-stage.is-playing svg text { animation: chart-fade .6s ease-out backwards; animation-delay: .15s; }
    @keyframes chart-grow { from { opacity: 0; transform: scaleY(.12); } to { opacity: 1; transform: scaleY(1); } }
    @keyframes chart-fade { from { opacity: 0; } to { opacity: 1; } }

    .bar-track { height: .375rem; border-radius: 999px; background: #E3F0E7; overflow: hidden; }
    .bar-fill { height: 100%; border-radius: 999px; background: linear-gradient(90deg, #A6CE39, #197B40);
        transform-origin: left center; animation: bar-in .9s cubic-bezier(.22, 1, .36, 1) backwards; }
    @keyframes bar-in { from { transform: scaleX(0); } to { transform: scaleX(1); } }

    .pg-card { transition: box-shadow .25s ease, border-color .25s ease; }
    .pg-card:hover { border-color: #A6CE39; box-shadow: 0 10px 30px -14px rgba(25,123,64,.38); }

    .replay-btn { display: inline-flex; align-items: center; gap: .375rem; border-radius: .75rem; border: 1px solid #CDE4D5;
        background: #fff; padding: .4rem .75rem; font-size: .75rem; font-weight: 600; color: #197B40; transition: all .2s ease; }
    .replay-btn:hover { background: #F1F8F3; border-color: #197B40; color: #12602F; }
    .replay-btn:focus-visible { outline: 2px solid #25AAE1; outline-offset: 2px; }
    .replay-btn svg { transition: transform .5s ease; }
    .replay-btn:hover svg { transform: rotate(-180deg); }

    #candle-tooltip { background: #0C3F20; color: #EDF7F0; border-color: rgba(255,255,255,.10); }
    #candle-tooltip:not(.hidden) { animation: tt-in .14s ease-out; }
    @keyframes tt-in { from { opacity: 0; transform: translateY(4px) scale(.98); } to { opacity: 1; transform: none; } }

    .pg-table tbody tr { transition: background-color .15s ease; }
    .pg-table tbody tr:hover { background: #F1F8F3; }
    .pg-table thead th { position: sticky; top: 0; z-index: 1; }

    @media (prefers-reduced-motion: reduce) {
        .chart-stage.is-armed svg :is(rect, line, path, circle, polyline):not([data-candle]) { opacity: 1; }
        .chart-stage.is-playing svg *, .bar-fill, #candle-tooltip:not(.hidden) { animation: none !important; }
        .pg-kpi, .pg-card { transition: none; }
    }
</style>

<div class="w-full min-w-0 max-w-none">
{{-- ===== Banner Hero & Ringkasan ===== --}}
<section class="pg-hero rise relative isolate w-full min-w-0 overflow-hidden rounded-3xl p-5 text-white shadow-lg shadow-green-900/20 sm:p-7">
    <div class="relative z-10 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div class="max-w-2xl">
            <p class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-[#E8F0B5] ring-1 ring-inset ring-white/15 backdrop-blur">
                <x-icon name="trend" class="h-3.5 w-3.5"/> {{ $data['label_periode'] }}
            </p>
            <h1 class="mt-3 text-2xl font-bold tracking-tight sm:text-3xl">Progres Audit Internal 5R</h1>
            <p class="mt-1.5 text-sm leading-relaxed text-green-50/80 sm:text-base">
                Pantau perkembangan persentase nilai audit sidak internal 5R
                @if($areaAktif)
                    untuk area <strong class="text-white">{{ $areaAktif->nama }}</strong>{{ $data['lokasi_terpilih'] ? ' · lokasi '.$data['lokasi_terpilih']->nama : '' }}.
                @else
                    di seluruh area yang Anda pantau.
                @endif
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3.5 py-2 text-xs font-semibold text-white ring-1 ring-inset ring-white/15 backdrop-blur">
                <x-icon name="user" class="h-3.5 w-3.5 text-[#A6CE39]"/> {{ $u->role_label }}
            </span>
            @if($u->isRole('mandor'))
                <a href="{{ route($routeAudit) }}" class="btn-accent min-h-10 rounded-xl px-4 py-2 text-sm shadow-xs">
                    <x-icon name="star" class="h-4 w-4"/> Input Audit
                </a>
            @endif
        </div>
    </div>

    {{-- Pita ringkasan: satu bidang terhubung, bukan kartu terpisah --}}
    <div class="pg-kpi-grid relative z-10 mt-6 grid grid-cols-1 gap-px overflow-hidden rounded-2xl ring-1 ring-white/10 sm:grid-cols-2 lg:grid-cols-4">
        <div class="pg-kpi p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-medium text-green-50/80">Rata-rata progres</span>
                <x-icon name="trend" class="h-4 w-4 text-[#A6CE39]"/>
            </div>
            <div class="mt-2 text-3xl font-extrabold leading-none tabular-nums sm:text-4xl"
                 @if($ringkas['rata_persentase'] !== null) data-count="{{ $ringkas['rata_persentase'] }}" data-decimals="2" data-suffix="%" @endif>{{ $fmt($ringkas['rata_persentase']) }}</div>
            <div class="mt-2 text-xs leading-snug text-green-100/70">Rata-rata persentase audit pada filter aktif</div>
        </div>

        <div class="pg-kpi p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-medium text-green-50/80">Periode terakhir</span>
                <x-icon name="clock" class="h-4 w-4 text-[#7FD0F0]"/>
            </div>
            <div class="mt-2 flex flex-wrap items-baseline gap-2">
                <span class="text-3xl font-extrabold leading-none tabular-nums sm:text-4xl"
                      @if($ringkas['terakhir_persentase'] !== null) data-count="{{ $ringkas['terakhir_persentase'] }}" data-decimals="2" data-suffix="%" @endif>{{ $fmt($ringkas['terakhir_persentase']) }}</span>
                @if($ringkas['terakhir_persentase'] !== null)
                    <span class="badge {{ $badgeArah($ringkas['terakhir_arah']) }}">{{ $fmtDelta($ringkas['terakhir_selisih']) }}</span>
                @endif
            </div>
            <div class="mt-2 truncate text-xs text-green-100/70">{{ $ringkas['terakhir_periode'] ?? 'Belum ada data minggu terisi' }}</div>
        </div>

        @if(! $areaAktif && $data['area_tertinggi'])
            <div class="pg-kpi p-4 sm:p-5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-green-50/80">Area tertinggi</span>
                    <x-icon name="star" class="h-4 w-4 text-[#FBA919]"/>
                </div>
                <div class="mt-2 truncate text-2xl font-extrabold leading-tight sm:text-3xl">{{ $data['area_tertinggi']['nama'] }}</div>
                <div class="mt-2 text-xs text-green-100/70">Rata-rata {{ $fmt($data['area_tertinggi']['rata']) }}</div>
            </div>
        @else
            <div class="pg-kpi p-4 sm:p-5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-green-50/80">Rentang nilai</span>
                    <x-icon name="star" class="h-4 w-4 text-[#FBA919]"/>
                </div>
                <div class="mt-2 text-2xl font-extrabold leading-tight tabular-nums sm:text-3xl">
                    {{ $fmt($ringkas['terendah'], 1) }} – {{ $fmt($ringkas['tertinggi'], 1) }}
                </div>
                <div class="mt-2 text-xs text-green-100/70">Persentase terendah hingga tertinggi</div>
            </div>
        @endif

        <div class="pg-kpi p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-medium text-green-50/80">Data audit terinput</span>
                <x-icon name="list" class="h-4 w-4 text-[#7FD0F0]"/>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold leading-none tabular-nums sm:text-4xl" data-count="{{ $ringkas['jumlah_audit'] }}" data-decimals="0">{{ $ringkas['jumlah_audit'] }}</span>
                <span class="text-xs text-green-100/70">penilaian lokasi</span>
            </div>
            <div class="mt-2 text-xs text-green-100/70">{{ $ringkas['jumlah_minggu_terisi'] }} minggu memiliki data</div>
        </div>
    </div>
</section>

{{-- ===== Filter ===== --}}
<form method="GET" action="{{ route('progres.index') }}" class="card mt-5 w-full min-w-0 p-4 sm:p-5" data-progres-filter>
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6 lg:items-end">
        @if($u->isRole('admin', 'kabag'))
            <div>
                <label class="label" for="filter-area">Area</label>
                <select id="filter-area" name="area_id" class="input" data-filter-area>
                    <option value="">Semua area</option>
                    @foreach($data['pilih_area'] as $a)
                        <option value="{{ $a->id }}" @selected($data['area_terpilih']?->id === $a->id)>{{ $a->nama }}</option>
                    @endforeach
                </select>
            </div>
        @else
            <div>
                <span class="label">Area Anda</span>
                <div class="input flex items-center bg-pill font-semibold text-ink">
                    {{ $areaAktif?->nama ?? 'Belum ditetapkan' }}
                </div>
            </div>
        @endif

        <div>
            <label class="label" for="filter-lokasi">Lokasi</label>
            <select id="filter-lokasi" name="lokasi_id" class="input" data-filter-lokasi @disabled($data['lokasi_pilihan']->isEmpty())>
                <option value="">{{ $data['lokasi_pilihan']->isEmpty() ? 'Semua lokasi (pilih area dulu)' : 'Semua lokasi' }}</option>
                @foreach($data['lokasi_pilihan'] as $lok)
                    <option value="{{ $lok->id }}" @selected($data['lokasi_terpilih']?->id === $lok->id)>{{ $lok->nama }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="label" for="filter-tahun">Tahun</label>
            <select id="filter-tahun" name="tahun" class="input">
                @foreach($data['tahun_list'] as $th)
                    <option value="{{ $th }}" @selected($data['tahun'] === $th)>{{ $th }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="label" for="filter-bulan">Bulan</label>
            <select id="filter-bulan" name="bulan" class="input">
                <option value="">Semua bulan</option>
                @foreach($data['bulan_list'] as $no => $namaBulan)
                    <option value="{{ $no }}" @selected($data['bulan'] === $no)>{{ $namaBulan }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="label" for="filter-minggu">Minggu</label>
            <select id="filter-minggu" name="minggu" class="input">
                <option value="">Semua minggu</option>
                <option value="1" @selected($data['minggu'] === 1)>Minggu 1</option>
                <option value="2" @selected($data['minggu'] === 2)>Minggu 2</option>
            </select>
        </div>

        <div class="flex gap-2">
            <button type="submit" class="btn-primary pg-apply-btn flex-1">Terapkan</button>
            @if($adaFilterAktif)
                <a href="{{ route('progres.index') }}" class="btn-outline" title="Atur ulang filter">Reset</a>
            @endif
        </div>
    </div>
</form>

@if($data['pilih_area']->isEmpty())
    <div class="card mt-6 p-10 text-center">
        <span class="mx-auto grid h-12 w-12 place-items-center rounded-xl bg-[#E6F3EA] text-[#197B40]"><x-icon name="inbox" class="h-6 w-6"/></span>
        <p class="mt-3 font-semibold">Belum ada area yang ditugaskan ke akun Anda</p>
        <p class="mt-1 text-sm text-muted">Hubungi Admin untuk memasangkan area agar progres audit dapat ditampilkan.</p>
    </div>
@elseif(! $adaData)
    <div class="card mt-6 p-10 text-center">
        <span class="mx-auto grid h-12 w-12 place-items-center rounded-xl bg-[#E6F3EA] text-[#197B40]"><x-icon name="inbox" class="h-6 w-6"/></span>
        <p class="mt-3 font-semibold">Belum ada nilai persentase audit pada periode ini</p>
        <p class="mt-1 text-sm text-muted">Data progres berasal dari nilai persentase yang diinput melalui menu <strong>Audit</strong>. Coba ubah filter tahun, bulan, atau area.</p>
        @if($u->isRole('mandor'))
            <a href="{{ route($routeAudit) }}" class="btn-primary mt-4"><x-icon name="star"/> Buka Menu Audit</a>
        @endif
    </div>
@else
    {{-- ===== Grafik Progress Utama ===== --}}
    <section class="card mt-5 w-full min-w-0 p-4 sm:mt-6 sm:p-6" data-chart-section>
        <div class="flex flex-col items-start gap-3 sm:flex-row sm:flex-wrap sm:justify-between">
            <div class="w-full min-w-0 sm:flex-1">
                <h2 class="pg-heading text-base font-bold text-ink sm:text-xl">
                    Grafik Progres — {{ $areaAktif ? $areaAktif->nama : 'Gabungan Semua Area' }}{{ $data['lokasi_terpilih'] ? ' ('.$data['lokasi_terpilih']->nama.')' : '' }}
                </h2>
                <p class="mt-1 pl-[.9rem] text-xs leading-relaxed text-muted sm:text-sm">
                    Grafik menunjukkan perubahan rata-rata persentase dari minggu sebelumnya (<strong class="text-ink">Open → Close</strong>); sumbu vertikal menunjukkan rentang nilai tertinggi dan terendah antar lokasi/area. Arahkan kursor atau ketuk lilin untuk rincian.
                </p>
            </div>
            <div class="flex w-full flex-wrap items-center gap-x-3 gap-y-2 sm:w-auto">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-2 rounded-xl border border-line bg-pill px-3 py-2 text-xs font-semibold text-muted">
                    <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-sm bg-[#197B40]"></span> Naik</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-sm bg-[#FBA919]"></span> Turun</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-sm bg-[#D7DF21]"></span> Tetap</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-sm bg-[#25AAE1]"></span> Awal</span>
                </div>
                <button type="button" class="replay-btn" data-replay title="Putar ulang animasi grafik">
                    <svg viewBox="0 0 24 24" class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 4v5h5"/></svg>
                    Putar ulang
                </button>
            </div>
        </div>

        <div class="chart-stage mt-3 min-w-0 sm:mt-4">
            <x-candlestick-chart
                :lilin="$data['lilin_utama']"
                :tinggi="310"
                :judul="'Grafik bagan lilin '.($areaAktif ? $areaAktif->nama : 'semua area').' '.$data['label_periode']"
            />
        </div>
    </section>

    {{-- ===== Progres Setiap Area (Admin & Kabag saat "Semua area") ===== --}}
    @if($data['progres_per_area']->isNotEmpty())
        <section class="mt-6 w-full min-w-0 sm:mt-8">
            <div>
                <h2 class="pg-heading text-lg font-bold leading-tight sm:text-xl">Progres Bagan Lilin per Area</h2>
                <p class="pl-[.9rem] text-sm text-muted">Perbandingan perkembangan persentase sidak mingguan untuk setiap area.</p>
            </div>

            <div class="mt-4 grid gap-4 lg:grid-cols-2">
                @foreach($data['progres_per_area'] as $item)
                    @php
                        $areaItem = $item['area'];
                        $ringArea = $item['ringkas'];
                    @endphp
                    <article class="card pg-card flex min-w-0 flex-col justify-between p-3 sm:p-5">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-base font-bold text-ink sm:text-lg">{{ $areaItem->nama }}</h3>
                                    @if($ringArea['terakhir_persentase'] !== null)
                                        <span class="badge {{ $badgeArah($ringArea['terakhir_arah']) }}">
                                            {{ $labelArah($ringArea['terakhir_arah']) }} · {{ $fmtDelta($ringArea['terakhir_selisih']) }}
                                        </span>
                                    @endif
                                </div>
                                <p class="mt-0.5 text-xs text-muted">
                                    Terbaru: <strong class="text-ink">{{ $fmt($ringArea['terakhir_persentase']) }}</strong>
                                    · Rata-rata: <strong class="text-ink">{{ $fmt($ringArea['rata_persentase']) }}</strong>
                                    · {{ $ringArea['jumlah_audit'] }} input
                                </p>
                            </div>
                            <a href="{{ route('progres.index', array_filter(['area_id' => $areaItem->id, 'tahun' => $data['tahun'], 'bulan' => $data['bulan'], 'minggu' => $data['minggu']], fn ($v) => $v !== null && $v !== '')) }}"
                               class="btn-outline px-3 py-1.5 text-xs">
                                Fokus area <x-icon name="arrow-right" class="h-3.5 w-3.5"/>
                            </a>
                        </div>

                        <div class="chart-stage mt-3">
                            <x-candlestick-chart
                                :lilin="$item['lilin']"
                                :tinggi="205"
                                :kompak="true"
                                :judul="'Bagan lilin '.$areaItem->nama.' '.$data['label_periode']"
                            />
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ===== Progres per Lokasi (saat 1 Area aktif) ===== --}}
    @if($data['progres_per_lokasi']->isNotEmpty())
        <section class="mt-6 w-full min-w-0 sm:mt-8">
            <div>
                <h2 class="pg-heading text-lg font-bold leading-tight sm:text-xl">Progres per Lokasi — {{ $areaAktif->nama }}</h2>
                <p class="pl-[.9rem] text-sm text-muted">Pergerakan nilai persentase audit mingguan tiap lokasi di dalam area {{ $areaAktif->nama }}.</p>
            </div>

            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($data['progres_per_lokasi'] as $lokItem)
                    @php
                        $lok = $lokItem['lokasi'];
                        $ringLok = $lokItem['ringkas'];
                    @endphp
                    <article class="card pg-card flex min-w-0 flex-col justify-between p-3 sm:p-4">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h3 class="truncate text-base font-bold text-ink">{{ $lok->nama }}</h3>
                                <p class="mt-0.5 text-xs text-muted">
                                    Terbaru: <strong class="text-ink">{{ $fmt($ringLok['terakhir_persentase']) }}</strong>
                                    · Rata-rata: <strong class="text-ink">{{ $fmt($ringLok['rata_persentase']) }}</strong>
                                </p>
                            </div>
                            <span class="badge {{ $badgeArah($ringLok['terakhir_arah']) }}">
                                {{ $fmtDelta($ringLok['terakhir_selisih']) }}
                            </span>
                        </div>

                        <div class="chart-stage mt-3">
                            <x-candlestick-chart
                                :lilin="$lokItem['lilin']"
                                :tinggi="190"
                                :kompak="true"
                                :judul="'Bagan lilin lokasi '.$lok->nama.' '.$data['label_periode']"
                            />
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ===== Tabel Rincian Audit Mingguan ===== --}}
    <section class="mt-6 w-full min-w-0 sm:mt-8">
        <div>
            <h2 class="pg-heading text-lg font-bold leading-tight sm:text-xl">Rincian Nilai Persentase Audit</h2>
            <p class="pl-[.9rem] text-sm text-muted">Daftar hasil audit tersimpan sesuai filter aktif beserta perubahan dari minggu sebelumnya.</p>
        </div>

        <div class="card mt-4 overflow-hidden">
            <div class="max-h-[32rem] overflow-auto">
                <table class="pg-table w-full min-w-[48rem] border-separate border-spacing-0 text-sm">
                    <thead>
                        <tr class="bg-pill">
                            <th class="th-cell bg-pill px-4">Bulan &amp; Minggu</th>
                            <th class="th-cell bg-pill">Area</th>
                            <th class="th-cell bg-pill">Lokasi</th>
                            <th class="th-cell bg-pill text-right">Skor Total</th>
                            <th class="th-cell bg-pill">Persentase</th>
                            <th class="th-cell bg-pill text-center">Perubahan</th>
                            <th class="th-cell bg-pill px-4">Auditor</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($data['tabel'] as $baris)
                            @php
                                $arahBaris = $baris['delta'] === null
                                    ? 'baru'
                                    : ($baris['delta'] > 0 ? 'naik' : ($baris['delta'] < 0 ? 'turun' : 'tetap'));
                                $lebarBar = max(0, min(100, (float) $baris['persentase']));
                            @endphp
                            <tr>
                                <td class="td-cell border-t border-line px-4 font-semibold text-ink">
                                    {{ $baris['nama_bulan'] }} {{ $baris['tahun'] }}
                                    <span class="ml-1 inline-flex rounded-full bg-pill px-2 py-0.5 text-xs font-semibold text-muted ring-1 ring-inset ring-black/5">Minggu {{ $baris['minggu'] }}</span>
                                </td>
                                <td class="td-cell border-t border-line font-medium">{{ $baris['area'] }}</td>
                                <td class="td-cell border-t border-line">{{ $baris['lokasi'] }}</td>
                                <td class="td-cell border-t border-line text-right tabular-nums">{{ number_format($baris['hasil_total'], 2, ',', '') }}</td>
                                <td class="td-cell border-t border-line">
                                    <div class="flex min-w-[8.5rem] items-center gap-2.5">
                                        <div class="bar-track flex-1"><div class="bar-fill" style="width: {{ $lebarBar }}%"></div></div>
                                        <span class="w-16 text-right font-bold tabular-nums text-ink">{{ number_format($baris['persentase'], 2, ',', '') }}%</span>
                                    </div>
                                </td>
                                <td class="td-cell border-t border-line text-center">
                                    <span class="badge {{ $badgeArah($arahBaris) }}"><span class="mr-1 text-[10px]" aria-hidden="true">{{ $simbolArah($arahBaris) }}</span>{{ $fmtDelta($baris['delta']) }}</span>
                                </td>
                                <td class="td-cell border-t border-line px-4 text-muted">{{ $baris['auditor'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>
@endif

<div id="candle-tooltip" role="tooltip" aria-hidden="true"
     class="pointer-events-none fixed left-0 top-0 z-[100] hidden w-[min(22rem,calc(100vw-1.5rem))] rounded-2xl border p-3.5 text-xs shadow-2xl"></div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Saat filter Area diubah, kosongkan pilihan lokasi lalu muat ulang daftar lokasi & grafik area
    const formFilter = document.querySelector('[data-progres-filter]');
    const selectArea = document.querySelector('[data-filter-area]');
    const selectLokasi = document.querySelector('[data-filter-lokasi]');
    selectArea?.addEventListener('change', () => {
        if (selectLokasi) selectLokasi.value = '';
        formFilter?.submit();
    });

    // ===== Hitung naik pada angka ringkasan =====
    const formatAngka = (nilai, desimal, akhiran) => nilai.toFixed(desimal).replace('.', ',') + (akhiran || '');
    document.querySelectorAll('[data-count]').forEach((el) => {
        const target = parseFloat(el.dataset.count);
        if (Number.isNaN(target) || reduceMotion) return;
        const desimal = parseInt(el.dataset.decimals || '0', 10);
        const akhiran = el.dataset.suffix || '';
        const durasi = 1000;
        const mulai = performance.now();
        const langkah = (sekarang) => {
            const p = Math.min(1, (sekarang - mulai) / durasi);
            const eased = 1 - Math.pow(1 - p, 3);
            el.textContent = formatAngka(target * eased, desimal, akhiran);
            if (p < 1) requestAnimationFrame(langkah);
            else el.textContent = formatAngka(target, desimal, akhiran);
        };
        requestAnimationFrame(langkah);
    });

    // ===== Animasi grafik: tumbuh berurutan saat masuk layar =====
    const stages = [...document.querySelectorAll('.chart-stage')];
    const putar = (stage) => {
        const shapes = stage.querySelectorAll('svg :is(rect, line, path, circle, polyline):not([data-candle])');
        shapes.forEach((s, i) => s.style.setProperty('--i', Math.min(i, 60)));
        stage.classList.remove('is-playing');
        void stage.offsetWidth; // paksa reflow agar animasi bisa diulang
        stage.classList.remove('is-armed');
        stage.classList.add('is-playing');
    };

    if (!reduceMotion && 'IntersectionObserver' in window) {
        stages.forEach((s) => s.classList.add('is-armed'));
        const pengamat = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                putar(entry.target);
                pengamat.unobserve(entry.target);
            });
        }, { threshold: 0.2 });
        stages.forEach((s) => pengamat.observe(s));
    }

    document.querySelectorAll('[data-replay]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const bagian = btn.closest('[data-chart-section]') || document;
            bagian.querySelectorAll('.chart-stage').forEach(putar);
        });
    });

    // ===== Tooltip lilin =====
    const tooltip = document.getElementById('candle-tooltip');
    const hits = [...document.querySelectorAll('[data-candle]')];
    if (!tooltip || hits.length === 0) return;

    document.body.appendChild(tooltip);
    let aktif = null;

    const escapeHtml = (teks) => String(teks)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');

    const fmtPersen = (nilai) => nilai === null || nilai === undefined
        ? '-'
        : Number(nilai).toFixed(2).replace('.', ',') + '%';

    const pil = 'rounded-full px-2 py-0.5 font-semibold ';
    const labelStatus = (slot) => {
        if (!slot.ada_data) return '<span class="' + pil + 'bg-white/10 text-green-50/80">Belum ada audit</span>';
        if (slot.arah === 'naik') return '<span class="' + pil + 'bg-[#A6CE39]/20 text-[#B9DC5A]">▲ Naik +' + Number(slot.selisih).toFixed(2).replace('.', ',') + '%</span>';
        if (slot.arah === 'turun') return '<span class="' + pil + 'bg-[#FBA919]/20 text-[#FBBF4A]">▼ Turun ' + Number(slot.selisih).toFixed(2).replace('.', ',') + '%</span>';
        if (slot.arah === 'tetap') return '<span class="' + pil + 'bg-[#D7DF21]/20 text-[#E3EA5A]">● Tetap (0,00%)</span>';
        return '<span class="' + pil + 'bg-[#25AAE1]/20 text-[#6CC8EE]">◆ Data awal</span>';
    };

    const sembunyikan = () => {
        tooltip.classList.add('hidden');
        tooltip.setAttribute('aria-hidden', 'true');
        aktif = null;
    };

    const tampilkan = (target) => {
        let slot;
        try {
            slot = JSON.parse(target.dataset.candle || '{}');
        } catch {
            return;
        }

        aktif = target;
        let html = '<div class="flex items-center justify-between gap-2 border-b border-white/10 pb-2">'
            + '<strong class="text-sm text-white">' + escapeHtml(slot.label_periode || '') + '</strong>'
            + labelStatus(slot)
            + '</div>';

        if (!slot.ada_data) {
            html += '<p class="mt-2 text-green-100/70">Belum ada data audit yang diinput untuk periode ini.</p>';
        } else {
            html += '<div class="mt-2 grid grid-cols-2 gap-x-3 gap-y-1.5">'
                + '<div><span class="text-green-100/70">Awal (Open):</span> <strong class="text-white">' + fmtPersen(slot.open) + '</strong></div>'
                + '<div><span class="text-green-100/70">Akhir (Close):</span> <strong class="text-white">' + fmtPersen(slot.close) + '</strong></div>'
                + '<div><span class="text-green-100/70">Tertinggi (High):</span> <strong class="text-[#B9DC5A]">' + fmtPersen(slot.high) + '</strong></div>'
                + '<div><span class="text-green-100/70">Terendah (Low):</span> <strong class="text-[#FBBF4A]">' + fmtPersen(slot.low) + '</strong></div>'
                + '</div>';

            if (Array.isArray(slot.rincian) && slot.rincian.length > 0) {
                html += '<div class="mt-2.5 border-t border-white/10 pt-2 space-y-1 max-h-40 overflow-y-auto">';
                slot.rincian.slice(0, 8).forEach((item) => {
                    html += '<div class="flex items-center justify-between gap-2">'
                        + '<span class="truncate text-green-100/70">' + escapeHtml(item.area + ' · ' + item.lokasi) + '</span>'
                        + '<strong class="shrink-0 tabular-nums text-white">' + fmtPersen(item.persentase) + '</strong>'
                        + '</div>';
                });
                if (slot.rincian.length > 8) {
                    html += '<div class="text-[11px] text-green-100/70">+ ' + (slot.rincian.length - 8) + ' lokasi lainnya</div>';
                }
                html += '</div>';
            }
        }

        tooltip.innerHTML = html;
        tooltip.classList.remove('hidden');
        tooltip.setAttribute('aria-hidden', 'false');

        const targetRect = target.getBoundingClientRect();
        const tooltipRect = tooltip.getBoundingClientRect();
        const jarak = 10;
        const kiri = Math.min(
            Math.max(jarak, targetRect.left + targetRect.width / 2 - tooltipRect.width / 2),
            window.innerWidth - tooltipRect.width - jarak
        );
        const atas = targetRect.top - tooltipRect.height - jarak >= jarak
            ? targetRect.top - tooltipRect.height - jarak
            : Math.min(window.innerHeight - tooltipRect.height - jarak, targetRect.bottom + jarak);

        tooltip.style.left = kiri + 'px';
        tooltip.style.top = atas + 'px';
    };

    hits.forEach((target) => {
        target.addEventListener('mouseenter', () => tampilkan(target));
        target.addEventListener('mouseleave', sembunyikan);
        target.addEventListener('focus', () => tampilkan(target));
        target.addEventListener('blur', sembunyikan);
        target.addEventListener('click', (event) => {
            event.stopPropagation();
            if (aktif === target) {
                sembunyikan();
            } else {
                tampilkan(target);
            }
        });
    });

    document.addEventListener('scroll', sembunyikan, { passive: true, capture: true });
    window.addEventListener('resize', sembunyikan);
    document.addEventListener('pointerdown', (event) => {
        if (!event.target.closest('[data-candle]')) {
            sembunyikan();
        }
    });
})();
</script>
@endpush
