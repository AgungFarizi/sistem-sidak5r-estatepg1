@extends('layouts.app')
@section('title', $temuan->no_tiket)
@section('content')
@php
    $u = auth()->user();
    $pelapor = $temuan->mandor_id === $u->id;
    $kabagArea = $u->role === 'kabag' && $temuan->area->kabag_id === $u->id;
    $pending = $temuan->perpanjangan->firstWhere('status', 'menunggu');
@endphp
<a href="{{ route('temuan.index') }}" class="mb-4 inline-flex items-center gap-1 text-sm text-muted hover:text-ink"><x-icon name="arrow-left"/> Kembali ke daftar</a>

<div class="grid gap-6 lg:grid-cols-3">
<div class="space-y-6 lg:col-span-2">

    <section class="card border-t-4 border-t-brand p-5 sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <div class="text-sm text-muted">{{ $temuan->no_tiket }}</div>
                <h1 class="text-xl font-bold sm:text-2xl">{{ $temuan->areaLabel() }} · {{ $temuan->kategori->nama }}</h1>
            </div>
            <div class="flex flex-wrap gap-2">
                <span class="badge {{ $temuan->statusClass() }}">{{ $temuan->statusLabel() }}</span>
                @if($temuan->pernah_eskalasi)<span class="badge bg-red-50 text-red-700">Terlambat / Eskalasi</span>@endif
            </div>
        </div>
        <p class="mt-4 whitespace-pre-line text-sm leading-relaxed">{{ $temuan->deskripsi }}</p>
        <dl class="mt-5 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
            <div><dt class="text-muted">Area / lokasi</dt><dd class="font-medium">{{ $temuan->area->nama }} / {{ $temuan->lokasi?->nama ?? '-' }}</dd></div>
            <div><dt class="text-muted">Pelapor</dt><dd class="font-medium">{{ $temuan->mandor->name }}</dd></div>
            <div><dt class="text-muted">Tanggal temuan</dt><dd class="font-medium">{{ $temuan->tanggal_temuan->format('d/m/Y H:i') }}</dd></div>
            <div><dt class="text-muted">Tingkat keparahan</dt><dd><span class="badge {{ $temuan->severityClass() }}">{{ $temuan->severityLabel() }}</span></dd></div>
            <div><dt class="text-muted">Deadline (jam kerja)</dt><dd class="font-medium {{ $temuan->isOverdue() ? 'text-red-700' : '' }}">{{ $temuan->deadline_terbaru->format('d/m/Y H:i') }}@if($temuan->deadline_terbaru->ne($temuan->deadline_awal)) <span class="text-xs font-normal text-muted">(awal {{ $temuan->deadline_awal->format('d/m H:i') }})</span>@endif</dd></div>
            <div><dt class="text-muted">PIC</dt><dd class="font-medium">{{ $temuan->pics->pluck('nama')->join(', ') ?: '-' }}</dd></div>
            <div><dt class="text-muted">Kabag</dt><dd class="font-medium">{{ $temuan->area->kabag?->name ?? '-' }}</dd></div>
            @if($temuan->ditutup_at)<div><dt class="text-muted">Ditutup</dt><dd class="font-medium">{{ $temuan->ditutup_at->format('d/m/Y H:i') }} oleh {{ $temuan->penutup?->name }}</dd></div>@endif
        </dl>
    </section>

    <section class="card p-5 sm:p-6">
        <h2 class="font-semibold">Foto sebelum</h2>
        <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3">
            @forelse($temuan->fotoSebelum as $f)
                <a href="{{ $f->url() }}" data-image-preview aria-label="Lihat foto sebelum dalam ukuran penuh" class="block overflow-hidden rounded-xl border border-line"><img src="{{ $f->url() }}" alt="Foto sebelum" class="aspect-square w-full object-cover" loading="lazy"></a>
            @empty
                <p class="col-span-full text-sm text-muted">{{ $temuan->status === 'closed' ? 'Foto sudah dihapus sesuai kebijakan masa simpan.' : 'Tidak ada foto.' }}</p>
            @endforelse
        </div>
    </section>

    <section class="card p-5 sm:p-6">
        <h2 class="font-semibold">Foto sesudah perbaikan</h2>
        <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3">
            @forelse($temuan->fotoSesudah as $f)
                <a href="{{ $f->url() }}" data-image-preview aria-label="Lihat foto sesudah dalam ukuran penuh" class="block overflow-hidden rounded-xl border border-line"><img src="{{ $f->url() }}" alt="Foto sesudah" class="aspect-square w-full object-cover" loading="lazy"><span class="block truncate px-2 py-1 text-xs text-muted">{{ $f->uploader }}</span></a>
            @empty
                <p class="col-span-full text-sm text-muted">{{ $temuan->status === 'closed' ? 'Foto sudah dihapus sesuai kebijakan masa simpan.' : 'Belum ada foto perbaikan dari PIC.' }}</p>
            @endforelse
        </div>
        @foreach($temuan->tindakLanjut as $tl)
            <div class="mt-4 rounded-xl bg-pill p-3 text-sm">
                <div class="text-xs text-muted">{{ $tl->created_at->format('d/m/Y H:i') }} · {{ $tl->pic?->nama ?? $tl->user?->name }}</div>
                @if($tl->catatan)<div>{{ $tl->catatan }}</div>@endif
                @if($tl->hasil_verifikasi)<div class="mt-1 font-medium {{ $tl->hasil_verifikasi === 'setuju' ? 'text-brand' : 'text-red-700' }}">Verifikasi: {{ $tl->hasil_verifikasi === 'setuju' ? 'Disetujui' : 'Ditolak' }}@if($tl->catatan_verifikasi) · {{ $tl->catatan_verifikasi }}@endif</div>@endif
            </div>
        @endforeach
    </section>

    <section class="card p-5 sm:p-6">
        <h2 class="font-semibold">Riwayat</h2>
        <ol class="mt-3 space-y-3 border-l-2 border-line pl-4">
            @foreach($temuan->logs as $l)
                <li class="relative text-sm"><span class="absolute -left-[21px] top-1.5 h-2.5 w-2.5 rounded-full bg-brand"></span>
                    <div class="font-medium capitalize">{{ $l->aksi }}</div>
                    @if($l->catatan)<div class="text-muted">{{ $l->catatan }}</div>@endif
                    <div class="text-xs text-muted">{{ $l->created_at->format('d/m/Y H:i') }}@if($l->user) · {{ $l->user->name }}@endif</div>
                </li>
            @endforeach
        </ol>
    </section>
