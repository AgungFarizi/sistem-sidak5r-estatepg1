@extends('layouts.app')
@section('title', 'Buat Temuan Baru')
@section('content')
@php
    $mandor = auth()->user()->role === 'mandor';
    $areaAwal = $areas->first();
    $P = [
        'back'   => '<path d="M15 5l-7 7 7 7"/>',
        'pin'    => '<path d="M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>',
        'lock'   => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
        'send'   => '<path d="M21 3L10 14"/><path d="M21 3l-7 18-4-7-7-4z"/>',
        'check'  => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
        'shield' => '<path d="M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6z"/>',
        'note'   => '<path d="M5 4h14v16H5z"/><path d="M8 9h8M8 13h8M8 17h5"/>',
        'camera' => '<path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13.5" r="3.5"/>',
        'layers' => '<path d="M12 3l9 5-9 5-9-5z"/><path d="M3 13l9 5 9-5"/>',
        'alert'  => '<path d="M12 3l10 18H2z"/><path d="M12 10v5M12 18v.01"/>',
        'bell'   => '<path d="M6 17V11a6 6 0 1 1 12 0v6l2 2H4z"/><path d="M10 21a2 2 0 0 0 4 0"/>',
    ];
    $i = fn ($k, $c = 'tb-i') => '<svg class="' . $c . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $P[$k] . '</svg>';
    $tingkat = [
        'ringan' => ['Ringan', 'Perbaikan tidak mendesak', 'ok'],
        'sedang' => ['Sedang', 'Perlu segera dibereskan', 'mid'],
        'berat'  => ['Berat', 'Berisiko keselamatan (K3)', 'bad'],
    ];
@endphp

