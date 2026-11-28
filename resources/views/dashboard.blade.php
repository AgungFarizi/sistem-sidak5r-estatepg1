@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
@php
    $u = auth()->user();
    $isMandor = $u->isRole('mandor');
    $bisaBuat = $u->isRole('mandor');

    // Sapaan (tampilan saja)
    $jam = now()->hour;
    $salam = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));
    $namaDepan = \Illuminate\Support\Str::of($u->name)->trim()->before(' ');
    $tanggal = now()->locale('id')->translatedFormat('l, d F Y');
    $nVerif = $perluVerifikasi->count();

    // [label, jumlah, border atas, chip ikon, ikon, query, warna batang, keterangan singkat]
    $kartu = [
        ['Dikirim ke PIC', $hitung['dikirim_ke_pic'] ?? 0, 'border-t-sky-500', 'bg-sky-50 text-sky-700', 'send', ['status' => 'dikirim_ke_pic'], 'bg-sky-500', 'Menunggu PIC memperbaiki'],
        ['Menunggu Verifikasi', $hitung['menunggu_verifikasi'] ?? 0, 'border-t-accent', 'bg-accent-50 text-accent-ink', 'clock', ['status' => 'menunggu_verifikasi'], 'bg-accent', 'Perlu diperiksa pelapor'],
        ['Eskalasi ke Kabag', $hitung['eskalasi_kabag'] ?? 0, 'border-t-red-500', 'bg-red-50 text-red-700', 'alert', ['status' => 'eskalasi_kabag'], 'bg-red-500', 'Melewati deadline'],
        ['Closed', $hitung['closed'] ?? 0, 'border-t-brand', 'bg-brand-50 text-brand', 'check', ['status' => 'closed'], 'bg-brand', 'Sudah selesai'],
    ];
    $totalKartu = array_sum(array_column($kartu, 1));
@endphp

