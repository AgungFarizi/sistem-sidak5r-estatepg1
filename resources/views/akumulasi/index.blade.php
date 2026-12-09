@extends('layouts.app')
@section('title', 'Akumulasi Nilai 5R')
@section('content')
@php
    $fmt = fn ($v, $d = 2) => $v === null ? '-' : number_format($v, $d, ',', '');
    $adaData = $data['total'] > 0;

    // Juara bisa lebih dari satu bila rata-ratanya sama
    $juaraLokasi = $data['lokasi']->where('tertinggi', true);
    $juaraArea = $data['area']->where('tertinggi', true);

    // Kelas ditulis utuh agar terdeteksi Tailwind
    $medali = [
        1 => 'bg-gradient-to-br from-amber-300 to-amber-500 text-white shadow-md shadow-amber-500/30',
        2 => 'bg-gradient-to-br from-slate-300 to-slate-500 text-white shadow-md shadow-slate-500/30',
        3 => 'bg-gradient-to-br from-orange-300 to-orange-600 text-white shadow-md shadow-orange-500/30',
    ];
    $medaliLain = 'bg-white text-muted ring-1 ring-line';
    $batang = [
        'bg-brand' => 'bg-gradient-to-r from-brand to-emerald-400',
        'bg-accent' => 'bg-gradient-to-r from-accent to-amber-300',
        'bg-red-500' => 'bg-gradient-to-r from-red-500 to-rose-400',
        'bg-line' => 'bg-line',
    ];
    $petak = fn ($r) => match (true) {
        $r >= 4 => 'bg-brand/10 text-brand',
        $r >= 3 => 'bg-accent/15 text-accent-ink',
        default => 'bg-red-50 text-red-700',
    };
@endphp

<style>
    .ring-draw { animation: ring-draw .95s cubic-bezier(.22, 1, .36, 1) both; }
    @keyframes ring-draw { from { stroke-dasharray: 0 227; } }
    @media (prefers-reduced-motion: reduce) { .ring-draw { animation: none; } }
</style>

{{-- ===== Banner: judul, filter, dan juara ===== --}}
<section class="hero-card rise overflow-hidden rounded-3xl p-5 text-white sm:p-8">
    <div class="relative z-10 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div class="max-w-2xl">
            <p class="inline-flex items-center gap-2 rounded-full border border-amber-100/25 bg-amber-100/10 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.14em] text-amber-100">
                <x-icon name="trend" class="h-3.5 w-3.5"/> {{ $data['label_periode'] }}
            </p>
            <h1 class="mt-2 text-2xl font-bold tracking-tight sm:text-4xl">Akumulasi Nilai 5R</h1>
            <p class="mt-2 text-sm leading-relaxed text-white/80 sm:text-base">Peringkat lokasi dan area berdasarkan rata-rata seluruh penilaian auditor (skala 1–5) pada periode yang dipilih.</p>
        </div>
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <select name="periode" class="input !w-auto !border-white/25 !bg-white/95" onchange="this.form.submit()" aria-label="Pilih periode">
                @foreach($periodeList as $kode => $label)
                    <option value="{{ $kode }}" @selected($data['periode'] === $kode)>{{ $label }}</option>
                @endforeach
            </select>
            @if($data['pilih_area']->count() > 1)
                <select name="area_id" class="input !w-auto !border-white/25 !bg-white/95" onchange="this.form.submit()" aria-label="Pilih area">
                    <option value="">Semua area</option>
                    @foreach($data['pilih_area'] as $a)
                        <option value="{{ $a->id }}" @selected($data['area_id'] === $a->id)>{{ $a->nama }}</option>
                    @endforeach
                </select>
            @endif
        </form>
    </div>

    @if($adaData)
        <div class="relative z-10 mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <div class="flex items-center gap-4 rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-sm">
                <x-ring-nilai :rata="$juaraLokasi->first()['rata'] ?? null" :terang="true" ukuran="h-20 w-20 sm:h-24 sm:w-24"/>
                <div class="min-w-0">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-amber-100">Lokasi tertinggi</div>
                    <div class="mt-1 text-xl font-bold leading-tight sm:text-2xl">{{ $juaraLokasi->pluck('nama')->join(' & ') ?: '-' }}</div>
                    <div class="mt-1 text-xs text-white/75">Gabungan semua area</div>
                </div>
            </div>
            <div class="flex items-center gap-4 rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-sm">
                <x-ring-nilai :rata="$juaraArea->first()['rata'] ?? null" :terang="true" ukuran="h-20 w-20 sm:h-24 sm:w-24"/>
                <div class="min-w-0">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-amber-100">Area tertinggi</div>
                    <div class="mt-1 text-xl font-bold leading-tight sm:text-2xl">{{ $juaraArea->pluck('nama')->join(' & ') ?: '-' }}</div>
                    <div class="mt-1 text-xs text-white/75">Rata-rata seluruh lokasi</div>
                </div>
            </div>
            <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-sm sm:col-span-2 lg:col-span-1">
                <div class="text-[11px] font-bold uppercase tracking-wider text-amber-100">Data yang dihitung</div>
                <div class="mt-1 flex items-end gap-2"><span class="text-4xl font-extrabold leading-none">{{ $data['total'] }}</span><span class="pb-0.5 text-sm text-white/80">penilaian</span></div>
                <div class="mt-3 grid grid-cols-2 gap-2 text-center text-xs">
                    <div class="rounded-xl bg-white/10 px-2 py-2"><span class="block text-lg font-bold leading-none">{{ $data['mandor'] }}</span><span class="text-white/75">auditor</span></div>
                    <div class="rounded-xl bg-white/10 px-2 py-2"><span class="block text-lg font-bold leading-none">{{ $data['area_dinilai'] }}</span><span class="text-white/75">area dinilai</span></div>
                </div>
            </div>
        </div>
    @endif