<style>
    .tb { --b: var(--color-brand, #18833d); --bd: var(--color-brand-dark, #126a31); --b50: var(--color-brand-50, #eaf3ec);
          --acc: var(--color-accent, #f9aa1d); --acc50: var(--color-accent-50, #fff8e6); --accink: var(--color-accent-ink, #9a5b00);
          --ink: var(--color-ink, #14211a); --mut: var(--color-muted, #5b6760); --line: var(--color-line, #dfe5e0); --pill: var(--color-pill, #f3f6f4);
          --red: #c0392b; --red50: #fdecea; width: 100%; min-width: 0; max-width: none; margin: 0; }
    .tb-i { width: 18px; height: 18px; flex: none; }
    .tb-back { display: inline-flex; align-items: center; gap: 6px; margin-bottom: 14px; font-size: 14px; font-weight: 600; color: var(--mut); text-decoration: none; }
    .tb-back:hover { color: var(--ink); }
    .tb-back .tb-i { width: 16px; height: 16px; }

    /* --- Judul + kemajuan --- */
    .tb-hero { display: flex; align-items: center; gap: 16px; padding: 20px 22px; border-radius: 20px; background: linear-gradient(135deg, var(--b50), #fff 70%); border: 1px solid #cfe5d6; border-top: 4px solid var(--b); }
    .tb-hero .ic { display: grid; place-items: center; width: 52px; height: 52px; flex: none; border-radius: 16px; color: #fff; background: linear-gradient(135deg, var(--b), var(--bd)); box-shadow: 0 10px 18px -10px rgba(18,106,49,.8); }
    .tb-hero .ic .tb-i { width: 26px; height: 26px; }
    .tb-hero h1 { margin: 0; font-size: clamp(21px, 3.2vw, 27px); font-weight: 800; letter-spacing: -.02em; line-height: 1.2; }
    .tb-hero p { margin: 4px 0 0; font-size: 13.5px; line-height: 1.55; color: var(--mut); }
    .tb-prog { margin-left: auto; min-width: 150px; text-align: right; }
    .tb-prog b { font-size: 13px; font-weight: 800; color: var(--bd); }
    .tb-bar { height: 8px; margin-top: 6px; overflow: hidden; border-radius: 999px; background: #dcebe0; }
    .tb-bar i { display: block; height: 100%; width: 0; border-radius: 999px; background: linear-gradient(90deg, var(--b), #34a85a); transition: width .35s ease; }

    /* --- Tata letak --- */
    .tb-form { display: grid; gap: 20px; margin-top: 20px; grid-template-columns: minmax(0, 1fr) 320px; align-items: start; }
    .tb-main { display: grid; gap: 16px; min-width: 0; }
    .tb-card { padding: 20px 22px; background: #fff; border: 1px solid var(--line); border-radius: 20px; box-shadow: 0 1px 2px rgba(20,33,26,.04); }
    .tb-h { display: flex; align-items: center; gap: 12px; margin: 0 0 14px; font-size: 16px; font-weight: 800; letter-spacing: -.01em; }
    .tb-n { display: grid; place-items: center; width: 28px; height: 28px; flex: none; border-radius: 50%; font-size: 13px; font-weight: 800; color: var(--bd); background: var(--b50); border: 1px solid #cfe5d6; transition: all .2s; }
    .tb-card.done .tb-n { color: #fff; background: var(--b); border-color: var(--b); }
    .tb-card[data-langkah="foto"] .tb-n,
    .tb-card[data-langkah="foto"] .tb-n:focus,
    .tb-card[data-langkah="foto"] .tb-n:focus-visible { outline: 0 !important; box-shadow: none !important; }
    .tb-card[data-langkah="foto"].done .tb-n { background: var(--bd); border: 1px solid var(--bd); }
    .tb-h small { margin-left: auto; font-size: 12px; font-weight: 600; color: var(--mut); }
    .tb-sub { display: block; margin: 0 0 8px; font-size: 13px; font-weight: 700; color: var(--ink); }
    .tb-two { display: grid; gap: 16px; grid-template-columns: repeat(2, minmax(0, 1fr)); }

    /* --- Area terkunci (mandor) --- */
    .tb-lock { display: flex; align-items: center; gap: 12px; padding: 12px 14px; border: 1px solid var(--line); border-radius: 14px; background: var(--pill); }
    .tb-lock .ic { display: grid; place-items: center; width: 36px; height: 36px; flex: none; border-radius: 11px; color: var(--b); background: #fff; border: 1px solid #cfe5d6; }
    .tb-lock b { display: block; font-size: 15px; }
    .tb-lock span { font-size: 12px; color: var(--mut); }
    .tb-lock .tag { margin-left: auto; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 800; color: var(--bd); background: var(--b50); white-space: nowrap; }
    .tb-pic { display: flex; align-items: center; gap: 8px; margin: 10px 0 0; font-size: 12.5px; line-height: 1.5; color: var(--mut); }
    .tb-pic:empty { display: none; }

    /* --- Pilihan (kategori, lokasi, tingkat) --- */
    .tb-opts { display: grid; gap: 10px; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); }
    .tb-opts.wide { grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); }
    .tb-opt { position: relative; display: flex; align-items: center; gap: 10px; min-height: 52px; padding: 11px 14px; border: 2px solid var(--line); border-radius: 14px; background: #fff; font-size: 14px; font-weight: 700; cursor: pointer; transition: border-color .15s, background .15s, box-shadow .15s; }
    .tb-opt:hover { border-color: #b9d9c4; }
    .tb-opt input { position: absolute; opacity: 0; pointer-events: none; }
    .tb-opt .dot { display: grid; place-items: center; width: 20px; height: 20px; flex: none; border-radius: 50%; border: 2px solid #c3cec7; background: #fff; transition: all .15s; }
    .tb-opt .dot .tb-i { width: 12px; height: 12px; color: #fff; opacity: 0; }
    .tb-opt:has(input:checked) { border-color: var(--b); background: var(--b50); box-shadow: 0 0 0 3px rgba(24,131,61,.12); }
    .tb-opt:has(input:checked) .dot { background: var(--b); border-color: var(--b); }
    .tb-opt:has(input:checked) .dot .tb-i { opacity: 1; }
    .tb-opt:has(input:focus-visible) { outline: 3px solid rgba(24,131,61,.4); outline-offset: 2px; }
    .tb-opt.tb-eksternal { border-color: #f2c46d; background: #fffbeb; }
    .tb-opt.tb-eksternal .dot { border-color: #d97706; }
    .tb-opt.tb-eksternal small { color: #8a4b00; }
    .tb-opt.tb-eksternal:has(input:checked) { border-color: #7c3aed; background: #f5f3ff; box-shadow: 0 0 0 3px rgba(124,58,237,.14); }
    .tb-opt.tb-eksternal:has(input:checked) .dot { border-color: #7c3aed; background: #7c3aed; }
    .tb-opt .pin { color: var(--mut); width: 16px; height: 16px; }
    .tb-opt small { display: block; margin-top: 1px; font-size: 12px; font-weight: 500; line-height: 1.35; color: var(--mut); }
    .tb-opt.sev { align-items: flex-start; border-left-width: 6px; }
    .tb-opt.sev.ok { border-left-color: #34a85a; }
    .tb-opt.sev.mid { border-left-color: var(--acc); }
    .tb-opt.sev.bad { border-left-color: var(--red); }
    .tb-opt.sev .dot { margin-top: 1px; }
    .tb-opt.sev.mid:has(input:checked) { border-color: var(--acc); background: var(--acc50); box-shadow: 0 0 0 3px rgba(249,170,29,.18); }
    .tb-opt.sev.mid:has(input:checked) .dot { background: var(--acc); border-color: var(--acc); }
    .tb-opt.sev.mid:has(input:checked) .dot .tb-i { color: #3b2a00; }
    .tb-opt.sev.bad:has(input:checked) { border-color: var(--red); background: var(--red50); box-shadow: 0 0 0 3px rgba(192,57,43,.14); }
    .tb-opt.sev.bad:has(input:checked) .dot { background: var(--red); border-color: var(--red); }

    /* --- Deskripsi & foto --- */
    .tb-count { margin-top: 6px; text-align: right; font-size: 12px; color: var(--mut); }
    .tb-tips { display: flex; flex-wrap: wrap; gap: 8px; margin: 0 0 14px; padding: 0; list-style: none; }
    .tb-tips li { display: inline-flex; align-items: center; gap: 6px; padding: 5px 11px; border-radius: 999px; font-size: 12px; font-weight: 600; color: var(--mut); background: var(--pill); border: 1px solid var(--line); }
    .tb-tips .tb-i { width: 14px; height: 14px; color: var(--b); }

    /* --- Panel samping --- */
    .tb-aside { position: sticky; top: 16px; display: grid; gap: 14px; }
    .tb-sum { padding: 20px; background: #fff; border: 1px solid var(--line); border-radius: 20px; box-shadow: 0 1px 2px rgba(20,33,26,.04); }
    .tb-sum h2 { margin: 0 0 12px; font-size: 15px; font-weight: 800; }
    .tb-chk { display: grid; gap: 8px; margin: 0; padding: 0; list-style: none; }
    .tb-chk li { display: flex; align-items: center; gap: 10px; font-size: 13.5px; font-weight: 600; color: var(--mut); }
    .tb-chk .c { display: grid; place-items: center; width: 22px; height: 22px; flex: none; border-radius: 50%; border: 2px solid var(--line); color: transparent; transition: all .2s; }
    .tb-chk .c .tb-i { width: 12px; height: 12px; }
    .tb-chk li.ok { color: var(--ink); }
    .tb-chk li.ok .c { color: #fff; background: var(--b); border-color: var(--b); }
    .tb-note { display: flex; gap: 10px; margin: 14px 0 0; padding: 12px; border-radius: 14px; font-size: 12.5px; line-height: 1.55; color: var(--bd); background: var(--b50); }
    .tb-note .tb-i { margin-top: 1px; }
    .tb-submit { display: flex; align-items: center; justify-content: center; gap: 9px; width: 100%; min-height: 52px; border-radius: 14px; font-size: 15px; box-shadow: 0 12px 22px -12px rgba(18,106,49,.8); }
    .tb-actions { display: grid; gap: 8px; }

    @media (max-width: 1023px) {
        .tb-form { grid-template-columns: minmax(0, 1fr); padding-bottom: 96px; }
        .tb-aside { position: static; }
        .tb-sum { display: none; }
        .tb-actions { position: fixed; left: 0; right: 0; bottom: 0; z-index: 40; padding: 12px 16px calc(12px + env(safe-area-inset-bottom)); background: rgba(255,255,255,.96); border-top: 1px solid var(--line); box-shadow: 0 -10px 24px -16px rgba(20,33,26,.4); backdrop-filter: blur(6px); }
    }
    @media (max-width: 640px) {
        .tb-hero { flex-wrap: wrap; padding: 16px; gap: 12px; }
        .tb-hero .ic { width: 44px; height: 44px; border-radius: 14px; }
        .tb-hero .ic .tb-i { width: 22px; height: 22px; }
        .tb-prog { width: 100%; margin-left: 0; text-align: left; }
        .tb-card { padding: 16px; border-radius: 18px; }
        .tb-two { grid-template-columns: 1fr; }
        .tb-opts { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .tb-opts.wide { grid-template-columns: 1fr; }
    }
    @media (prefers-reduced-motion: reduce) { .tb-bar i, .tb-opt, .tb-n, .tb-chk .c { transition: none; } }
</style>

<div class="tb">
<a href="{{ route('temuan.index') }}" class="tb-back">{!! $i('back') !!} Kembali</a>

<header class="tb-hero">
    <span class="ic" style="background: #dc2626; color: #ffffff;">
        {!! $i('note') !!}
    </span>

    <div style="min-width:0">
        <h1>Buat Temuan Baru</h1>
        <p>Isi temuan sidak. Setelah disimpan, WhatsApp otomatis dikirim ke PIC area.</p>
    </div>

    <div class="tb-prog" aria-live="polite">
        <b id="tb-prog-teks">0 dari 5 langkah</b>
        <div class="tb-bar">
            <i id="tb-prog-bar"></i>
        </div>
    </div>
</header>

<form method="POST" action="{{ route('temuan.store') }}" enctype="multipart/form-data" class="tb-form" id="tb-form">
    @csrf

    <div class="tb-main">

        {{-- 1. Area & kategori --}}
        <section class="tb-card" data-langkah="area">
            <h2 class="tb-h"><span class="tb-n">1</span> Area &amp; kategori 5R</h2>
            <div class="tb-two">
                <div>
                    <label class="tb-sub" for="area_id">Area sidak</label>
                    @if($mandor)
                        {{-- Mandor hanya dapat membuat temuan di areanya sendiri --}}
                        <input type="hidden" id="area_id" name="area_id" value="{{ $areas->first()->id }}">
                        <div class="tb-lock"><span class="ic">{!! $i('lock') !!}</span><div><b>{{ $areas->first()->nama }}</b><span>Area yang Anda tangani</span></div><span class="tag">area Anda</span></div>
                    @else
                    <select id="area_id" name="area_id" class="input" required>
                        <option value="">Pilih area</option>
                        @foreach($areas as $a)<option value="{{ $a->id }}" @selected(old('area_id') == $a->id)>{{ $a->nama }}</option>@endforeach
                    </select>
                    @endif
                    <p class="tb-pic" id="info-pic"></p>
                    <label class="tb-opt tb-eksternal mt-3">
                        <input type="checkbox" name="eksternal" value="1" @checked(old('eksternal'))>
                        <span class="dot">{!! $i('check') !!}</span>
                        <span>Temuan Eksternal<small>Tidak dicentang berarti Internal</small></span>
                    </label>
                </div>
                <div>
                    <span class="tb-sub" id="lbl-kategori">Kategori 5R</span>
                    <div class="tb-opts" role="radiogroup" aria-labelledby="lbl-kategori">
                        @foreach($kategoris as $k)
                            <label class="tb-opt">
                                <input type="radio" name="kategori_id" value="{{ $k->id }}" @checked(old('kategori_id') == $k->id) required>
                                <span class="dot">{!! $i('check') !!}</span>{{ $k->nama }}
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        {{-- 2. Lokasi --}}
        <section class="tb-card" data-langkah="lokasi">
            <h2 class="tb-h"><span class="tb-n">2</span> Lokasi di {{ $areas->first()->nama }}</h2>
            <div class="tb-opts wide">
                @foreach($areas->first()->lokasi as $l)
                    <label class="tb-opt">
                        <input type="radio" name="lokasi_id" value="{{ $l->id }}" @checked(old('lokasi_id') == $l->id) required>
                        <span class="dot">{!! $i('check') !!}</span>
                        <span style="display:flex;align-items:center;gap:6px">{!! $i('pin', 'tb-i pin') !!} {{ $l->nama }}</span>
                    </label>
                @endforeach
            </div>
        </section>

        {{-- 3. Tingkat keparahan --}}
        <section class="tb-card" data-langkah="severity">
            <h2 class="tb-h"><span class="tb-n">3</span> Tingkat keparahan</h2>
            <div class="tb-opts wide">
                @foreach($tingkat as $k => [$t, $d, $w])
                    <label class="tb-opt sev {{ $w }}">
                        <input type="radio" name="severity" value="{{ $k }}" @checked(old('severity', 'sedang') === $k) required>
                        <span class="dot">{!! $i('check') !!}</span>
                        <span><span style="display:block">{{ $t }}</span><small>{{ $d }}</small></span>
                    </label>
                @endforeach
            </div>
        </section>

        {{-- 4. Deskripsi --}}
        <section class="tb-card" data-langkah="deskripsi">
            <h2 class="tb-h"><span class="tb-n">4</span> <label for="deskripsi" style="cursor:pointer">Deskripsi penyimpangan</label></h2>
            <textarea id="deskripsi" name="deskripsi" rows="4" maxlength="2000" class="input" placeholder="Contoh: lantai di sekitar mixer berceceran material" required>{{ old('deskripsi') }}</textarea>
            <div class="tb-count"><span id="tb-hitung">0</span> / 2000</div>
        </section>

        {{-- 5. Foto --}}
        <section class="tb-card" data-langkah="foto">
            <h2 class="tb-h"><span class="tb-n">5</span> Foto temuan <small>maks. 3 foto</small></h2>
            <ul class="tb-tips">
                <li>{!! $i('camera') !!} Foto dari dekat dan dari jauh</li>
                <li>{!! $i('check') !!} Pastikan objek terlihat jelas</li>
                <li>{!! $i('layers') !!} Beberapa foto dikirim satu per satu setelah laporan</li>
            </ul>
            @include('partials.foto-input', ['max' => 3])
        </section>
    </div>

    {{-- Ringkasan + tombol simpan --}}
    <aside class="tb-aside">
        <div class="tb-sum">
            <h2>Kelengkapan temuan</h2>
            <ul class="tb-chk" id="tb-chk">
                <li data-k="area"><span class="c">{!! $i('check') !!}</span> Area &amp; kategori</li>
                <li data-k="lokasi"><span class="c">{!! $i('check') !!}</span> Lokasi</li>
                <li data-k="severity"><span class="c">{!! $i('check') !!}</span> Tingkat keparahan</li>
                <li data-k="deskripsi"><span class="c">{!! $i('check') !!}</span> Deskripsi</li>
                <li data-k="foto"><span class="c">{!! $i('check') !!}</span> Foto temuan</li>
            </ul>
            <p class="tb-note">{!! $i('bell') !!}<span>Setelah disimpan, WhatsApp otomatis dikirim ke PIC area dan batas waktu perbaikan mulai dihitung.</span></p>
        </div>
        <div class="tb-actions">
            <button class="btn-primary bg-blue-600 hover:bg-blue-700 text-white px-5">{!! $i('send') !!} Simpan &amp; kirim ke PIC</button>
        </div>
    </aside>
</form>
</div>

@push('scripts')
<script>
    const pics = @json($areas->mapWithKeys(fn ($a) => [$a->id => $a->pics->where('aktif', true)->pluck('nama')->join(', ')]));
    const sel = document.getElementById('area_id'), info = document.getElementById('info-pic');
    const tampil = () => info.textContent = sel.value ? (pics[sel.value] ? 'PIC penerima WhatsApp: ' + pics[sel.value] : 'Area ini belum punya PIC aktif.') : '';
    sel.addEventListener('change', tampil); tampil();
</script>
<script>
    // Indikator kelengkapan (tampilan saja; tidak mengubah isi atau pengiriman form)
    (() => {
        const f = document.getElementById('tb-form');
        if (!f) return;
        const bar = document.getElementById('tb-prog-bar'), teks = document.getElementById('tb-prog-teks');
        const butir = f.querySelectorAll('#tb-chk li'), hitung = document.getElementById('tb-hitung');
        const desk = f.querySelector('#deskripsi'), utama = f.querySelector('[data-main]');
        const radio = (n) => !f.querySelector('input[name="' + n + '"]') || !!f.querySelector('input[name="' + n + '"]:checked');
        const ubah = () => {
            hitung.textContent = desk.value.length;
            const s = {
                area: !!f.querySelector('[name="area_id"]').value && radio('kategori_id'),
                lokasi: radio('lokasi_id'),
                severity: radio('severity'),
                deskripsi: desk.value.trim().length > 0,
                foto: !!utama && utama.files.length > 0,
            };
            let n = 0;
            butir.forEach((li) => { const ok = s[li.dataset.k]; li.classList.toggle('ok', ok); if (ok) n++; });
            f.querySelectorAll('[data-langkah]').forEach((c) => c.classList.toggle('done', !!s[c.dataset.langkah]));
            bar.style.width = (n / 5 * 100) + '%';
            teks.textContent = n + ' dari 5 langkah';
        };
        f.addEventListener('change', ubah);
        f.addEventListener('input', ubah);
        const pv = f.querySelector('[data-preview]');
        if (pv) new MutationObserver(ubah).observe(pv, { childList: true });
        ubah();
    })();
</script>
@endpush
@endsection
