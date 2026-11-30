@extends('layouts.app')
@section('title', 'Beri Nilai 5R')
@section('content')
@php
    $labels = \App\Models\Penilaian::LABEL;
    $totalLokasi = count($area['lokasi']);

    // Kelas ditulis utuh agar terdeteksi Tailwind
    $warnaPilihan = [
        1 => 'text-red-600 peer-checked:bg-red-600 peer-checked:text-white',
        2 => 'text-red-500 peer-checked:bg-red-500 peer-checked:text-white',
        3 => 'text-accent-ink peer-checked:bg-accent peer-checked:text-ink',
        4 => 'text-brand peer-checked:bg-brand peer-checked:text-white',
        5 => 'text-brand-dark peer-checked:bg-brand-dark peer-checked:text-white',
    ];
@endphp

<a href="{{ route('penilaian.index') }}" class="mb-4 inline-flex items-center gap-1.5 rounded-lg py-1 pr-2 text-sm font-medium text-muted transition hover:text-ink"><x-icon name="arrow-left"/> Kembali</a>
<x-page-heading :title="'Beri Nilai 5R · '.$area['area']->nama" subtitle="Nilai tiap lokasi dengan skala 1 sampai 5 berdasarkan kondisi Ringkas, Rapi, Resik, Rawat, dan Rajin saat sidak. Lokasi yang tidak dinilai hari ini boleh dikosongkan, tetapi minimal satu lokasi harus diisi." />

{{-- Panduan skala + progres pengisian --}}
<div class="card mt-4 overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3 p-4 sm:px-5">
        <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs">
            <span class="font-semibold uppercase tracking-wide text-muted">Skala</span>
            @foreach($labels as $n => $lb)
                @php $w = \App\Models\Penilaian::warna($n); @endphp
                <span class="inline-flex items-center gap-1.5 text-ink"><span class="badge !px-2 {{ $w[2] }}">{{ $n }}</span>{{ $lb }}</span>
            @endforeach
        </div>
        <p class="text-sm text-muted"><strong class="text-base text-ink" data-progress-count>0</strong> dari {{ $totalLokasi }} lokasi dinilai</p>
    </div>
    <div class="h-1 bg-line" aria-hidden="true"><div class="h-full w-0 bg-brand transition-all duration-500" data-progress-bar></div></div>
</div>

