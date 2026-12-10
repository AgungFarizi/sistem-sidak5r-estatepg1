@extends('layouts.app')
@section('title', 'Perbaikan ' . $temuan->no_tiket)
@section('content')
@php
    // Posisi pada alur: 0 dilaporkan · 1 perbaikan · 2 verifikasi · 3 selesai (tampilan saja)
    $posisi = match ($temuan->status) {
        'closed' => 3,
        'menunggu_verifikasi' => 2,
        default => 1,
    };
    $langkahAlur = ['Dilaporkan', 'Perbaikan', 'Verifikasi', 'Selesai'];
    $telat = $temuan->isOverdue();
@endphp

<style>
    /* Palet logo GGF: hijau #197B40 · oranye #FBA919 · hijau muda #A6CE39 · biru #25AAE1 · putih */
    .pc-rise { animation: pc-rise .5s cubic-bezier(.22, 1, .36, 1) backwards; animation-delay: calc(var(--n, 0) * 70ms); }
    @keyframes pc-rise { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: none; } }

    .pc-card { position: relative; overflow: hidden; border-radius: 1.25rem; border: 1px solid #E1EBE4; background: #fff;
        box-shadow: 0 1px 2px rgba(15,60,35,.04), 0 14px 34px -24px rgba(15,60,35,.4); }
    .pc-card.is-accent::before { content: ""; position: absolute; inset: 0 0 auto 0; height: 3px; background: linear-gradient(90deg, #197B40 0%, #A6CE39 55%, #FBA919 100%); }

    .pc-ticket { display: inline-flex; align-items: center; gap: .45rem; border-radius: 999px; border: 1px solid #DCE8E0; background: #fff; padding: .3rem .85rem;
        font-size: .78rem; font-weight: 700; color: #4D6358; letter-spacing: .01em; }
    .pc-ticket::before { content: ""; width: .45rem; height: .45rem; border-radius: 50%; background: #FBA919; }

    .pc-flow { display: grid; grid-template-columns: repeat(4, 1fr); position: relative; list-style: none; margin: 0; padding: 0; }
    .pc-flow::before { content: ""; position: absolute; top: .95rem; left: 12.5%; right: 12.5%; height: 3px; border-radius: 3px; background: #E3EBE6; }
    .pc-flow::after { content: ""; position: absolute; top: .95rem; left: 12.5%; height: 3px; border-radius: 3px; background: linear-gradient(90deg, #197B40, #A6CE39);
        width: calc(75% * var(--p, 0) / 3); transform-origin: left; animation: pc-fill .9s cubic-bezier(.22, 1, .36, 1) .2s backwards; }
    @keyframes pc-fill { from { transform: scaleX(0); } to { transform: scaleX(1); } }
    .pc-flow li { position: relative; z-index: 1; display: flex; flex-direction: column; align-items: center; gap: .4rem; text-align: center; font-size: .7rem; font-weight: 600; color: #8A9C92; }
    @media (min-width: 480px) { .pc-flow li { font-size: .75rem; } }
    .pc-flow b { display: grid; place-items: center; width: 2rem; height: 2rem; border-radius: 50%; background: #fff; border: 2px solid #D5E1D9; color: #8A9C92; font-size: .78rem; }
    .pc-flow li.is-done { color: #197B40; }
    .pc-flow li.is-done b { background: #197B40; border-color: #197B40; color: #fff; }
    .pc-flow li.is-now { color: #26382F; }
    .pc-flow li.is-now b { background: #fff; border-color: #FBA919; color: #B36B00; box-shadow: 0 0 0 4px rgba(251,169,25,.22); }

    .pc-photos { display: grid; grid-template-columns: repeat(2, 1fr); gap: .5rem; }
    @media (min-width: 480px) { .pc-photos { grid-template-columns: repeat(3, 1fr); } }
    .pc-photo { position: relative; display: block; overflow: hidden; border-radius: .9rem; border: 1px solid #E1EBE4; background: #EEF4F0; aspect-ratio: 4 / 3; }
    .pc-photo img { width: 100%; height: 100%; object-fit: cover; transition: transform .35s ease; }
    .pc-photo:hover img { transform: scale(1.06); }
    .pc-photo:focus-visible { outline: 2px solid #25AAE1; outline-offset: 2px; }
    .pc-photo span { position: absolute; left: .4rem; bottom: .4rem; border-radius: 999px; background: rgba(8,40,22,.7); color: #fff; padding: .05rem .5rem; font-size: .68rem; font-weight: 700; }

    .pc-note { margin-top: .25rem; border-radius: 1rem; border: 1px solid #CFE3D6; border-left: 5px solid #FBA919; background: linear-gradient(135deg, #FFFBF1 0%, #F4FAF6 100%); padding: .85rem 1rem 1rem; }
    .pc-note-head { display: flex; align-items: center; gap: .45rem; margin-bottom: .4rem; font-size: .75rem; font-weight: 700; color: #B36B00; }
    .pc-note-head svg { width: 1rem; height: 1rem; }
    .pc-note-text { white-space: pre-line; font-size: 1.05rem; font-weight: 600; line-height: 1.55; color: #1E2F26; word-break: break-word; }
    @media (min-width: 640px) { .pc-note-text { font-size: 1.15rem; } }

    .pc-meta { display: grid; gap: .5rem; margin-top: 1rem; }
    .pc-meta-row { display: flex; align-items: center; gap: .65rem; border-radius: .85rem; background: #F6FAF7; padding: .6rem .8rem; font-size: .8rem; color: #4D6358; }
    .pc-meta-row svg { width: 1.05rem; height: 1.05rem; flex: 0 0 auto; color: #197B40; }
    .pc-meta-row strong { color: #26382F; }
    .pc-meta-row.is-late { background: #FEF1D9; color: #8A4F00; }
    .pc-meta-row.is-late svg, .pc-meta-row.is-late strong { color: #B36B00; }

    .pc-state { padding: 1.75rem 1.25rem; text-align: center; font-size: .9rem; }
    .pc-state-ico { display: grid; place-items: center; width: 3.5rem; height: 3.5rem; margin: 0 auto .75rem; border-radius: 1.1rem; }
    .pc-state-ico svg { width: 1.7rem; height: 1.7rem; }
    .pc-state-ok .pc-state-ico { background: #E6F3EA; color: #197B40; }
    .pc-state-wait .pc-state-ico { background: #FEF1D9; color: #B36B00; }

    .pc-revisi { display: flex; gap: .75rem; border-radius: 1.1rem; border: 1px solid #FBD38A; background: #FFF6E0; padding: .9rem 1rem; font-size: .85rem; color: #7A4B00; }
    .pc-revisi svg { width: 1.3rem; height: 1.3rem; flex: 0 0 auto; margin-top: .1rem; color: #E8890C; }

    .pc-step { display: flex; align-items: center; gap: .6rem; margin-bottom: .4rem; }
    .pc-step b { display: grid; place-items: center; width: 1.5rem; height: 1.5rem; border-radius: 50%; background: #E6F3EA; color: #197B40; font-size: .75rem; }
    .pc-step label, .pc-step span.label { margin: 0; }

    .pc-form input.input, .pc-form select.input, .pc-form textarea.input { border-radius: .8rem; transition: border-color .2s ease, box-shadow .2s ease; }
    .pc-form input.input:focus, .pc-form select.input:focus, .pc-form textarea.input:focus { border-color: #197B40; box-shadow: 0 0 0 3px rgba(37,170,225,.22); outline: none; }
    .pc-form select.input { appearance: none; -webkit-appearance: none; padding-right: 2.4rem; min-height: 3rem;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none' stroke='%23197B40' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M5 8l5 5 5-5'/%3E%3C/svg%3E");
        background-repeat: no-repeat; background-position: right .8rem center; background-size: 1rem; }
    .pc-form textarea.input { resize: vertical; }

    .pc-btn { display: inline-flex; align-items: center; justify-content: center; gap: .55rem; width: 100%; min-height: 3.2rem; padding: .7rem 1.25rem; border: 0; border-radius: 1rem; cursor: pointer;
        background: #197B40; color: #fff; font-size: 1rem; font-weight: 700; box-shadow: 0 12px 22px -12px rgba(25,123,64,.8);
        transition: transform .15s ease, background-color .2s ease, opacity .2s ease; }
    .pc-btn:hover { background: #146534; transform: translateY(-1px); }
    .pc-btn:focus-visible { outline: 2px solid #25AAE1; outline-offset: 2px; }
    .pc-btn:disabled { opacity: .7; cursor: progress; transform: none; }
    .pc-spin { width: 1.1rem; height: 1.1rem; border-radius: 50%; border: 2px solid rgba(255,255,255,.4); border-top-color: #fff; animation: pc-rot .7s linear infinite; }
    @keyframes pc-rot { to { transform: rotate(360deg); } }

    @media (prefers-reduced-motion: reduce) {
        .pc-rise, .pc-flow::after, .pc-spin { animation: none !important; }
        .pc-btn, .pc-photo img { transition: none; }
    }
</style>

<div class="mx-auto max-w-xl">
    <div class="pc-rise text-center">
        <span class="pc-ticket">{{ $temuan->no_tiket }}</span>
        <h1 class="mt-3 text-2xl font-bold tracking-tight sm:text-3xl">Perbaikan temuan 5R</h1>
        <p class="mt-1.5 inline-flex items-center justify-center gap-1.5 text-sm text-muted"><x-icon name="pin" class="h-4 w-4 text-[#197B40]"/> {{ $temuan->areaLabel() }} · {{ $temuan->kategori->nama }}</p>
    </div>

    {{-- Posisi temuan pada alur --}}
    <ol class="pc-flow pc-rise mt-6" style="--p: {{ $posisi }}; --n: 1" aria-label="Tahapan penanganan temuan">
        @foreach($langkahAlur as $i => $nama)
            <li class="{{ $i < $posisi || $posisi === 3 ? 'is-done' : ($i === $posisi ? 'is-now' : '') }}" @if($i === $posisi && $posisi < 3) aria-current="step" @endif>
                <b>@if($i < $posisi || $posisi === 3)✓@else{{ $i + 1 }}@endif</b>
                <span>{{ $nama }}</span>
            </li>
        @endforeach
    </ol>

    <section class="pc-card is-accent pc-rise mt-6 p-4 sm:p-5" style="--n: 2">
        @if($temuan->fotoSebelum->isNotEmpty())
            <div class="mb-4">
                <h2 class="mb-2 text-sm font-semibold">Foto temuan ({{ $temuan->fotoSebelum->count() }})</h2>
                <div class="pc-photos">
                    @foreach($temuan->fotoSebelum as $urutan => $foto)
                        <a href="{{ $foto->url() }}" data-image-preview aria-label="Lihat foto temuan {{ $urutan + 1 }} dalam ukuran penuh" class="pc-photo">
                            <img src="{{ $foto->url() }}" alt="Foto temuan {{ $urutan + 1 }}" loading="lazy">
                            <span>{{ $urutan + 1 }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
        <div class="pc-note">
            <div class="pc-note-head">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.6 7.1L3 21l1.9-6.2A8 8 0 1 1 21 12z"/><path d="M8.5 11h7M8.5 14h4"/></svg>
                Keterangan dari auditor
            </div>
            <p class="pc-note-text">{{ $temuan->deskripsi }}</p>
        </div>
        <div class="mt-4 flex flex-wrap items-center gap-2 text-xs">
            <span class="badge {{ $temuan->severityClass() }}">{{ $temuan->severityLabel() }}</span>
            <span class="badge {{ $temuan->statusClass() }}">{{ $temuan->statusLabel() }}</span>
        </div>
        <div class="pc-meta">
            <div class="pc-meta-row {{ $telat ? 'is-late' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2.5 2M9 2h6"/></svg>
                <span>Deadline <strong>{{ $temuan->deadline_terbaru->format('d/m/Y H:i') }}</strong>@if($telat) · terlambat @endif</span>
            </div>
            <div class="pc-meta-row">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                <span>Pelapor: <strong>{{ $temuan->mandor->name }}</strong></span>
            </div>
        </div>
    </section>

    @if($temuan->status === 'closed')
        <div class="pc-card pc-state pc-state-ok pc-rise mt-5" style="--n: 3">
            <span class="pc-state-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg></span>
            <span class="badge bg-brand-50 text-brand">Closed</span>
            <p class="mt-2">Temuan ini sudah selesai dan ditutup. Terima kasih.</p>
        </div>
    @elseif($temuan->status === 'menunggu_verifikasi')
        <div class="pc-card pc-state pc-state-wait pc-rise mt-5" style="--n: 3">
            <span class="pc-state-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
            <span class="badge bg-accent-50 text-accent-ink">Menunggu verifikasi</span>
            <p class="mt-2">Foto perbaikan sudah diterima dan sedang diverifikasi auditor {{ $temuan->mandor->name }}.</p>
        </div>
    @else
        @if($temuan->status === 'revisi')
            <div class="pc-revisi pc-rise mt-5" style="--n: 3" role="alert">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 2 20h20L12 3z"/><path d="M12 10v5M12 18h.01"/></svg>
                <div><strong>Perlu revisi.</strong> {{ $temuan->tindakLanjut->first()?->catatan_verifikasi }}</div>
            </div>
        @endif
        <form method="POST" action="{{ route('pic.store', $temuan->token) }}" enctype="multipart/form-data" class="pc-card pc-form pc-rise mt-5 space-y-5 p-4 sm:p-5" style="--n: 4" data-pic-form>
            @csrf
            <h2 class="text-lg font-bold">Kirim foto perbaikan</h2>
            <div>
                <div class="pc-step"><b>1</b><label class="label" for="pic_id">Nama Anda</label></div>
                <select id="pic_id" name="pic_id" class="input" required>
                    <option value="">Pilih nama</option>
                    @foreach($temuan->pics as $p)<option value="{{ $p->id }}" @selected(old('pic_id') == $p->id)>{{ $p->nama }}</option>@endforeach
                </select>
                @error('pic_id')<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
            </div>
            <div>
                <div class="pc-step"><b>2</b><span class="label">Foto setelah diperbaiki</span></div>
                @include('partials.foto-input', ['max' => 3, 'picMode' => true])
            </div>
            <div>
                <div class="pc-step"><b>3</b><label class="label" for="catatan">Catatan (opsional)</label></div>
                <textarea id="catatan" name="catatan" rows="2" class="input" placeholder="Contoh: lantai sudah dibersihkan">{{ old('catatan') }}</textarea>
                @error('catatan')<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
            </div>
            <button class="pc-btn" data-pic-submit><x-icon name="upload"/> <span>Kirim foto perbaikan</span></button>
        </form>
    @endif
</div>
@endsection

@push('scripts')
<script>
(() => {
    // Cegah kirim ganda: tombol dinonaktifkan hanya jika pengiriman benar-benar berjalan
    const form = document.querySelector('[data-pic-form]');
    const tombol = form?.querySelector('[data-pic-submit]');
    if (!form || !tombol) return;
    form.addEventListener('submit', (e) => {
        setTimeout(() => {
            if (e.defaultPrevented) return;
            tombol.disabled = true;
            tombol.querySelector('span').textContent = 'Mengirim…';
            const spin = document.createElement('i');
            spin.className = 'pc-spin';
            tombol.prepend(spin);
        }, 0);
    });
})();
</script>
@endpush