</div>

<aside class="space-y-6">

    @if($pelapor && $temuan->status === 'menunggu_verifikasi')
    <section class="card border-t-4 border-t-accent p-5">
        <h2 class="font-semibold">Verifikasi perbaikan</h2>
        <p class="mt-1 text-sm text-muted">Bandingkan foto sebelum dan sesudah. Hanya Anda sebagai pelapor yang dapat menutup temuan ini.</p>
        <form method="POST" action="{{ route('temuan.verifikasi', $temuan) }}" class="mt-4 space-y-3">
            @csrf
            <label class="flex items-center gap-2 rounded-lg border border-line p-3 text-sm has-[:checked]:border-brand has-[:checked]:bg-brand-50"><input type="radio" name="hasil" value="setuju" class="text-brand focus:ring-brand" required> Sesuai, tutup temuan</label>
            <label class="flex items-center gap-2 rounded-lg border border-line p-3 text-sm has-[:checked]:border-red-500 has-[:checked]:bg-red-50"><input type="radio" name="hasil" value="tolak" class="text-red-600 focus:ring-red-500"> Belum sesuai, kembalikan ke PIC</label>
            <textarea name="catatan" rows="2" class="input" placeholder="Catatan (wajib bila menolak)">{{ old('catatan') }}</textarea>
            <button class="btn-primary w-full">Simpan keputusan</button>
        </form>
    </section>
    @endif

    @if($kabagArea && $temuan->status === 'eskalasi_kabag')
    <section class="card border-t-4 border-t-red-500 p-5">
        <h2 class="font-semibold">Tindakan Kabag</h2>
        <p class="mt-1 text-sm text-muted">Temuan ini melewati deadline dan diteruskan kepada Anda.</p>
        <div class="mt-4 space-y-2">
            <form method="POST" action="{{ route('kabag.perintah', $temuan) }}">@csrf<button class="btn-outline w-full justify-start"><x-icon name="send"/> Perintahkan PIC segera</button></form>

            <details class="rounded-lg border border-line"><summary class="cursor-pointer px-4 py-2.5 text-sm font-medium">Ganti PIC</summary>
                <form method="POST" action="{{ route('kabag.ganti-pic', $temuan) }}" class="space-y-2 border-t border-line p-4">@csrf
                    @foreach($semuaPic as $p)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="pic_ids[]" value="{{ $p->id }}" @checked($temuan->pics->contains($p->id)) class="rounded border-line text-brand focus:ring-brand"> {{ $p->nama }}</label>@endforeach
                    <button class="btn-primary w-full">Simpan &amp; kirim ulang WA</button>
                </form>
            </details>

            <details class="rounded-lg border border-line"><summary class="cursor-pointer px-4 py-2.5 text-sm font-medium">Ajukan perpanjangan deadline</summary>
                @if($pending)
                    <p class="border-t border-line p-4 text-sm text-accent-ink">Pengajuan {{ $pending->tambahan_jam }} jam kerja sedang menunggu persetujuan K3.</p>
                @else
                <form method="POST" action="{{ route('kabag.perpanjangan', $temuan) }}" class="space-y-2 border-t border-line p-4">@csrf
                    <p class="text-xs text-muted">Kabag tidak dapat memperpanjang sendiri. K3 yang menyetujui.</p>
                    <input type="number" name="tambahan_jam" min="1" max="72" class="input" placeholder="Tambahan (jam kerja)" required>
                    <textarea name="alasan" rows="2" class="input" placeholder="Alasan (wajib)" required></textarea>
                    <button class="btn-primary w-full">Kirim pengajuan ke K3</button>
                </form>
                @endif
            </details>

            <details class="rounded-lg border border-line"><summary class="cursor-pointer px-4 py-2.5 text-sm font-medium">Unggah foto perbaikan sendiri</summary>
                <form method="POST" action="{{ route('kabag.upload', $temuan) }}" enctype="multipart/form-data" class="space-y-3 border-t border-line p-4">@csrf
                    @include('partials.foto-input', ['max' => 5])
                    <textarea name="catatan" rows="2" class="input" placeholder="Catatan (opsional)"></textarea>
                    <button class="btn-primary w-full">Kirim untuk diverifikasi</button>
                </form>
            </details>
        </div>
    </section>
    @elseif($kabagArea && $pending)
        <section class="card p-5 text-sm text-accent-ink">Pengajuan perpanjangan {{ $pending->tambahan_jam }} jam kerja menunggu persetujuan K3.</section>
    @endif

    @if($pending && $u->role === 'admin')
        <section class="card border-t-4 border-t-accent p-5 text-sm">
            <div class="font-semibold">Ada pengajuan perpanjangan</div>
            <p class="mt-1 text-muted">{{ $pending->pengaju->name }}: +{{ $pending->tambahan_jam }} jam kerja. {{ $pending->alasan }}</p>
            <a href="{{ route('perpanjangan.index') }}" class="btn-outline mt-3 w-full">Buka halaman persetujuan</a>
        </section>
    @endif

    @if($pelapor || $kabagArea || $u->role === 'admin')
    <section class="card p-5">
        <h2 class="font-semibold">Link untuk PIC</h2>
        <p class="mt-1 text-xs text-muted">Link ini juga dikirim lewat WhatsApp. PIC mengunggah foto tanpa login.</p>
        <input id="pic-link" readonly value="{{ $temuan->picUrl() }}" class="input mt-3 text-xs">
        <button type="button" data-copy="#pic-link" class="btn-outline mt-2 w-full">Salin link</button>
    </section>
    @endif

    @if($notif->isNotEmpty())
    <section class="card p-5">
        <h2 class="font-semibold">Log WhatsApp</h2>
        <ul class="mt-3 space-y-2 text-xs">
            @foreach($notif as $n)
                <li class="flex items-start justify-between gap-2 border-b border-line pb-2 last:border-0">
                    <span class="min-w-0"><span class="block truncate font-medium">{{ $n->jenis }} → {{ $n->tujuan }}</span><span class="text-muted">{{ $n->created_at->format('d/m H:i') }}@if($n->error && $n->status === 'gagal') · {{ \Illuminate\Support\Str::limit($n->error, 60) }}@endif</span></span>
                    <span class="badge {{ ['terkirim' => 'bg-brand-50 text-brand', 'gagal' => 'bg-red-50 text-red-700', 'antri' => 'bg-slate-100 text-slate-700'][$n->status] ?? '' }}">{{ $n->status }}</span>
                </li>
            @endforeach
        </ul>
    </section>
    @endif
</aside>
</div>
@endsection