<form id="form-penilaian" method="POST" action="{{ route('penilaian.store') }}" class="mt-5">
    @csrf

    <div class="grid items-start gap-4 lg:grid-cols-2">
        @foreach($area['lokasi'] as $lokasiIndex => $s)
            @php
                $l = $s['lokasi'];
                $lama = old("nilai.{$l->id}");
                $catatanLama = old("catatan.{$l->id}");
            @endphp
            <section class="card score-card border-t-4 border-t-line p-4 transition-colors data-filled:border-t-brand sm:p-5" data-score-animate data-lokasi-card style="--score-delay: {{ $lokasiIndex * 65 }}ms">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand"><x-icon name="pin" class="h-5 w-5"/></span>
                        <div class="min-w-0">
                            <h2 class="truncate text-base font-bold leading-tight sm:text-lg">{{ $l->nama }}</h2>
                            <p class="mt-0.5 text-xs text-muted">
                                @if($s['nilai'] !== null)
                                    Terakhir <strong class="text-ink">{{ $s['nilai'] }}</strong> · {{ $s['tanggal']->format('d/m/Y') }}
                                @else
                                    Belum pernah dinilai
                                @endif
                            </p>
                        </div>
                    </div>
                    <button type="button" data-reset class="btn-ghost shrink-0 !px-2 !py-1 text-xs" aria-label="Kosongkan nilai {{ $l->nama }}">Kosongkan nilai {{ $l->nama }}</button>
                </div>

                <div class="mt-4 grid grid-cols-5 gap-2 sm:gap-3" role="radiogroup" aria-label="Nilai {{ $l->nama }}">
                    @foreach($labels as $n => $lb)
                        <label class="score-choice cursor-pointer" style="--choice-delay: {{ ($n - 1) * 45 }}ms">
                            <input type="radio" name="nilai[{{ $l->id }}]" value="{{ $n }}" class="peer sr-only" data-label="{{ $lb }}" @checked((string) $lama === (string) $n)>
                            <span class="flex h-14 flex-col items-center justify-center rounded-xl border border-line bg-white text-center transition duration-200 hover:border-brand/50 hover:bg-brand-50/60 active:scale-95 peer-checked:-translate-y-0.5 peer-checked:border-transparent peer-checked:shadow-md peer-focus-visible:ring-2 peer-focus-visible:ring-brand peer-focus-visible:ring-offset-2 sm:h-16 {{ $warnaPilihan[$n] }}">
                                <span class="text-xl font-bold leading-none">{{ $n }}</span>
                                <span class="mt-1 hidden text-[10px] font-medium leading-none sm:block">{{ $lb }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>

                <p class="mt-2.5 min-h-5 text-xs text-muted" data-caption aria-live="polite">Pilih nilai 1 sampai 5 · boleh dikosongkan</p>

                <details class="group mt-3 border-t border-dashed border-line pt-3" @if($catatanLama) open @endif>
                    <summary class="inline-flex cursor-pointer select-none items-center gap-1.5 text-sm font-medium text-brand hover:text-brand-dark">
                        <span class="grid h-5 w-5 place-items-center rounded-md bg-brand-50 text-sm leading-none group-open:hidden">+</span>
                        <span class="hidden h-5 w-5 place-items-center rounded-md bg-brand-50 text-sm leading-none group-open:grid">−</span>
                        Catatan <span class="font-normal text-muted">(opsional)</span>
                    </summary>
                    <textarea name="catatan[{{ $l->id }}]" rows="2" maxlength="500" class="input mt-2.5" placeholder="Catatan {{ $l->nama }} (opsional)">{{ $catatanLama }}</textarea>
                </details>
            </section>
        @endforeach
    </div>

    {{-- Bilah aksi: selalu terlihat saat menggulir daftar lokasi --}}
    <div class="sticky bottom-3 z-20 mt-5">
        <div class="flex items-center justify-between gap-3 rounded-2xl border border-line bg-white/90 p-3 shadow-lg shadow-ink/10 backdrop-blur sm:px-5">
            <p class="text-sm text-muted"><strong class="text-ink" data-progress-count>0</strong> / {{ $totalLokasi }} dinilai</p>
            <button class="btn-primary bg-blue-600 hover:bg-blue-700 text-white px-5"><x-icon name="check"/> Simpan penilaian</button>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('form-penilaian');
    if (!form) return;

    const cards = [...form.querySelectorAll('[data-lokasi-card]')];
    const counts = document.querySelectorAll('[data-progress-count]');
    const bar = document.querySelector('[data-progress-bar]');
    const nilaiKosong = 'Pilih nilai 1 sampai 5 · boleh dikosongkan';

    const sync = (card) => {
        const pilih = card.querySelector('input[type=radio]:checked');
        const caption = card.querySelector('[data-caption]');
        if (pilih) {
            card.dataset.filled = '';
            caption.textContent = 'Nilai ' + pilih.value + ' · ' + pilih.dataset.label;
            caption.classList.add('font-semibold', 'text-ink');
            caption.classList.remove('text-muted');
        } else {
            delete card.dataset.filled;
            caption.textContent = nilaiKosong;
            caption.classList.remove('font-semibold', 'text-ink');
            caption.classList.add('text-muted');
        }
    };

    const syncAll = () => {
        cards.forEach(sync);
        const terisi = cards.filter((c) => 'filled' in c.dataset).length;
        counts.forEach((el) => { el.textContent = terisi; });
        if (bar) bar.style.width = (cards.length ? (terisi / cards.length) * 100 : 0) + '%';
    };

    form.addEventListener('change', syncAll);
    form.addEventListener('click', (e) => {
        const reset = e.target.closest('[data-reset]');
        if (!reset) return;
        reset.closest('[data-lokasi-card]').querySelectorAll('input[type=radio]').forEach((r) => { r.checked = false; });
        syncAll();
    });

    syncAll();
})();
</script>
@endpush