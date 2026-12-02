@extends('layouts.app')
@section('title', $temuan->no_tiket)
@section('content')
@php
    $u = auth()->user();
    $pelapor = $temuan->mandor_id === $u->id;
    $kabagArea = $u->role === 'kabag' && $temuan->area->kabag_id === $u->id;
    $pending = $temuan->perpanjangan->firstWhere('status', 'menunggu');

    // ---- Turunan tampilan saja (tidak mengubah alur) ----
    $status = $temuan->status;
    $langkah = ['Dilaporkan', 'Dikirim ke PIC', 'Perbaikan PIC', 'Verifikasi', 'Selesai'];
    $posisi = match ($status) {
        'open' => 1,
        'dikirim_ke_pic', 'eskalasi_kabag', 'revisi' => 2,
        'menunggu_verifikasi' => 3,
        'closed' => 4,
        default => 1,
    };
    $nada = $status === 'eskalasi_kabag' ? 'red' : ($status === 'revisi' ? 'amb' : '');
    $catatanLangkah = [2 => $status === 'eskalasi_kabag' ? 'Eskalasi ke Kabag' : ($status === 'revisi' ? 'Perlu revisi' : null)];
    $telat = $temuan->isOverdue();
    $warnaHero = $status === 'eskalasi_kabag' || $telat ? 'red' : ($status === 'menunggu_verifikasi' ? 'amb' : '');

    $P = [
        'pin' => '<path d="M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'cal' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'shield' => '<path d="M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6z"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M21.5 20a6.5 6.5 0 0 0-4-6"/>',
        'star' => '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>',
        'check' => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
        'camera' => '<path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13.5" r="3.5"/>',
        'send' => '<path d="M21 3L10 14"/><path d="M21 3l-7 18-4-7-7-4z"/>',
        'swap' => '<path d="M7 7h12l-3-3M17 17H5l3 3"/>',
        'upload' => '<path d="M12 16V4M7 9l5-5 5 5M4 20h16"/>',
        'link' => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
        'chat' => '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/>',
        'chev' => '<path d="M9 5l7 7-7 7"/>',
        'alert' => '<path d="M12 3l10 18H2z"/><path d="M12 10v5M12 18v.01"/>',
        'history' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8M3 3v5h5M12 7v5l3 2"/>',
        'image' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-8 8"/>',
        'note' => '<path d="M5 4h14v16H5z"/><path d="M8 9h8M8 13h8M8 17h5"/>',
        'zoom' => '<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3M11 8v6M8 11h6"/>',
    ];
    $i = fn ($k, $c = 'dt-i') => '<svg class="' . $c . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $P[$k] . '</svg>';
@endphp