{{-- ===== Banner sapaan + aksi utama ===== --}}
<section class="hero-card rise overflow-hidden rounded-3xl p-5 text-white sm:p-8">
    <svg class="hero-silhouette pointer-events-none absolute -right-6 z-0 hidden h-56 w-auto text-white/10 sm:block sm:h-64 lg:h-72" viewBox="0 0 200 300" aria-hidden="true" focusable="false">
        <g fill="currentColor">
            <path d="M100 118C87 84 90 42 100 4c10 38 13 80 0 114z"/>
            <path d="M94 120C70 100 54 68 50 30c26 16 46 48 52 90z"/>
            <path d="M106 120c24-20 40-52 44-90-26 16-46 48-52 90z"/>
            <path d="M90 124C62 116 34 100 14 70c32 4 62 24 82 54z"/>
            <path d="M110 124c28-8 56-24 76-54-32 4-62 24-82 54z"/>
            <ellipse cx="100" cy="200" rx="64" ry="90"/>
        </g>
    </svg>
    <div class="relative z-10">
        <p class="inline-flex rounded-full border border-amber-100/25 bg-amber-100/10 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.14em] text-amber-100">{{ $tanggal }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight sm:text-4xl">{{ $salam }}, {{ $namaDepan }}</h1>
        <p class="mt-2 max-w-xl text-sm leading-relaxed text-white/85 sm:text-base">
            @if($isMandor)
                Catat setiap temuan, tuntaskan setiap perbaikan, dan jaga tempat kerja tetap rapi dan aman.
            @else
                Portal pengelolaan data pengguna dan monitoring kegiatan <strong class="text-white">SIDAK 5R</strong> yang dilengkapi dengan informasi hasil inspeksi serta perkembangan kondisi area kerja.
            @endif
        </p>

        @if($bisaBuat)
            <div class="mt-5 flex flex-col gap-3 sm:flex-row sm:items-center">
                <a href="{{ route('temuan.create') }}" class="btn-create"><x-icon name="camera" class="h-5 w-5"/> Buat temuan baru</a>
                <a href="{{ route('penilaian.create') }}" class="btn-accent min-h-12 rounded-xl px-5 text-base"><x-icon name="star" class="h-5 w-5"/> Beri nilai 5R</a>
                <a href="{{ route('temuan.index') }}" class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-xl px-4 text-sm font-semibold text-white/90 hover:bg-white/10 hover:text-white">Lihat semua temuan <x-icon name="arrow-right" class="h-4 w-4"/></a>
            </div>
        @endif

        @if($isMandor)
            {{-- Alur singkat supaya mandor selalu tahu langkah berikutnya --}}
            <ol class="mt-6 grid grid-cols-3 gap-2 rounded-2xl bg-white/10 p-3 text-center text-[11px] leading-tight text-white/90 sm:text-xs">
                @foreach(['Foto & laporkan temuan', 'PIC kirim foto perbaikan', 'Anda verifikasi hasilnya'] as $i => $langkah)
                    <li class="flex flex-col items-center gap-1.5">
                        <span class="grid h-7 w-7 place-items-center rounded-full bg-white text-sm font-bold text-brand">{{ $i + 1 }}</span>
                        <span>{{ $langkah }}</span>
                    </li>
                @endforeach
            </ol>
        @endif
    </div>
</section>

{{-- ===== Perlu tindakan Anda ===== --}}
@if($perluVerifikasi->isNotEmpty())
<section class="rise mt-6 overflow-hidden rounded-2xl border border-accent/60 bg-accent-50 shadow-sm" style="animation-delay:.05s" aria-labelledby="judul-verifikasi">
    <div class="flex items-center gap-3 px-4 py-4 sm:px-5">
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-accent text-ink"><x-icon name="clock" class="h-5 w-5"/></span>
        <div class="min-w-0">
            <h2 id="judul-verifikasi" class="font-bold text-accent-ink">{{ $nVerif }} temuan menunggu verifikasi Anda</h2>
            <p class="text-xs text-accent-ink/80 sm:text-sm">PIC sudah mengirim foto perbaikan. Periksa, lalu setujui atau tolak.</p>
        </div>
    </div>
    <ul class="divide-y divide-accent/25 border-t border-accent/30 bg-white/70">
        @foreach($perluVerifikasi as $t)
            <li>
                <a href="{{ route('temuan.show', $t) }}" class="flex items-center justify-between gap-3 px-4 py-3 transition hover:bg-white sm:px-5">
                    <span class="min-w-0">
                        <span class="block text-sm font-bold">{{ $t->no_tiket }}</span>
                        <span class="flex items-center gap-1 truncate text-xs text-muted"><x-icon name="pin" class="h-3.5 w-3.5 shrink-0"/> {{ $t->areaLabel() }}</span>
                    </span>
                    <span class="inline-flex shrink-0 items-center gap-1.5 rounded-lg bg-blue-600 px-3.5 py-2.5 text-sm font-semibold text-white"> Verifikasi <x-icon name="arrow-right" class="h-4 w-4"/></span>
                </a>
            </li>
        @endforeach
    </ul>
</section>
@endif

@if($overdue > 0)
    <a href="{{ route('temuan.index', ['overdue' => 1]) }}" class="rise mt-4 flex items-center gap-3 rounded-2xl border border-red-200 bg-red-50 px-4 py-3.5 text-sm text-red-700 transition hover:bg-red-100" style="animation-delay:.08s">
        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-red-100"><x-icon name="alert" class="h-5 w-5"/></span>
        <span class="min-w-0 flex-1"><strong>{{ $overdue }} temuan melewati deadline.</strong> <span class="hidden sm:inline">Ketuk untuk melihat daftarnya.</span></span>
        <x-icon name="chevron-right" class="h-5 w-5 shrink-0"/>
    </a>
@endif

{{-- ===== Ringkasan ===== --}}
<div class="mt-8 flex items-end justify-between gap-3">
    <h2 class="text-lg font-bold sm:text-xl">Ringkasan Temuan</h2>
    <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand">{{ $u->role_label }}</span>
</div>

<div class="mt-3 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
    @foreach($kartu as $i => [$label, $n, $border, $chip, $icon, $q, $warnaBatang, $ket])
        <a href="{{ route('temuan.index', $q) }}" class="stat-card rise {{ $border }} {{ ($q['status'] === 'menunggu_verifikasi' && $n > 0 && $isMandor) ? 'ring-2 ring-accent/60' : '' }}" style="animation-delay: {{ .1 + $i * .05 }}s">
            <div class="flex items-center justify-between">
                <span class="grid h-10 w-10 place-items-center rounded-xl sm:h-11 sm:w-11 {{ $chip }}"><x-icon :name="$icon" class="h-5 w-5"/></span>
                <x-icon name="chevron-right" class="h-4 w-4 text-muted/60"/>
            </div>
            <div class="mt-3 text-3xl font-bold leading-none sm:mt-4 sm:text-4xl">{{ $n }}</div>
            <div class="mt-1.5 text-sm font-semibold leading-tight">{{ $label }}</div>
            <div class="mt-0.5 text-xs leading-snug text-muted">{{ $ket }}</div>
        </a>
    @endforeach
</div>

@if($totalKartu > 0)
    <div class="card mt-3 p-4 sm:mt-4" aria-label="Sebaran status temuan">
        <div class="flex h-2.5 overflow-hidden rounded-full bg-line">
            @foreach($kartu as [$label, $n, , , , , $warnaBatang])
                @if($n > 0)<div class="{{ $warnaBatang }}" style="width: {{ round($n / $totalKartu * 100, 1) }}%" title="{{ $label }}: {{ $n }}"></div>@endif
            @endforeach
        </div>
        <div class="mt-2.5 flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted">
            @foreach($kartu as [$label, $n, , , , , $warnaBatang])
                <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full {{ $warnaBatang }}"></span>{{ $label }} <strong class="text-ink">{{ $n }}</strong></span>
            @endforeach
        </div>
    </div>
@endif

{{-- ===== Nilai 5R manual (1-5) per lokasi ===== --}}
@php
    $semuaLokasi = $nilai->flatMap(fn ($a) => $a['lokasi']);
    $nNaik = $semuaLokasi->where('arah', 'naik')->count();
    $nTurun = $semuaLokasi->where('arah', 'turun')->count();
@endphp
@if($nilai->isNotEmpty())
<div class="mt-8 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h2 class="text-lg font-bold sm:text-xl">{{ $isMandor ? 'Nilai 5R lokasi Anda' : 'Nilai 5R per area' }}</h2>
        <p class="mt-0.5 text-xs text-muted sm:text-sm">Skala nilai 1-5, diisi manual oleh Mandor. Perubahan dibandingkan dengan penilaian sebelumnya.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
        <span class="badge bg-brand-50 text-brand"><x-icon name="arrow-up" class="h-3.5 w-3.5"/> {{ $nNaik }} naik</span>
        <span class="badge bg-red-50 text-red-700"><x-icon name="arrow-down" class="h-3.5 w-3.5"/> {{ $nTurun }} turun</span>
        <a href="{{ route('penilaian.index') }}" class="inline-flex items-center gap-1 text-sm text-brand hover:underline">Lihat detail <x-icon name="arrow-right" class="h-4 w-4"/></a>
    </div>
</div>

@if($isMandor)
    <div class="mt-3 grid gap-3 sm:grid-cols-3 sm:gap-4">
        @foreach($nilai->first()['lokasi'] as $lokasiIndex => $s)
            @include('partials.kartu-lokasi', ['s' => $s, 'animasiDelay' => $lokasiIndex * 65])
        @endforeach
    </div>
    <a href="{{ route('penilaian.create') }}" class="btn-accent mt-3 w-full sm:w-auto"><x-icon name="star"/> Beri nilai 5R</a>
@else
    <div class="mt-3 grid gap-3 sm:grid-cols-3 sm:gap-4">
        @foreach($nilai as $areaIndex => $a)
            @include('partials.kartu-area', ['a' => $a, 'animasiDelay' => $areaIndex * 75])
        @endforeach
    </div>
@endif
@endif

{{-- ===== Temuan terbaru ===== --}}
<div class="mt-8 flex items-end justify-between gap-3">
    <h2 class="text-lg font-bold sm:text-xl">Temuan terbaru</h2>
    <a href="{{ route('temuan.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-brand hover:underline">Semua temuan <x-icon name="arrow-right" class="h-4 w-4"/></a>
</div>
<div class="mt-3 space-y-3 pb-20 sm:pb-0">
    @forelse($recent as $t)
        @php $foto = $t->fotoSebelum->first(); $telat = $t->isOverdue(); @endphp
        <a href="{{ route('temuan.show', $t) }}" class="group card flex items-center gap-3 p-3 transition hover:-translate-y-0.5 hover:border-brand/40 hover:shadow-md sm:gap-4 sm:p-4">
            <div class="h-[72px] w-[72px] shrink-0 overflow-hidden rounded-xl bg-pill sm:h-24 sm:w-24">
                @if($foto)<img src="{{ $foto->url() }}" alt="Foto temuan {{ $t->no_tiket }}" class="h-full w-full object-cover" loading="lazy">@else<div class="grid h-full place-items-center text-muted"><x-icon name="camera" class="h-6 w-6"/></div>@endif
            </div>
            <div class="min-w-0 flex-1">
                <div class="flex items-center justify-between gap-2">
                    <span class="truncate text-xs font-semibold text-muted">{{ $t->no_tiket }}</span>
                    <span class="badge {{ $t->statusClass() }}">{{ $t->statusLabel() }}</span>
                </div>
                <div class="mt-0.5 truncate font-semibold">{{ $t->areaLabel() }} · {{ $t->kategori->nama }}</div>
                <div class="line-clamp-1 text-sm text-muted">{{ $t->deskripsi }}</div>
                <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs">
                    <span class="badge {{ $t->severityClass() }}">{{ $t->severityLabel() }}</span>
                    <span class="inline-flex items-center gap-1 {{ $telat ? 'font-semibold text-red-700' : 'text-muted' }}"><x-icon name="clock" class="h-3.5 w-3.5"/> {{ $t->deadline_terbaru->format('d/m H:i') }}</span>
                    @if($t->pernah_eskalasi)<span class="badge bg-red-50 text-red-700">Terlambat / Eskalasi</span>@endif
                    @unless($isMandor)<span class="text-muted">{{ $t->mandor->name }}</span>@endunless
                </div>
            </div>
            <x-icon name="chevron-right" class="hidden h-5 w-5 shrink-0 text-muted/50 transition group-hover:translate-x-0.5 group-hover:text-brand sm:block"/>
        </a>
    @empty
        <div class="card px-6 py-10 text-center">
            <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-brand-50 text-brand"><x-icon name="inbox" class="h-7 w-7"/></span>
            <p class="mt-3 font-semibold">Belum ada temuan</p>
            <p class="mt-1 text-sm text-muted">Temuan yang dilaporkan akan muncul di sini.</p>
            @if($bisaBuat)<a class="btn-primary mt-4" href="{{ route('temuan.create') }}"><x-icon name="camera"/> Buat temuan pertama</a>@endif
        </div>
    @endforelse
</div>

{{-- Tombol cepat di HP: tetap terlihat saat halaman di-scroll --}}
@if($bisaBuat)
    <a href="{{ route('temuan.create') }}" class="btn-create fixed bottom-4 right-4 z-30 h-14 rounded-2xl px-5 text-base shadow-xl shadow-red-950/30 sm:hidden" style="margin-bottom: env(safe-area-inset-bottom)" aria-label="Buat temuan baru">
        <x-icon name="plus" class="h-5 w-5"/> Buat temuan
    </a>
@endif
@endsection
