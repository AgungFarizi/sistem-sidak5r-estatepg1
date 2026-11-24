@extends('layouts.app')
@section('title', 'Persetujuan Perpanjangan')
@section('content')
<h1 class="text-2xl font-bold">Persetujuan Perpanjangan Deadline</h1>
<p class="mt-1 text-sm text-muted">Kabag tidak dapat memperpanjang sendiri. Pengajuan diputuskan oleh K3 / Admin.</p>

<div class="mt-6 space-y-4">
    @forelse($menunggu as $p)
        <section class="card border-t-4 border-t-accent p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <a href="{{ route('temuan.show', $p->temuan) }}" class="font-semibold text-brand hover:underline">{{ $p->temuan->no_tiket }} · {{ $p->temuan->area->nama }}</a>
                    <div class="mt-1 text-sm">Diajukan <strong>{{ $p->pengaju->name }}</strong>: tambahan <strong>{{ $p->tambahan_jam }} jam kerja</strong></div>
                    <p class="mt-1 text-sm text-muted">{{ $p->alasan }}</p>
                </div>
                <span class="text-xs text-muted">{{ $p->created_at->format('d/m/Y H:i') }}</span>
            </div>
            <form method="POST" action="{{ route('perpanjangan.putuskan', $p) }}" class="mt-4 flex flex-col gap-2 sm:flex-row">
                @csrf
                <input name="catatan" class="input flex-1" placeholder="Catatan keputusan (opsional)">
                <button name="keputusan" value="setuju" class="btn-primary">Setujui</button>
                <button name="keputusan" value="tolak" class="btn-outline">Tolak</button>
            </form>
        </section>
    @empty
        <div class="card p-10 text-center text-sm text-muted">Tidak ada pengajuan yang menunggu keputusan.</div>
    @endforelse
</div>

@if($riwayat->isNotEmpty())
<h2 class="mt-10 text-lg font-bold">Riwayat keputusan</h2>
<div class="card mt-3 divide-y divide-line">
    @foreach($riwayat as $p)
        <div class="flex flex-wrap items-center justify-between gap-2 p-4 text-sm">
            <span><a href="{{ route('temuan.show', $p->temuan) }}" class="font-semibold hover:underline">{{ $p->temuan->no_tiket }}</a> · {{ $p->tambahan_jam }} jam · {{ $p->pengaju->name }}</span>
            <span class="badge {{ $p->status === 'disetujui' ? 'bg-brand-50 text-brand' : 'bg-red-50 text-red-700' }}">{{ ucfirst($p->status) }} oleh {{ $p->pemutus?->name }}</span>
        </div>
    @endforeach
</div>
@endif
@endsection
