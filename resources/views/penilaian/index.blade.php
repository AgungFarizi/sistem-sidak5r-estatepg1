@extends('layouts.app')
@section('title', 'Nilai 5R')
@section('content')
@php
    $u = auth()->user();
    $mandor = $u->isRole('mandor');
@endphp

<x-page-heading title="Nilai 5R" subtitle="Evaluasi kondisi area kerja berdasarkan penilaian auditor dengan skala 1–5 serta analisis perkembangan nilai dibandingkan dengan hasil evaluasi sebelumnya.">
    @if($mandor)<a href="{{ route('penilaian.create') }}" class="btn-accent"><x-icon name="star"/> Beri nilai 5R</a>@endif
</x-page-heading>

{{-- Ringkasan perubahan --}}
<div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
    @foreach([['Naik', $ringkas['naik'], 'arrow-up', 'bg-brand-50 text-brand'], ['Turun', $ringkas['turun'], 'arrow-down', 'bg-red-50 text-red-700'], ['Tetap', $ringkas['tetap'], 'minus', 'bg-sky-50 text-sky-700'], ['Belum dinilai', $ringkas['belum'], 'clock', 'bg-slate-100 text-slate-600']] as $ringkasIndex => [$lb, $n, $ik, $cp])
        <div class="card score-card p-3 sm:p-4" data-score-animate style="--score-delay: {{ $ringkasIndex * 65 }}ms">
            <span class="grid h-9 w-9 place-items-center rounded-lg {{ $cp }}"><x-icon :name="$ik" class="h-[18px] w-[18px]"/></span>
            <div class="mt-2 text-2xl font-bold leading-none sm:text-3xl">{{ $n }}</div>
            <div class="mt-1 text-xs text-muted">Lokasi {{ strtolower($lb) }}</div>
        </div>
    @endforeach
</div>

@if($pilihArea->count() > 1)
    <form method="GET" class="mt-4 flex flex-wrap items-center gap-2">
        <select name="area_id" class="input !w-auto" onchange="this.form.submit()" aria-label="Pilih area">
            <option value="">Semua area</option>
            @foreach($pilihArea as $a)<option value="{{ $a->id }}" @selected(request('area_id') == $a->id)>{{ $a->nama }}</option>@endforeach
        </select>
    </form>
@endif

{{-- Per area --}}
@forelse($areas as $a)
    <section class="mt-8">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="flex items-center gap-2 text-lg font-bold sm:text-xl"><x-icon name="pin" class="h-5 w-5 text-muted"/> {{ $a['area']->nama }}</h2>
            @if($a['rata'] !== null)
                @php
                    [$ik, $cp, $tx] = match ($a['arah']) {
                        'naik' => ['arrow-up', 'bg-brand-50 text-brand', 'Rata-rata naik'],
                        'turun' => ['arrow-down', 'bg-red-50 text-red-700', 'Rata-rata turun'],
                        'tetap' => ['minus', 'bg-sky-50 text-sky-700', 'Rata-rata tetap'],
                        default => ['star', 'bg-slate-100 text-slate-600', 'Penilaian pertama'],
                    };
                @endphp
                <span class="flex flex-wrap items-center gap-2 text-sm">
                    <span class="text-muted">Rata-rata <strong class="text-ink">{{ number_format($a['rata'], 1, ',', '') }}</strong> / 5 ({{ $a['persen_nilai'] }}%)</span>
                    <span class="badge {{ $cp }}"><x-icon :name="$ik" class="h-3.5 w-3.5"/> {{ $tx }}@if($a['persen'] !== null && $a['arah'] !== 'tetap') {{ $a['persen'] > 0 ? '+' : '' }}{{ $a['persen'] }}%@endif</span>
                </span>
            @endif
        </div>
        <div class="mt-3 grid gap-3 sm:grid-cols-2 sm:gap-4 lg:grid-cols-3">
            @foreach($a['lokasi'] as $lokasiIndex => $s)
                @include('partials.kartu-lokasi', ['s' => $s, 'animasiDelay' => $lokasiIndex * 65])
            @endforeach
        </div>
    </section>
@empty
    <div class="card mt-6 p-10 text-center text-sm text-muted">Belum ada area atau lokasi yang dapat Anda lihat.</div>
@endforelse

{{-- Riwayat --}}
<section class="mt-10">
    <div class="flex flex-wrap items-end justify-between gap-2">
        <h2 class="text-lg font-bold sm:text-xl">Riwayat penilaian</h2>
        @if($pilihLokasi->count() > 3 || ! $mandor)
            <form method="GET" class="flex gap-2">
                @if(request('area_id'))<input type="hidden" name="area_id" value="{{ request('area_id') }}">@endif
                <select name="lokasi_id" class="input !w-auto" onchange="this.form.submit()" aria-label="Filter lokasi">
                    <option value="">Semua lokasi</option>
                    @foreach($pilihLokasi as $l)<option value="{{ $l->id }}" @selected(request('lokasi_id') == $l->id)>{{ $l->nama }}{{ $mandor ? '' : ' (' . ($areas->firstWhere('area.id', $l->area_id)['area']->nama ?? '') . ')' }}</option>@endforeach
                </select>
            </form>
        @endif
    </div>

    <div class="card mt-3 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[34rem]">
                <thead class="border-b border-line bg-pill"><tr>
                    <th class="th-cell">Tanggal</th><th class="th-cell">Lokasi</th><th class="th-cell">Nilai</th><th class="th-cell">Catatan</th><th class="th-cell">Dinilai oleh</th>
                </tr></thead>
                <tbody class="divide-y divide-line">
                @forelse($riwayat as $p)
                    @php $w = \App\Models\Penilaian::warna($p->nilai); @endphp
                    <tr>
                        <td class="td-cell whitespace-nowrap">{{ $p->dinilai_at->format('d/m/Y H:i') }}</td>
                        <td class="td-cell"><span class="font-medium">{{ $p->lokasi->nama }}</span> <span class="text-xs text-muted">{{ $p->area->nama }}</span></td>
                        <td class="td-cell"><span class="badge {{ $w[2] }}">{{ $p->nilai }} · {{ \App\Models\Penilaian::LABEL[$p->nilai] }}</span></td>
                        <td class="td-cell text-muted">{{ $p->catatan ?: '-' }}</td>
                        <td class="td-cell">{{ $p->mandor->name }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-3 py-10 text-center text-sm text-muted">Belum ada penilaian.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $riwayat->links() }}</div>
</section>
@endsection
