@extends('layouts.app')
@section('title', 'Skor 5R')
@section('content')
<script>if (!matchMedia('(prefers-reduced-motion: reduce)').matches) document.documentElement.classList.add('anim-ready');</script>
@php
    // ---- Hanya untuk tampilan: turunan dari data yang sudah dikirim controller ----
    $cur = \Carbon\Carbon::createFromFormat('Y-m-d', $bulan . '-01');
    $prev = $cur->copy()->subMonth()->format('Y-m');
    $next = $cur->copy()->addMonth()->format('Y-m');
    $bulanIni = $cur->isSameMonth(now());
    $namaBulan = $cur->copy()->locale('id')->translatedFormat('F Y');

    // [stroke, teks, batang, chip, border atas]
    $tone = fn ($n) => $n >= 90
        ? ['stroke-brand', 'text-brand', 'bg-brand', 'bg-brand-50 text-brand', 'border-t-brand']
        : ($n >= 75
            ? ['stroke-accent', 'text-accent-ink', 'bg-accent', 'bg-accent-50 text-accent-ink', 'border-t-accent']
            : ['stroke-red-500', 'text-red-700', 'bg-red-500', 'bg-red-50 text-red-700', 'border-t-red-500']);

    $semua = collect($skor);
    $adaData = $semua->isNotEmpty();
    $rata = $adaData ? (int) round($semua->avg('skor')) : 0;
    $totalTemuan = $semua->sum('jumlah');
    $totalPenalti = $semua->sum('penalti');
    $urut = $semua->sortByDesc('skor')->values();
    $terbaik = $urut->first();
    $terendah = $urut->count() > 1 ? $urut->last() : null;
    $katTop = $semua->flatMap(fn ($s) => $s['kategori'])->groupBy('nama')
        ->map(fn ($g, $nama) => ['nama' => $nama, 'penalti' => $g->sum('penalti'), 'jumlah' => $g->sum('jumlah')])
        ->sortByDesc('penalti')->first();
    $namaKategori = $adaData ? collect($semua->first()['kategori'])->pluck('nama') : collect();
    $K = 2 * pi() * 52; // keliling donat (r = 52)
@endphp

{{-- ===== Judul + pilih bulan ===== --}}
<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">Skor 5R</h1>
        <p class="mt-1 text-sm text-muted">100 dikurangi poin penalti temuan pada periode. Bobot diatur di menu Pengaturan.</p>
    </div>
    <form method="GET" class="flex items-center gap-2">
        <a href="{{ route('skor', ['bulan' => $prev]) }}" class="btn-outline !px-3" aria-label="Bulan sebelumnya"><x-icon name="arrow-left" class="h-4 w-4"/></a>
        <input type="month" name="bulan" value="{{ $bulan }}" class="input !w-auto" onchange="this.form.submit()" aria-label="Pilih bulan">
        @unless($bulanIni)
            <a href="{{ route('skor', ['bulan' => $next]) }}" class="btn-outline !px-3" aria-label="Bulan berikutnya"><x-icon name="chevron-right" class="h-4 w-4"/></a>
        @endunless
    </form>
</div>

@if(!$adaData)
    <div class="card mt-6 p-10 text-center text-sm text-muted">Belum ada area.</div>
@else

