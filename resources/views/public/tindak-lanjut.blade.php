@extends('layouts.app')
@section('title', 'Perbaikan ' . $temuan->no_tiket)
@section('content')
<div class="mx-auto max-w-xl">
    <div class="text-center">
        <div class="text-sm text-muted">{{ $temuan->no_tiket }}</div>
        <h1 class="mt-1 text-2xl font-bold sm:text-3xl">Perbaikan temuan 5R</h1>
        <p class="mt-2 text-sm text-muted">{{ $temuan->areaLabel() }} · {{ $temuan->kategori->nama }}</p>
    </div>

    <section class="card mt-6 border-t-4 border-t-accent p-5">
        @if($temuan->fotoSebelum->isNotEmpty())
            <div class="mb-4">
                <h2 class="mb-2 text-sm font-semibold">Foto temuan ({{ $temuan->fotoSebelum->count() }})</h2>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                    @foreach($temuan->fotoSebelum as $urutan => $foto)
                        <a href="{{ $foto->url() }}" data-image-preview aria-label="Lihat foto temuan {{ $urutan + 1 }} dalam ukuran penuh" class="overflow-hidden rounded-xl border border-line bg-pill">
                            <img src="{{ $foto->url() }}" alt="Foto temuan {{ $urutan + 1 }}" class="h-36 w-full object-cover" loading="lazy">
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
        <p class="whitespace-pre-line text-sm leading-relaxed">{{ $temuan->deskripsi }}</p>
        <div class="mt-4 flex flex-wrap items-center gap-2 text-xs">
            <span class="badge {{ $temuan->severityClass() }}">{{ $temuan->severityLabel() }}</span>
            <span class="badge {{ $temuan->statusClass() }}">{{ $temuan->statusLabel() }}</span>
            <span class="{{ $temuan->isOverdue() ? 'font-semibold text-red-700' : 'text-muted' }}">Deadline {{ $temuan->deadline_terbaru->format('d/m/Y H:i') }}</span>
        </div>
        <div class="mt-2 text-xs text-muted">Pelapor: {{ $temuan->mandor->name }}</div>
    </section>

    @if($temuan->status === 'closed')
        <div class="card mt-5 p-6 text-center text-sm"><span class="badge bg-brand-50 text-brand">Closed</span><p class="mt-2">Temuan ini sudah selesai dan ditutup. Terima kasih.</p></div>
    @elseif($temuan->status === 'menunggu_verifikasi')
        <div class="card mt-5 p-6 text-center text-sm"><span class="badge bg-accent-50 text-accent-ink">Menunggu verifikasi</span><p class="mt-2">Foto perbaikan sudah diterima dan sedang diverifikasi auditor {{ $temuan->mandor->name }}.</p></div>
    @else
        @if($temuan->status === 'revisi')
            <div class="mt-5 rounded-xl border border-orange-200 bg-orange-50 px-4 py-3 text-sm text-orange-800"><strong>Perlu revisi.</strong> {{ $temuan->tindakLanjut->first()?->catatan_verifikasi }}</div>
        @endif
        <form method="POST" action="{{ route('pic.store', $temuan->token) }}" enctype="multipart/form-data" class="card mt-5 space-y-4 p-5">
            @csrf
            <h2 class="font-semibold">Kirim foto perbaikan</h2>
            <div>
                <label class="label" for="pic_id">Nama Anda</label>
                <select id="pic_id" name="pic_id" class="input" required>
                    <option value="">Pilih nama</option>
                    @foreach($temuan->pics as $p)<option value="{{ $p->id }}" @selected(old('pic_id') == $p->id)>{{ $p->nama }}</option>@endforeach
                </select>
            </div>
            <div><span class="label">Foto setelah diperbaiki</span>@include('partials.foto-input', ['max' => 3, 'picMode' => true])</div>
            <div><label class="label" for="catatan">Catatan (opsional)</label><textarea id="catatan" name="catatan" rows="2" class="input" placeholder="Contoh: lantai sudah dibersihkan">{{ old('catatan') }}</textarea></div>
            <button class="btn-primary w-full bg-blue-600 hover:bg-blue-700"><x-icon name="upload"/> Kirim foto perbaikan</button>
        </form>
    @endif
</div>
@endsection