</section>

@if(! $adaData)
    <div class="card mt-6 p-10 text-center">
        <span class="mx-auto grid h-12 w-12 place-items-center rounded-xl bg-slate-100 text-slate-500"><x-icon name="inbox" class="h-6 w-6"/></span>
        <p class="mt-3 font-semibold">Belum ada penilaian pada periode ini</p>
        <p class="mt-1 text-sm text-muted">Peringkat muncul setelah auditor memberi nilai 5R. Coba pilih periode yang lebih luas.</p>
    </div>
@else
    {{-- ===== Peringkat lokasi ===== --}}
    <section class="mt-10">
        <div class="flex items-center gap-3">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-accent-50 text-accent-ink"><x-icon name="pin" class="h-5 w-5"/></span>
            <div>
                <h2 class="text-lg font-bold leading-tight sm:text-xl">Peringkat lokasi</h2>
                <p class="text-sm text-muted">Penilaian dari seluruh area dan auditor digabung menurut nama lokasi.</p>
            </div>
        </div>
        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($data['lokasi'] as $i => $l)
                @php
                    $w = \App\Models\Penilaian::warna($l['rata'] !== null ? (int) round($l['rata']) : null);
                    $persen = $l['rata'] !== null ? (int) round($l['rata'] / 5 * 100) : 0;
                @endphp
                <article class="score-card relative overflow-hidden rounded-2xl border p-5 transition duration-300 hover:-translate-y-0.5 hover:shadow-lg {{ $l['tertinggi'] ? 'border-accent/50 bg-gradient-to-b from-accent-50 to-white shadow-md' : 'border-line bg-white' }}" data-score-animate style="--score-delay: {{ $i * 65 }}ms">
                    <div class="flex items-center justify-between gap-2">
                        <span class="grid h-9 w-9 place-items-center rounded-full text-sm font-extrabold {{ $medali[$l['peringkat']] ?? $medaliLain }}">{{ $l['peringkat'] ?? '-' }}</span>
                        @if($l['tertinggi'])
                            <span class="badge bg-accent text-white shadow-sm"><x-icon name="star" class="h-3.5 w-3.5"/> Tertinggi</span>
                        @endif
                    </div>

                    <div class="mt-4 flex items-center gap-4">
                        <x-ring-nilai :rata="$l['rata']" ukuran="h-24 w-24"/>
                        <div class="min-w-0">
                            <h3 class="truncate text-xl font-bold">{{ $l['nama'] }}</h3>
                            @if($l['rata'] !== null)
                                <span class="mt-1 inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $w[2] }}">{{ \App\Models\Penilaian::LABEL[(int) round($l['rata'])] }} · {{ $persen }}%</span>
                            @else
                                <span class="mt-1 block text-sm text-muted">Belum ada penilaian</span>
                            @endif
                        </div>
                    </div>

                    <div class="mt-5 grid grid-cols-3 gap-2 text-center">
                        <div class="rounded-xl bg-pill px-1 py-2"><span class="block text-base font-bold leading-none">{{ $l['jumlah'] }}</span><span class="text-[11px] text-muted">penilaian</span></div>
                        <div class="rounded-xl bg-pill px-1 py-2"><span class="block text-base font-bold leading-none">{{ $l['jml_area'] }}</span><span class="text-[11px] text-muted">area</span></div>
                        <div class="rounded-xl bg-pill px-1 py-2"><span class="block text-base font-bold leading-none">{{ $l['mandor'] }}</span><span class="text-[11px] text-muted">auditor</span></div>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    {{-- ===== Peringkat area ===== --}}
    <section class="mt-12">
        <div class="flex items-center gap-3">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand"><x-icon name="trend" class="h-5 w-5"/></span>
            <div>
                <h2 class="text-lg font-bold leading-tight sm:text-xl">Peringkat area</h2>
                <p class="text-sm text-muted">Rata-rata seluruh penilaian di semua lokasi pada tiap area.</p>
            </div>
        </div>
        <ol class="mt-4 space-y-3">
            @foreach($data['area'] as $i => $a)
                @php
                    $w = \App\Models\Penilaian::warna($a['rata'] !== null ? (int) round($a['rata']) : null);
                    $persen = $a['rata'] !== null ? (int) round($a['rata'] / 5 * 100) : 0;
                @endphp
                <li class="score-card rounded-2xl border p-4 sm:p-5 {{ $a['tertinggi'] ? 'border-brand/30 bg-gradient-to-r from-brand-50 to-white' : 'border-line bg-white' }}" data-score-animate style="--score-delay: {{ $i * 65 }}ms">
                    <div class="flex items-center gap-3 sm:gap-4">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full text-sm font-extrabold {{ $medali[$a['peringkat']] ?? $medaliLain }}">{{ $a['peringkat'] ?? '-' }}</span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <span class="truncate text-base font-bold sm:text-lg">{{ $a['nama'] }}</span>
                                @if($a['tertinggi'])
                                    <span class="badge bg-brand text-white"><x-icon name="star" class="h-3.5 w-3.5"/> Tertinggi</span>
                                @endif
                            </div>
                            <div class="mt-0.5 text-xs text-muted">{{ $a['jumlah'] }} penilaian · {{ $a['mandor'] }} auditor</div>
                        </div>
                        <div class="text-right">
                            <span class="text-2xl font-extrabold leading-none sm:text-3xl {{ $w[1] }}">{{ $fmt($a['rata']) }}</span>
                            <span class="block text-[11px] text-muted">dari 5</span>
                        </div>
                    </div>
                    <div class="mt-3 h-2.5 overflow-hidden rounded-full bg-line/70"><div class="score-progress-fill h-full rounded-full {{ $batang[$w[0]] }}" style="width: {{ $persen }}%"></div></div>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- ===== Peta nilai area x lokasi ===== --}}
    <section class="mt-12">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-violet-50 text-violet-600"><x-icon name="list" class="h-5 w-5"/></span>
                <div>
                    <h2 class="text-lg font-bold leading-tight sm:text-xl">Rincian per area dan lokasi</h2>
                    <p class="text-sm text-muted">Rata-rata nilai tiap lokasi di setiap area.</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted">
                <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-brand/30"></span> Baik (4–5)</span>
                <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-accent/40"></span> Cukup (3)</span>
                <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-red-200"></span> Kurang (1–2)</span>
                <span class="inline-flex items-center gap-1.5"><x-icon name="star" class="h-3.5 w-3.5 text-accent-ink"/> Tertinggi di kolom</span>
            </div>
        </div>
        <div class="mt-4 overflow-hidden rounded-2xl border border-line bg-white">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[34rem] border-separate border-spacing-0">
                    <thead>
                        <tr class="bg-pill">
                            <th class="sticky left-0 z-10 bg-pill px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted">Area</th>
                            @foreach($data['kolom'] as $nama)
                                <th class="px-3 py-3 text-center text-xs font-semibold uppercase tracking-wide text-muted">{{ $nama }}</th>
                            @endforeach
                            <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wide text-muted">Rata-rata area</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($data['matriks'] as $m)
                            <tr>
                                <td class="sticky left-0 z-10 border-t border-line bg-white px-4 py-3 font-semibold">{{ $m['nama'] }}</td>
                                @foreach($data['kolom'] as $nama)
                                    @php
                                        $c = $m['sel'][$nama];
                                        $terbaik = $c && $data['terbaik'][$nama] !== null && $c['rata'] == $data['terbaik'][$nama];
                                    @endphp
                                    <td class="border-t border-line px-2 py-2.5 text-center">
                                        @if($c)
                                            <div class="mx-auto flex min-w-[4.5rem] max-w-[6rem] flex-col items-center rounded-xl px-2 py-2 {{ $petak($c['rata']) }} {{ $terbaik ? 'ring-2 ring-accent shadow-sm' : '' }}" title="{{ $fmt($c['rata']) }} dari {{ $c['jumlah'] }} penilaian">
                                                <span class="flex items-center gap-1 text-base font-extrabold leading-none">
                                                    {{ $fmt($c['rata'], 1) }}
                                                    @if($terbaik)
                                                        <x-icon name="star" class="h-3.5 w-3.5"/>
                                                    @endif
                                                </span>
                                                <span class="mt-1 text-[10px] opacity-80">{{ $c['jumlah'] }} penilaian</span>
                                            </div>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="border-t border-line px-4 py-2.5 text-center">
                                    @if($m['rata'] !== null)
                                        @php $w = \App\Models\Penilaian::warna((int) round($m['rata'])); @endphp
                                        <span class="text-lg font-extrabold {{ $w[1] }}">{{ $fmt($m['rata']) }}</span>
                                        <div class="mx-auto mt-1 h-1.5 w-16 overflow-hidden rounded-full bg-line"><div class="h-full rounded-full {{ $w[0] }}" style="width: {{ (int) round($m['rata'] / 5 * 100) }}%"></div></div>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <p class="mt-3 text-xs text-muted">Nilai dihitung dari rata-rata semua penilaian auditor dalam periode terpilih, bukan hanya penilaian terakhir. Rata-rata yang sama mendapat peringkat yang sama.</p>
    </section>
@endif
@endsection