{{-- ===== Ringkasan keseluruhan ===== --}}
@php $tr = $tone($rata); @endphp
<section class="reveal mt-6 grid gap-4 lg:grid-cols-[18rem_1fr]">
    <div class="pop card flex flex-col items-center justify-center p-6 text-center">
        <div class="relative h-44 w-44">
            <svg viewBox="0 0 120 120" class="h-full w-full -rotate-90" aria-hidden="true">
                <circle cx="60" cy="60" r="52" fill="none" stroke-width="10" class="stroke-line"/>
                <circle cx="60" cy="60" r="52" fill="none" stroke-width="10" stroke-linecap="round" class="gauge-arc {{ $tr[0] }}"
                        stroke-dasharray="{{ round($K, 2) }}" style="--len: {{ round($K, 2) }}; --to: {{ round($K * (1 - $rata / 100), 2) }}"/>
            </svg>
            <div class="absolute inset-0 flex flex-col items-center justify-center">
                <span class="text-5xl font-extrabold leading-none {{ $tr[1] }}" data-count="{{ $rata }}">{{ $rata }}</span>
                <span class="mt-1 text-xs text-muted">dari 100</span>
            </div>
        </div>
        <div class="mt-3 text-sm font-semibold">Rata-rata skor · {{ $namaBulan }}</div>
        <span class="badge mt-2 {{ $tr[3] }}">{{ \App\Services\Skor5R::label($rata)[0] }}</span>
    </div>

    <div class="grid content-start gap-4">
        <div class="grid grid-cols-3 gap-3 sm:gap-4">
            @foreach([['Area dinilai', $semua->count(), 'pin', 'bg-sky-50 text-sky-700'], ['Total temuan', $totalTemuan, 'list', 'bg-brand-50 text-brand'], ['Total penalti', $totalPenalti, 'alert', 'bg-red-50 text-red-700']] as $i => [$lb, $v, $ik, $cp])
                <div class="pop card p-3 sm:p-4" style="--d: {{ .1 + $i * .08 }}s">
                    <span class="grid h-9 w-9 place-items-center rounded-lg {{ $cp }}"><x-icon :name="$ik" class="h-[18px] w-[18px]"/></span>
                    <div class="mt-2 text-2xl font-bold leading-none sm:text-3xl" data-count="{{ $v }}">{{ $v }}</div>
                    <div class="mt-1 text-xs text-muted">{{ $lb }}</div>
                </div>
            @endforeach
        </div>

        {{-- Perbandingan antar area --}}
        <div class="pop card p-4 sm:p-5" style="--d: .25s">
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-bold">Perbandingan antar area</h2>
                <span class="text-xs text-muted">Garis putus: 75 &amp; 90</span>
            </div>
            <div class="mt-4 space-y-3.5">
                @foreach($urut as $i => $s)
                    @php $t = $tone($s['skor']); @endphp
                    <div class="flex items-center gap-3">
                        <div class="w-20 shrink-0 truncate text-sm font-medium sm:w-24">{{ $s['area']->nama }}</div>
                        <div class="relative h-5 flex-1 rounded-full bg-line/70">
                            <div class="bar-fill h-full rounded-full {{ $t[2] }}" style="--w: {{ $s['skor'] }}%; --d: {{ .2 + $i * .12 }}s"></div>
                            <span class="pointer-events-none absolute inset-y-0 left-[75%] border-l border-dashed border-ink/30"></span>
                            <span class="pointer-events-none absolute inset-y-0 left-[90%] border-l border-dashed border-ink/30"></span>
                        </div>
                        <div class="w-9 shrink-0 text-right text-sm font-bold {{ $t[1] }}">{{ $s['skor'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- ===== Sorotan ===== --}}
<section class="reveal mt-4 grid gap-3 sm:grid-cols-3 sm:gap-4">
    <div class="pop flex items-center gap-3 rounded-2xl border border-brand/25 bg-brand-50 p-4">
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-brand text-white"><x-icon name="star" class="h-5 w-5"/></span>
        <div class="min-w-0"><div class="text-xs text-muted">Skor tertinggi</div><div class="truncate font-bold">{{ $terbaik['area']->nama }} <span class="text-brand">· {{ $terbaik['skor'] }}</span></div></div>
    </div>
    @if($terendah)
    <div class="pop flex items-center gap-3 rounded-2xl border border-accent/40 bg-accent-50 p-4" style="--d: .08s">
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-accent text-ink"><x-icon name="trend" class="h-5 w-5"/></span>
        <div class="min-w-0"><div class="text-xs text-muted">Perlu ditingkatkan</div><div class="truncate font-bold">{{ $terendah['area']->nama }} <span class="text-accent-ink">· {{ $terendah['skor'] }}</span></div></div>
    </div>
    @endif
    <div class="pop flex items-center gap-3 rounded-2xl border border-line bg-white p-4" style="--d: .16s">
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-red-50 text-red-700"><x-icon name="alert" class="h-5 w-5"/></span>
        <div class="min-w-0"><div class="text-xs text-muted">Penalti terbesar</div>
            <div class="truncate font-bold">@if($katTop && $katTop['penalti'] > 0){{ $katTop['nama'] }} <span class="text-red-700">· {{ $katTop['penalti'] }} poin</span>@else Tidak ada penalti @endif</div></div>
    </div>
</section>

{{-- ===== Kartu per area ===== --}}
<h2 class="mt-8 text-lg font-bold sm:text-xl">Detail per area</h2>
<div class="mt-3 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
    @foreach($skor as $i => $s)
        @php $t = $tone($s['skor']); $lbl = \App\Services\Skor5R::label($s['skor'])[0]; @endphp
        <section class="reveal pop card border-t-4 p-5 {{ $t[4] }}" style="--d: {{ $i * .1 }}s">
            <div class="flex items-center gap-4">
                <div class="relative h-24 w-24 shrink-0">
                    <svg viewBox="0 0 120 120" class="h-full w-full -rotate-90" aria-hidden="true">
                        <circle cx="60" cy="60" r="52" fill="none" stroke-width="12" class="stroke-line"/>
                        <circle cx="60" cy="60" r="52" fill="none" stroke-width="12" stroke-linecap="round" class="gauge-arc {{ $t[0] }}"
                                stroke-dasharray="{{ round($K, 2) }}" style="--len: {{ round($K, 2) }}; --to: {{ round($K * (1 - $s['skor'] / 100), 2) }}"/>
                    </svg>
                    <span class="absolute inset-0 grid place-items-center text-2xl font-extrabold {{ $t[1] }}" data-count="{{ $s['skor'] }}">{{ $s['skor'] }}</span>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5 font-bold"><x-icon name="pin" class="h-4 w-4 shrink-0 text-muted"/><span class="truncate">{{ $s['area']->nama }}</span></div>
                    <span class="badge mt-1.5 {{ $t[3] }}">{{ $lbl }}</span>
                    <div class="mt-1.5 text-xs text-muted">{{ $s['jumlah'] }} temuan · penalti {{ $s['penalti'] }}</div>
                </div>
            </div>

            <div class="mt-5 space-y-3">
                @foreach($s['kategori'] as $j => $k)
                    @php $kt = $tone($k['skor']); @endphp
                    <div>
                        <div class="flex justify-between text-xs"><span>{{ $k['nama'] }} <span class="text-muted">({{ $k['jumlah'] }})</span></span><span class="font-semibold {{ $kt[1] }}">{{ $k['skor'] }}</span></div>
                        <div class="mt-1 h-2 overflow-hidden rounded-full bg-line"><div class="bar-fill h-full rounded-full {{ $kt[2] }}" style="--w: {{ $k['skor'] }}%; --d: {{ .25 + $j * .08 }}s"></div></div>
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach
</div>

{{-- ===== Peta panas 5R ===== --}}
<section class="reveal mt-8">
    <h2 class="text-lg font-bold sm:text-xl">Peta panas 5R</h2>
    <p class="mt-1 text-sm text-muted">Skor tiap kategori di setiap area. Warna lebih merah berarti perlu perhatian.</p>
    <div class="pop card mt-3 overflow-x-auto p-3 sm:p-4">
        <table class="w-full min-w-[300px] border-separate border-spacing-1 sm:border-spacing-1.5 text-center text-sm">
            <thead>
                <tr><th class="w-14 text-left text-xs font-semibold text-muted sm:w-24"></th>
                    @foreach($skor as $s)<th class="truncate px-1 text-xs font-semibold">{{ $s['area']->nama }}</th>@endforeach</tr>
            </thead>
            <tbody>
                @foreach($namaKategori as $r => $nm)
                    <tr>
                        <th class="text-left text-xs font-semibold sm:text-sm">{{ $nm }}</th>
                        @foreach($skor as $c => $s)
                            @php $k = $s['kategori'][$r]; $kt = $tone($k['skor']); @endphp
                            <td class="pop rounded-lg px-1 py-2.5 sm:px-2 {{ $kt[3] }}" style="--d: {{ .05 * ($r + $c) }}s" title="{{ $s['area']->nama }} · {{ $nm }}: {{ $k['jumlah'] }} temuan, penalti {{ $k['penalti'] }}">
                                <div class="text-base font-bold leading-none">{{ $k['skor'] }}</div>
                                <div class="mt-0.5 text-[10px] opacity-75">{{ $k['jumlah'] }} temuan</div>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
@endif

{{-- ===== Rumus ===== --}}
<details class="card mt-6 p-5 text-sm text-muted">
    <summary class="flex cursor-pointer list-none items-center justify-between gap-2 font-semibold text-ink">Rumus penalti per temuan <x-icon name="chevron-right" class="h-4 w-4 text-muted"/></summary>
    <div class="mt-3 flex flex-wrap gap-2">
        <span class="badge bg-brand-50 text-brand">Ringan {{ $bobot['ringan'] }}</span>
        <span class="badge bg-accent-50 text-accent-ink">Sedang {{ $bobot['sedang'] }}</span>
        <span class="badge bg-red-50 text-red-700">Berat {{ $bobot['berat'] }}</span>
        <span class="badge bg-slate-100 text-slate-700">+{{ $bobot['telat'] }} bila terlambat / dieskalasi</span>
    </div>
    <p class="mt-3">Label: 90 ke atas Baik, 75–89 Cukup, di bawah 75 Perlu perhatian.</p>
</details>
@endsection

@push('scripts')
<script>
(function () {
    var root = document.documentElement;
    if (!root.classList.contains('anim-ready')) return;
    var els = [].slice.call(document.querySelectorAll('.reveal'));
    function countUp(el) {
        var to = parseFloat(el.getAttribute('data-count')), dur = 1300, t0 = null;
        el.textContent = '0';
        function step(t) {
            if (!t0) t0 = t;
            var p = Math.min((t - t0) / dur, 1), e = 1 - Math.pow(1 - p, 3);
            el.textContent = Math.round(to * e);
            if (p < 1) requestAnimationFrame(step); else el.textContent = to;
        }
        requestAnimationFrame(step);
    }
    function go(el) {
        if (el.classList.contains('go')) return;
        el.classList.add('go');
        [].forEach.call(el.querySelectorAll('[data-count]'), countUp);
        if (el.hasAttribute('data-count')) countUp(el);
    }
    if (!('IntersectionObserver' in window)) { els.forEach(go); return; }
    var io = new IntersectionObserver(function (es) {
        es.forEach(function (e) { if (e.isIntersecting) { go(e.target); io.unobserve(e.target); } });
    }, { threshold: 0.15 });
    els.forEach(function (el) { io.observe(el); });
    // jaring pengaman: bila observer tidak pernah terpicu, tampilkan semuanya
    setTimeout(function () { if (!document.querySelector('.reveal.go')) els.forEach(go); }, 5000);
})();
</script>
@endpush
