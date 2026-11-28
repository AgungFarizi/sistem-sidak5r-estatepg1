@extends('layouts.app')
@section('title', 'Beri Nilai 5R')
@section('content')
<a href="{{ route('penilaian.index') }}" class="mb-4 inline-flex items-center gap-1 text-sm text-muted hover:text-ink"><x-icon name="arrow-left"/> Kembali</a>
<x-page-heading :title="'Beri Nilai 5R · '.$area['area']->nama" subtitle="Nilai tiap lokasi dengan skala 1 sampai 5 berdasarkan kondisi Ringkas, Rapi, Resik, Rawat, dan Rajin saat sidak. Lokasi yang tidak dinilai hari ini boleh dikosongkan, tetapi minimal satu lokasi harus diisi." />

{{-- Panduan skala --}}
<div class="card mt-4 flex flex-wrap gap-x-4 gap-y-1.5 p-3 text-xs sm:p-4">
    @foreach(\App\Models\Penilaian::LABEL as $n => $lb)
        @php $w = \App\Models\Penilaian::warna($n); @endphp
        <span class="inline-flex items-center gap-1.5"><span class="badge {{ $w[2] }}">{{ $n }}</span> {{ $lb }}</span>
    @endforeach
</div>

<form method="POST" action="{{ route('penilaian.store') }}" class="mt-5 space-y-4">
    @csrf
    @foreach($area['lokasi'] as $lokasiIndex => $s)
        @php $l = $s['lokasi']; $lama = old("nilai.{$l->id}"); @endphp
        <section class="card score-card border-t-4 border-t-brand p-4 sm:p-5" data-score-animate style="--score-delay: {{ $lokasiIndex * 65 }}ms">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <h2 class="flex items-center gap-1.5 text-lg font-bold"><x-icon name="pin" class="h-5 w-5 text-muted"/> {{ $l->nama }}</h2>
                <span class="text-xs text-muted">
                    @if($s['nilai'] !== null) Nilai terakhir <strong class="text-ink">{{ $s['nilai'] }}</strong> ({{ $s['tanggal']->format('d/m/Y') }}) @else Belum pernah dinilai @endif
                </span>
            </div>

            <div class="mt-3 grid grid-cols-5 gap-2" role="radiogroup" aria-label="Nilai {{ $l->nama }}">
                @foreach(\App\Models\Penilaian::LABEL as $n => $lb)
                    @php
                        // kelas ditulis utuh agar terdeteksi Tailwind
                        $pilih = [1 => 'peer-checked:bg-red-500', 2 => 'peer-checked:bg-red-500', 3 => 'peer-checked:bg-accent', 4 => 'peer-checked:bg-brand', 5 => 'peer-checked:bg-brand'][$n];
                    @endphp
                    <label class="score-choice cursor-pointer" style="--choice-delay: {{ ($n - 1) * 45 }}ms">
                        <input type="radio" name="nilai[{{ $l->id }}]" value="{{ $n }}" class="peer sr-only" @checked((string) $lama === (string) $n)>
                        <span class="flex h-14 flex-col items-center justify-center rounded-xl border border-line bg-white text-center transition peer-checked:border-transparent peer-checked:ring-2 peer-checked:ring-brand/40 {{ $pilih }} peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand hover:border-brand/40">
                            <span class="text-xl font-bold leading-none">{{ $n }}</span>
                            <span class="mt-0.5 hidden text-[10px] leading-none sm:block">{{ $lb }}</span>
                        </span>
                    </label>
                @endforeach
            </div>

            <textarea name="catatan[{{ $l->id }}]" rows="2" maxlength="500" class="input mt-3" placeholder="Catatan {{ $l->nama }} (opsional)">{{ old("catatan.{$l->id}") }}</textarea>
            <button type="button" class="btn-ghost mt-1 !px-0 text-xs" onclick="this.closest('section').querySelectorAll('input[type=radio]').forEach(r => r.checked = false)">Kosongkan nilai {{ $l->nama }}</button>
        </section>
    @endforeach

    <button class="btn-primary bg-blue-600 hover:bg-blue-700 w-full sm:w-auto"><x-icon name="check"/> Simpan penilaian</button>
</form>
@endsection