<style>
    .dt { --b: var(--color-brand, #18833d); --bd: var(--color-brand-dark, #126a31); --b50: var(--color-brand-50, #eaf3ec);
          --acc: var(--color-accent, #f9aa1d); --acc50: var(--color-accent-50, #fff8e6); --accink: var(--color-accent-ink, #9a5b00);
          --ink: var(--color-ink, #14211a); --mut: var(--color-muted, #5b6760); --line: var(--color-line, #dfe5e0); --pill: var(--color-pill, #f3f6f4);
          --red: #c0392b; --red50: #fdecea; color: var(--ink); }
    .dt-i { width: 18px; height: 18px; flex: none; }
    .dt-back { display: inline-flex; align-items: center; gap: 6px; margin-bottom: 14px; font-size: 14px; font-weight: 600; color: var(--mut); text-decoration: none; }
    .dt-back:hover { color: var(--ink); }
    .dt-back .dt-i { width: 16px; height: 16px; transform: rotate(180deg); }

    .dt-card { background: #fff; border: 1px solid var(--line); border-radius: 20px; padding: 22px; box-shadow: 0 1px 2px rgba(20,33,26,.04); }
    .dt-h { display: flex; align-items: center; gap: 10px; margin: 0 0 14px; font-size: 16px; font-weight: 800; letter-spacing: -.01em; }
    .dt-h .ic { display: grid; place-items: center; width: 32px; height: 32px; border-radius: 10px; color: var(--b); background: var(--b50); border: 1px solid #cfe5d6; }
    .dt-h .ic .dt-i { width: 17px; height: 17px; }
    .dt-h small { margin-left: auto; font-size: 12px; font-weight: 700; color: var(--mut); }

    /* --- Hero --- */
    .dt-hero { border-top: 4px solid var(--b); padding: 24px 26px 22px; }
    .dt-hero.red { border-top-color: var(--red); } .dt-hero.amb { border-top-color: var(--acc); }
    .dt-head { display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 14px; }
    .dt-tiket { display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 800; letter-spacing: .02em; color: var(--bd); background: var(--b50); border: 1px solid #cfe5d6; }
    .dt-title { margin: 10px 0 0; font-size: clamp(21px, 3.2vw, 28px); line-height: 1.2; font-weight: 800; letter-spacing: -.02em; overflow-wrap: anywhere; }
    .dt-badges { display: flex; flex-wrap: wrap; gap: 8px; }
    .dt-desc { margin: 18px 0 0; padding: 14px 16px; border-left: 4px solid var(--b); border-radius: 0 14px 14px 0; background: var(--pill); font-size: 14.5px; line-height: 1.7; white-space: pre-line; overflow-wrap: anywhere; }
    .dt-desc small { display: block; margin-bottom: 4px; font-size: 11px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: var(--mut); }

    .dt-alert { display: flex; align-items: center; gap: 12px; margin-top: 18px; padding: 12px 16px; border-radius: 14px; font-size: 14px; font-weight: 700; border: 1px solid; }
    .dt-alert.amb { color: var(--accink); background: var(--acc50); border-color: #f6dfa8; }
    .dt-alert.red { color: #8e2a20; background: var(--red50); border-color: #f3c6c1; }
    .dt-alert span { font-weight: 500; }

    /* --- Stepper --- */
    .dt-step { display: flex; margin: 22px 0 0; padding: 0; list-style: none; }
    .dt-step li { position: relative; flex: 1; display: flex; flex-direction: column; align-items: center; text-align: center; gap: 6px; min-width: 0; }
    .dt-step li + li::before { content: ''; position: absolute; top: 15px; right: 50%; width: 100%; height: 3px; background: var(--line); z-index: 0; }
    .dt-step li.done + li::before, .dt-step li.done + li.now::before { background: var(--b); }
    .dt-step .dot { position: relative; z-index: 1; display: grid; place-items: center; width: 32px; height: 32px; border-radius: 50%; font-size: 13px; font-weight: 800;
                    color: var(--mut); background: #fff; border: 2px solid var(--line); }
    .dt-step .done .dot { color: #fff; background: var(--b); border-color: var(--b); }
    .dt-step .now .dot { color: var(--b); border-color: var(--b); box-shadow: 0 0 0 5px rgba(24,131,61,.15); }
    .dt-step .now.red .dot { color: var(--red); border-color: var(--red); box-shadow: 0 0 0 5px rgba(192,57,43,.15); }
    .dt-step .now.amb .dot { color: var(--accink); border-color: var(--acc); box-shadow: 0 0 0 5px rgba(249,170,29,.22); }
    .dt-step .dot .dt-i { width: 16px; height: 16px; }
    .dt-step .lbl { font-size: 12px; font-weight: 700; color: var(--mut); line-height: 1.25; padding: 0 2px; }
    .dt-step .done .lbl, .dt-step .now .lbl { color: var(--ink); }
    .dt-step .sub { font-size: 11px; font-weight: 800; color: var(--red); }
    .dt-step .amb .sub { color: var(--accink); }

    /* --- Info --- */
    .dt-info { display: grid; gap: 12px; margin: 22px 0 0; padding: 0; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); }
    .dt-item { display: flex; align-items: flex-start; gap: 12px; min-width: 0; padding: 12px 14px; border: 1px solid var(--line); border-radius: 14px; background: #fff; }
    .dt-item > div { min-width: 0; flex: 1; }
    .dt-item .ic { display: grid; place-items: center; width: 34px; height: 34px; flex: none; border-radius: 10px; color: var(--b); background: var(--b50); }
    .dt-item dt { margin: 0; font-size: 11.5px; font-weight: 700; color: var(--mut); }
    .dt-item dd { margin: 2px 0 0; font-size: 14px; font-weight: 700; overflow-wrap: break-word; }
    .dt-item dd .badge { margin-top: 2px; max-width: 100%; white-space: normal; text-align: left; line-height: 1.3; }
    .dt-item.warn { border-color: #f3c6c1; background: var(--red50); }
    .dt-item.warn .ic { color: var(--red); background: #fff; }
    .dt-item.warn dd { color: var(--red); }
    .dt-item dd small { display: block; font-size: 11.5px; font-weight: 500; color: var(--mut); }

    /* --- Grid utama --- */
    .dt-grid { display: grid; gap: 20px; margin-top: 20px; grid-template-columns: minmax(0, 1fr) 360px; grid-template-areas: "main aksi" "main info"; align-items: start; }
    .dt-main { grid-area: main; display: grid; gap: 20px; min-width: 0; }
    .dt-aksi { grid-area: aksi; display: grid; gap: 20px; min-width: 0; }
    .dt-aksi:empty { display: none; }
    .dt-info-side { grid-area: info; display: grid; gap: 20px; min-width: 0; }
    @media (min-width: 1024px) { .dt-aksi { position: sticky; top: 16px; } }
    @media (max-width: 1023px) { .dt-grid { grid-template-columns: minmax(0, 1fr); grid-template-areas: "aksi" "main" "info"; } }

    /* --- Foto --- */
    .dt-photos { display: grid; gap: 18px; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); }
    .dt-chip { display: inline-flex; align-items: center; gap: 6px; margin-bottom: 10px; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 800; color: var(--mut); background: var(--pill); border: 1px solid var(--line); }
    .dt-chip.ok { color: var(--bd); background: var(--b50); border-color: #cfe5d6; }
    .dt-thumbs { display: grid; gap: 10px; grid-template-columns: repeat(auto-fill, minmax(112px, 1fr)); }
    .dt-thumb { position: relative; display: block; overflow: hidden; border: 1px solid var(--line); border-radius: 14px; background: var(--pill); text-decoration: none; }
    .dt-thumb img { display: block; width: 100%; aspect-ratio: 1; object-fit: cover; transition: transform .25s ease; }
    .dt-thumb:hover img { transform: scale(1.06); }
    .dt-thumb .z { position: absolute; top: 8px; right: 8px; display: grid; place-items: center; width: 28px; height: 28px; border-radius: 9px; color: #fff; background: rgba(20,33,26,.55); opacity: 0; transition: opacity .2s; }
    .dt-thumb:hover .z, .dt-thumb:focus-visible .z { opacity: 1; }
    .dt-thumb .z .dt-i { width: 15px; height: 15px; }
    .dt-thumb .by { display: block; padding: 6px 9px; font-size: 11.5px; font-weight: 600; color: var(--mut); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .dt-kosong { grid-column: 1 / -1; display: flex; align-items: center; gap: 10px; padding: 16px; border: 1px dashed var(--line); border-radius: 14px; font-size: 13px; line-height: 1.5; color: var(--mut); background: var(--pill); }
    .dt-kosong .dt-i { color: #9aa59d; width: 22px; height: 22px; }

    .dt-notes { display: grid; gap: 10px; margin-top: 18px; padding-top: 18px; border-top: 1px dashed var(--line); }
    .dt-note { display: flex; gap: 12px; padding: 12px 14px; border-radius: 14px; background: var(--pill); font-size: 14px; line-height: 1.55; }
    .dt-av { display: grid; place-items: center; width: 34px; height: 34px; flex: none; border-radius: 50%; font-size: 13px; font-weight: 800; color: #fff; background: var(--b); }
    .dt-note .meta { font-size: 12px; color: var(--mut); }
    .dt-note .ver { margin-top: 6px; font-size: 13px; font-weight: 700; }
    .dt-note .ver.ok { color: var(--b); } .dt-note .ver.no { color: var(--red); }

    /* --- Riwayat --- */
    .dt-tl { list-style: none; margin: 0; padding: 0 0 0 4px; }
    .dt-tl li { position: relative; padding: 0 0 18px 28px; }
    .dt-tl li:last-child { padding-bottom: 0; }
    .dt-tl li::before { content: ''; position: absolute; left: 7px; top: 18px; bottom: -2px; width: 2px; background: var(--line); }
    .dt-tl li:last-child::before { display: none; }
    .dt-tl .dot { position: absolute; left: 0; top: 4px; width: 16px; height: 16px; border-radius: 50%; background: #fff; border: 4px solid var(--b); }
    .dt-tl li:first-child .dot { box-shadow: 0 0 0 4px rgba(24,131,61,.15); }
    .dt-tl .aksi { font-size: 14px; font-weight: 700; text-transform: capitalize; }
    .dt-tl .cat { margin-top: 2px; font-size: 13px; line-height: 1.5; color: var(--mut); overflow-wrap: anywhere; }
    .dt-tl .wkt { margin-top: 2px; font-size: 12px; color: #86918a; }

    /* --- Panel aksi --- */
    .dt-act { border-top: 4px solid var(--acc); }
    .dt-act.red { border-top-color: var(--red); }
    .dt-act p.sub { margin: -6px 0 14px; font-size: 13px; line-height: 1.6; color: var(--mut); }
    .dt-opt { display: flex; align-items: flex-start; gap: 12px; margin-bottom: 10px; padding: 13px 14px; border: 2px solid var(--line); border-radius: 14px; font-size: 14px; font-weight: 700; cursor: pointer; transition: border-color .15s, background .15s; }
    .dt-opt:hover { border-color: #b9d9c4; }
    .dt-opt input { width: 18px; height: 18px; margin-top: 2px; accent-color: var(--b); }
    .dt-opt.no input { accent-color: var(--red); }
    .dt-opt small { display: block; margin-top: 2px; font-size: 12px; font-weight: 500; color: var(--mut); }
    .dt-opt:has(input:checked) { border-color: var(--b); background: var(--b50); }
    .dt-opt.no:has(input:checked) { border-color: var(--red); background: var(--red50); }
    .dt-fx { display: grid; gap: 10px; }
    .dt-acc { border: 1px solid var(--line); border-radius: 14px; background: #fff; overflow: hidden; }
    .dt-acc > summary { display: flex; align-items: center; gap: 12px; padding: 12px 14px; font-size: 14px; font-weight: 700; cursor: pointer; list-style: none; }
    .dt-acc > summary::-webkit-details-marker { display: none; }
    .dt-acc > summary .ic { display: grid; place-items: center; width: 32px; height: 32px; flex: none; border-radius: 10px; color: var(--b); background: var(--b50); }
    .dt-acc > summary .ic .dt-i { width: 16px; height: 16px; }
    .dt-acc > summary .ch { margin-left: auto; transition: transform .2s; color: var(--mut); }
    .dt-acc[open] > summary { background: var(--pill); }
    .dt-acc[open] > summary .ch { transform: rotate(90deg); }
    .dt-acc > summary:hover { background: var(--pill); }
    .dt-acc form { display: grid; gap: 10px; padding: 14px; border-top: 1px solid var(--line); }
    .dt-acc .tip { margin: 0; font-size: 12px; line-height: 1.5; color: var(--mut); }
    .dt-acc .mid { margin: 0; padding: 14px; border-top: 1px solid var(--line); font-size: 13px; line-height: 1.6; color: var(--accink); background: var(--acc50); }
    .dt-chk { display: flex; align-items: center; gap: 10px; padding: 9px 12px; border: 1px solid var(--line); border-radius: 12px; font-size: 14px; cursor: pointer; }
    .dt-chk input { width: 17px; height: 17px; accent-color: var(--b); }
    .dt-chk:has(input:checked) { border-color: var(--b); background: var(--b50); }
    .dt-kab-btn { display: flex; align-items: center; gap: 12px; width: 100%; padding: 12px 14px; border: 1px solid var(--line); border-radius: 14px; background: #fff; font: inherit; font-size: 14px; font-weight: 700; cursor: pointer; text-align: left; transition: background .15s, border-color .15s; }
    .dt-kab-btn:hover { background: var(--pill); border-color: #b9d9c4; }
    .dt-kab-btn .ic { display: grid; place-items: center; width: 32px; height: 32px; flex: none; border-radius: 10px; color: var(--b); background: var(--b50); }
    .dt-kab-btn .ic .dt-i { width: 16px; height: 16px; }
    .dt-wait { display: flex; gap: 12px; align-items: flex-start; font-size: 13.5px; line-height: 1.6; color: var(--accink); }
    .dt-wait .dt-i { margin-top: 2px; }

    /* --- Link PIC & Log --- */
    .dt-copy { display: flex; gap: 8px; margin-top: 12px; }
    .dt-copy input { flex: 1; min-width: 0; }
    .dt-log { list-style: none; margin: 0; padding: 0; display: grid; gap: 4px; }
    .dt-log li { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 10px 0; border-bottom: 1px solid var(--line); font-size: 13px; }
    .dt-log li:last-child { border-bottom: 0; }
    .dt-log .t { min-width: 0; }
    .dt-log .t b { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-weight: 700; }
    .dt-log .t span { font-size: 12px; color: var(--mut); }
    .dt-hint { margin: 0; font-size: 12.5px; line-height: 1.6; color: var(--mut); }

    @media (max-width: 640px) {
        .dt-card { padding: 18px 16px; border-radius: 18px; }
        .dt-hero { padding: 20px 16px 18px; }
        .dt-step .lbl { font-size: 10.5px; }
        .dt-step .dot { width: 28px; height: 28px; }
        .dt-step li + li::before { top: 13px; }
        .dt-info { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        .dt-item { padding: 10px 12px; gap: 10px; }
        .dt-item .ic { width: 30px; height: 30px; }
        .dt-item .ic .dt-i { width: 16px; height: 16px; }
        .dt-item dd { font-size: 13px; }
        .dt-item dd .badge { padding: 3px 8px; font-size: 11px; line-height: 1.25; }
        .dt-item.wide { grid-column: 1 / -1; }
        .dt-copy { flex-direction: column; }
    }
    @media (prefers-reduced-motion: reduce) { .dt-thumb img, .dt-acc > summary .ch, .dt-opt, .dt-kab-btn { transition: none; } .dt-thumb:hover img { transform: none; } }
</style>

<div class="dt">
<a href="{{ route('temuan.index') }}" class="dt-back">{!! $i('chev') !!} Kembali ke daftar</a>

{{-- ================= Ringkasan temuan ================= --}}
<section class="dt-card dt-hero {{ $warnaHero }}">
    <div class="dt-head">
        <div style="min-width:0">
            <span class="dt-tiket">{!! $i('note', 'dt-i" style="width:14px;height:14px') !!} {{ $temuan->no_tiket }}</span>
            <h1 class="dt-title">{{ $temuan->areaLabel() }} · {{ $temuan->kategori->nama }}</h1>
        </div>
        <div class="dt-badges">
            <span class="badge {{ $temuan->statusClass() }}">{{ $temuan->statusLabel() }}</span>
            <span class="badge {{ $temuan->severityClass() }}">{{ $temuan->severityLabel() }}</span>
            @if($temuan->pernah_eskalasi)<span class="badge bg-red-50 text-red-700">Terlambat / Eskalasi</span>@endif
        </div>
    </div>

    {{-- Perlu tindakan Anda --}}
    @if($pelapor && $status === 'menunggu_verifikasi')
        <div class="dt-alert amb">{!! $i('check') !!}<div>Menunggu verifikasi Anda <span>· periksa foto perbaikan di bawah, lalu simpan keputusan.</span></div></div>
    @elseif($kabagArea && $status === 'eskalasi_kabag')
        <div class="dt-alert red">{!! $i('alert') !!}<div>Perlu tindakan Anda <span>· temuan ini melewati deadline dan diteruskan kepada Kabag.</span></div></div>
    @endif

    {{-- Posisi proses --}}
    <ol class="dt-step" aria-label="Posisi proses temuan">
        @foreach($langkah as $n => $nama)
            @php
                $selesai = $status === 'closed' ? true : $n < $posisi;
                $sekarang = $status !== 'closed' && $n === $posisi;
                $kelas = $selesai ? 'done' : ($sekarang ? 'now ' . $nada : '');
            @endphp
            <li class="{{ $kelas }}" @if($sekarang) aria-current="step" @endif>
                <span class="dot">@if($selesai){!! $i('check') !!}@else{{ $n + 1 }}@endif</span>
                <span class="lbl">{{ $nama }}</span>
                @if($sekarang && ($catatanLangkah[$n] ?? null))<span class="sub">{{ $catatanLangkah[$n] }}</span>@endif
            </li>
        @endforeach
    </ol>

    <p class="dt-desc"><small>Deskripsi temuan</small>{{ $temuan->deskripsi }}</p>

    <dl class="dt-info">
        <div class="dt-item wide {{ $telat ? 'warn' : '' }}">
            <span class="ic">{!! $i('clock') !!}</span>
            <div><dt>Deadline (jam kerja)</dt>
                <dd>{{ $temuan->deadline_terbaru->format('d/m/Y H:i') }}@if($temuan->deadline_terbaru->ne($temuan->deadline_awal)) <small>awal {{ $temuan->deadline_awal->format('d/m H:i') }}</small>@endif @if($telat)<small>Sudah melewati deadline</small>@endif</dd></div>
        </div>
        <div class="dt-item"><span class="ic">{!! $i('pin') !!}</span><div><dt>Area / lokasi</dt><dd>{{ $temuan->area->nama }} / {{ $temuan->lokasi?->nama ?? '-' }}</dd></div></div>
        <div class="dt-item"><span class="ic">{!! $i('user') !!}</span><div><dt>Pelapor</dt><dd>{{ $temuan->mandor->name }}</dd></div></div>
        <div class="dt-item"><span class="ic">{!! $i('cal') !!}</span><div><dt>Tanggal temuan</dt><dd>{{ $temuan->tanggal_temuan->format('d/m/Y H:i') }}</dd></div></div>
        <div class="dt-item"><span class="ic">{!! $i('shield') !!}</span><div><dt>Tingkat keparahan</dt><dd><span class="badge {{ $temuan->severityClass() }}">{{ $temuan->severityLabel() }}</span></dd></div></div>
        <div class="dt-item wide"><span class="ic">{!! $i('users') !!}</span><div><dt>PIC</dt><dd>{{ $temuan->pics->pluck('nama')->join(', ') ?: '-' }}</dd></div></div>
        <div class="dt-item"><span class="ic">{!! $i('star') !!}</span><div><dt>Kabag</dt><dd>{{ $temuan->area->kabag?->name ?? '-' }}</dd></div></div>
        @if($temuan->ditutup_at)
            <div class="dt-item"><span class="ic">{!! $i('check') !!}</span><div><dt>Ditutup</dt><dd>{{ $temuan->ditutup_at->format('d/m/Y H:i') }} <small>oleh {{ $temuan->penutup?->name }}</small></dd></div></div>
        @endif
    </dl>
</section>

<div class="dt-grid">

{{-- ================= Konten utama ================= --}}
<div class="dt-main">

    <section class="dt-card">
        <h2 class="dt-h"><span class="ic">{!! $i('image') !!}</span> Bukti foto</h2>
        <div class="dt-photos">
            <div>
                <span class="dt-chip">Sebelum · {{ $temuan->fotoSebelum->count() }} foto</span>
                <div class="dt-thumbs">
                    @forelse($temuan->fotoSebelum as $f)
                        <a href="{{ $f->url() }}" data-image-preview aria-label="Lihat foto sebelum dalam ukuran penuh" class="dt-thumb"><img src="{{ $f->url() }}" alt="Foto sebelum" loading="lazy"><span class="z">{!! $i('zoom') !!}</span></a>
                    @empty
                        <p class="dt-kosong">{!! $i('image') !!}<span>{{ $temuan->status === 'closed' ? 'Foto sudah dihapus sesuai kebijakan masa simpan.' : 'Tidak ada foto.' }}</span></p>
                    @endforelse
                </div>
            </div>
            <div>
                <span class="dt-chip ok">Sesudah perbaikan · {{ $temuan->fotoSesudah->count() }} foto</span>
                <div class="dt-thumbs">
                    @forelse($temuan->fotoSesudah as $f)
                        <a href="{{ $f->url() }}" data-image-preview aria-label="Lihat foto sesudah dalam ukuran penuh" class="dt-thumb"><img src="{{ $f->url() }}" alt="Foto sesudah" loading="lazy"><span class="z">{!! $i('zoom') !!}</span><span class="by">{{ $f->uploader }}</span></a>
                    @empty
                        <p class="dt-kosong">{!! $i('camera') !!}<span>{{ $temuan->status === 'closed' ? 'Foto sudah dihapus sesuai kebijakan masa simpan.' : 'Belum ada foto perbaikan dari PIC.' }}</span></p>
                    @endforelse
                </div>
            </div>
        </div>

        @if($temuan->tindakLanjut->isNotEmpty())
        <div class="dt-notes">
            @foreach($temuan->tindakLanjut as $tl)
                @php $nm = $tl->pic?->nama ?? $tl->user?->name ?? '?'; @endphp
                <div class="dt-note">
                    <span class="dt-av">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($nm, 0, 1)) }}</span>
                    <div style="min-width:0">
                        <div class="meta">{{ $tl->created_at->format('d/m/Y H:i') }} · {{ $tl->pic?->nama ?? $tl->user?->name }}</div>
                        @if($tl->catatan)<div style="overflow-wrap:anywhere">{{ $tl->catatan }}</div>@endif
                        @if($tl->hasil_verifikasi)<div class="ver {{ $tl->hasil_verifikasi === 'setuju' ? 'ok' : 'no' }}">Verifikasi: {{ $tl->hasil_verifikasi === 'setuju' ? 'Disetujui' : 'Ditolak' }}@if($tl->catatan_verifikasi) · {{ $tl->catatan_verifikasi }}@endif</div>@endif
                    </div>
                </div>
            @endforeach
        </div>
        @endif
    </section>

    <section class="dt-card">
        <h2 class="dt-h"><span class="ic">{!! $i('history') !!}</span> Riwayat <small>{{ $temuan->logs->count() }} aktivitas</small></h2>
        <ol class="dt-tl">
            @foreach($temuan->logs as $l)
                <li><span class="dot"></span>
                    <div class="aksi">{{ $l->aksi }}</div>
                    @if($l->catatan)<div class="cat">{{ $l->catatan }}</div>@endif
                    <div class="wkt">{{ $l->created_at->format('d/m/Y H:i') }}@if($l->user) · {{ $l->user->name }}@endif</div>
                </li>
            @endforeach
        </ol>
    </section>
</div>

{{-- ================= Panel tindakan ================= --}}
<div class="dt-aksi">

    @if($pelapor && $temuan->status === 'menunggu_verifikasi')
    <section class="dt-card dt-act">
        <h2 class="dt-h"><span class="ic">{!! $i('check') !!}</span> Verifikasi perbaikan</h2>
        <p class="sub">Bandingkan foto sebelum dan sesudah. Hanya Anda sebagai pelapor yang dapat menutup temuan ini.</p>
        <form method="POST" action="{{ route('temuan.verifikasi', $temuan) }}">
            @csrf
            <label class="dt-opt"><input type="radio" name="hasil" value="setuju" required><span>Sesuai, tutup temuan<small>Temuan dinyatakan selesai.</small></span></label>
            <label class="dt-opt no"><input type="radio" name="hasil" value="tolak"><span>Belum sesuai, kembalikan ke PIC<small>PIC menerima catatan dan deadline baru.</small></span></label>
            <textarea name="catatan" rows="2" class="input" placeholder="Catatan (wajib bila menolak)">{{ old('catatan') }}</textarea>
            <button class="btn-primary mt-3 w-full" style="margin-top:12px;width:100%">Simpan keputusan</button>
        </form>
    </section>
    @endif

    @if($kabagArea && $temuan->status === 'eskalasi_kabag')
    <section class="dt-card dt-act red">
        <h2 class="dt-h"><span class="ic" style="color:var(--red);background:var(--red50);border-color:#f3c6c1">{!! $i('alert') !!}</span> Tindakan Kabag</h2>
        <p class="sub">Temuan ini melewati deadline dan diteruskan kepada Anda.</p>
        <div class="dt-fx">
            <form method="POST" action="{{ route('kabag.perintah', $temuan) }}">@csrf<button class="dt-kab-btn"><span class="ic">{!! $i('send') !!}</span> Perintahkan PIC segera</button></form>

            <details class="dt-acc"><summary><span class="ic">{!! $i('swap') !!}</span> Ganti PIC <span class="ch">{!! $i('chev') !!}</span></summary>
                <form method="POST" action="{{ route('kabag.ganti-pic', $temuan) }}">@csrf
                    @foreach($semuaPic as $p)<label class="dt-chk"><input type="checkbox" name="pic_ids[]" value="{{ $p->id }}" @checked($temuan->pics->contains($p->id))> {{ $p->nama }}</label>@endforeach
                    <button class="btn-primary w-full" style="width:100%">Simpan &amp; kirim ulang WA</button>
                </form>
            </details>

            <details class="dt-acc"><summary><span class="ic">{!! $i('clock') !!}</span> Ajukan perpanjangan deadline <span class="ch">{!! $i('chev') !!}</span></summary>
                @if($pending)
                    <p class="mid">Pengajuan {{ $pending->tambahan_jam }} jam kerja sedang menunggu persetujuan K3.</p>
                @else
                <form method="POST" action="{{ route('kabag.perpanjangan', $temuan) }}">@csrf
                    <p class="tip">Kabag tidak dapat memperpanjang sendiri. K3 yang menyetujui.</p>
                    <input type="number" name="tambahan_jam" min="1" max="72" class="input" placeholder="Tambahan (jam kerja)" required>
                    <textarea name="alasan" rows="2" class="input" placeholder="Alasan (wajib)" required></textarea>
                    <button class="btn-primary w-full" style="width:100%">Kirim pengajuan ke K3</button>
                </form>
                @endif
            </details>

            <details class="dt-acc"><summary><span class="ic">{!! $i('upload') !!}</span> Unggah foto perbaikan sendiri <span class="ch">{!! $i('chev') !!}</span></summary>
                <form method="POST" action="{{ route('kabag.upload', $temuan) }}" enctype="multipart/form-data">@csrf
                    @include('partials.foto-input', ['max' => 5])
                    <textarea name="catatan" rows="2" class="input" placeholder="Catatan (opsional)"></textarea>
                    <button class="btn-primary w-full" style="width:100%">Kirim untuk diverifikasi</button>
                </form>
            </details>
        </div>
    </section>
    @elseif($kabagArea && $pending)
        <section class="dt-card"><div class="dt-wait">{!! $i('clock') !!}<span>Pengajuan perpanjangan {{ $pending->tambahan_jam }} jam kerja menunggu persetujuan K3.</span></div></section>
    @endif

    @if($pending && $u->role === 'admin')
        <section class="dt-card dt-act">
            <h2 class="dt-h"><span class="ic">{!! $i('clock') !!}</span> Ada pengajuan perpanjangan</h2>
            <p class="sub" style="margin-top:0">{{ $pending->pengaju->name }}: +{{ $pending->tambahan_jam }} jam kerja. {{ $pending->alasan }}</p>
            <a href="{{ route('perpanjangan.index') }}" class="btn-outline w-full" style="width:100%">Buka halaman persetujuan</a>
        </section>
    @endif
</div>

{{-- ================= Info samping ================= --}}
<div class="dt-info-side">

    @if($pelapor || $kabagArea || $u->role === 'admin')
    <section class="dt-card">
        <h2 class="dt-h"><span class="ic">{!! $i('link') !!}</span> Link untuk PIC</h2>
        <p class="dt-hint">Link ini juga dikirim lewat WhatsApp. PIC mengunggah foto tanpa login.</p>
        <div class="dt-copy">
            <input id="pic-link" readonly value="{{ $temuan->picUrl() }}" class="input text-xs">
            <button type="button" data-copy="#pic-link" class="btn-outline" style="white-space:nowrap">Salin link</button>
        </div>
    </section>
    @endif

    @if($notif->isNotEmpty())
    <section class="dt-card">
        <h2 class="dt-h"><span class="ic">{!! $i('chat') !!}</span> Log WhatsApp <small>{{ $notif->count() }} pesan</small></h2>
        <ul class="dt-log">
            @foreach($notif as $n)
                <li>
                    <span class="t"><b>{{ $n->jenis }} → {{ $n->tujuan }}</b><span>{{ $n->created_at->format('d/m H:i') }}@if($n->error && $n->status === 'gagal') · {{ \Illuminate\Support\Str::limit($n->error, 60) }}@endif</span></span>
                    <span class="badge {{ ['terkirim' => 'bg-brand-50 text-brand', 'gagal' => 'bg-red-50 text-red-700', 'antri' => 'bg-slate-100 text-slate-700'][$n->status] ?? '' }}">{{ $n->status }}</span>
                </li>
            @endforeach
        </ul>
    </section>
    @endif
</div>

</div>
</div>
@endsection
