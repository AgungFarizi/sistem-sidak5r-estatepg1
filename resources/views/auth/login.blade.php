<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · Sidak Internal 5R</title>
    <meta name="theme-color" content="#18833d">
    @include('partials.favicon')
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800,900&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        /* ===== Halaman login (mandiri, memakai warna tema yang sama) ===== */
        .lg-main { --b: var(--color-brand, #18833d); --bd: var(--color-brand-dark, #126a31); --b50: var(--color-brand-50, #eaf3ec);
                   --acc: var(--color-accent, #f9aa1d); --ink: var(--color-ink, #17231b); --mut: var(--color-muted, #67726a); --line: var(--color-line, #dde5df);
                   display: grid; place-items: center; padding: 36px 16px 44px;
                   background: radial-gradient(56rem 28rem at 8% -8%, rgba(24,131,61,.11), transparent 60%),
                               radial-gradient(40rem 24rem at 100% 100%, rgba(249,170,29,.12), transparent 60%),
                               var(--color-canvas, #f7f9f7); }

        .lg-shell { width: 100%; max-width: 1040px; display: grid; grid-template-columns: 1.05fr 1fr; background: #fff; border: 1px solid var(--line);
                    border-radius: 28px; overflow: hidden; box-shadow: 0 34px 70px -34px rgba(18,106,49,.45), 0 2px 6px rgba(23,35,27,.05); }

        /* --- Panel kiri --- */
        .lg-hero { position: relative; isolation: isolate; overflow: hidden; color: #fff; padding: 46px 44px; display: flex; flex-direction: column; justify-content: center; gap: 26px;
                   background: linear-gradient(150deg, var(--b) 0%, var(--bd) 100%); }
        .lg-hero::before { content: ''; position: absolute; z-index: -1; width: 22rem; height: 22rem; right: -9rem; top: -10rem; border-radius: 50%;
                           background: radial-gradient(closest-side, rgba(255,255,255,.20), transparent); }
        .lg-eyebrow { display: inline-flex; align-items: center; gap: 8px; align-self: flex-start; padding: 6px 12px; border-radius: 999px; font-size: 12px; font-weight: 600; letter-spacing: .02em;
                      background: rgba(255,255,255,.13); border: 1px solid rgba(255,255,255,.22); }
        .lg-eyebrow i { width: 8px; height: 8px; border-radius: 50%; background: var(--acc); box-shadow: 0 0 0 4px rgba(249,170,29,.28); }
        .lg-title { margin: 0; font-size: clamp(30px, 3.6vw, 42px); line-height: 1.1; font-weight: 800; letter-spacing: -.025em; }
        .lg-title span { display: block; color: var(--acc); white-space: nowrap; }
        .lg-lead { margin: 0; max-width: 30rem; font-size: 15px; line-height: 1.65; color: rgba(255,255,255,.88); }
        .lg-lead strong { color: #fff; }
        .lg-chips { display: flex; flex-wrap: wrap; gap: 6px; margin: 0; padding: 0; list-style: none; }
        .lg-chips li { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px 4px 4px; border-radius: 999px; font-size: 12px; font-weight: 600;
                       background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.22); }
        .lg-chips b { display: grid; place-items: center; width: 20px; height: 20px; border-radius: 50%; background: var(--acc); color: var(--ink); font-size: 11px; font-weight: 800; }
        .lg-feat { display: grid; gap: 14px; margin: 0; padding: 0; list-style: none; }
        .lg-feat li { display: flex; align-items: center; gap: 12px; font-size: 14px; line-height: 1.4; color: rgba(255,255,255,.93); }
        .lg-feat .ic { flex: none; display: grid; place-items: center; width: 38px; height: 38px; border-radius: 11px; background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.2); }
        .lg-feat svg { width: 19px; height: 19px; }


        /* --- Siluet nanas (hiasan latar panel hijau) --- */
        .lg-nanas { position: absolute; z-index: -1; color: #fff; pointer-events: none; }
        .lg-nanas-1 { width: 17rem; height: 25.5rem; right: -3.2rem; bottom: -5rem; opacity: .10; transform: rotate(14deg); animation: lg-sway 10s ease-in-out infinite; }
        .lg-nanas-2 { width: 6.5rem; height: 9.75rem; right: 8.5rem; top: 2rem; opacity: .09; transform: rotate(-18deg); }
        .lg-nanas-3 { width: 4.2rem; height: 6.3rem; left: 1.2rem; bottom: 1.4rem; opacity: .07; transform: rotate(10deg); }
        @keyframes lg-sway { 0%, 100% { transform: rotate(14deg) translateY(0); } 50% { transform: rotate(11deg) translateY(-8px); } }

        /* --- Panel kanan (form) --- */
        .lg-form { padding: 46px 46px; display: flex; flex-direction: column; justify-content: center; }
        .lg-form h2 { margin: 0; font-size: 26px; font-weight: 800; letter-spacing: -.02em; color: var(--ink); }
        .lg-sub { margin: 6px 0 24px; font-size: 14px; color: var(--mut); }
        .lg-label { display: block; margin: 0 0 6px; font-size: 14px; font-weight: 600; color: var(--ink); }
        .lg-field { position: relative; }
        .lg-field .lead { position: absolute; left: 14px; top: 50%; width: 18px; height: 18px; transform: translateY(-50%); color: var(--mut); pointer-events: none; transition: color .15s; }
        .lg-field:focus-within .lead { color: var(--b); }
        .lg-in { width: 100%; height: 50px; padding: 0 46px 0 44px; font: inherit; font-size: 16px; color: var(--ink); background: #fff; border: 1px solid #cfd9d2; border-radius: 12px; transition: border-color .15s, box-shadow .15s; }
        .lg-in::placeholder { color: #9aa59d; }
        .lg-in:focus { outline: none; border-color: var(--b); box-shadow: 0 0 0 4px rgba(24,131,61,.16); }
        .lg-in.is-err { border-color: #dc2626; }
        .lg-eye { position: absolute; right: 6px; top: 50%; transform: translateY(-50%); display: grid; place-items: center; width: 38px; height: 38px; border: 0; border-radius: 9px; background: transparent; color: var(--mut); cursor: pointer; }
        .lg-eye:hover { background: var(--color-pill, #f8faf9); color: var(--ink); }
        .lg-eye:focus-visible, .lg-btn:focus-visible, .lg-check input:focus-visible { outline: 3px solid rgba(24,131,61,.4); outline-offset: 2px; }
        .lg-eye svg { width: 19px; height: 19px; }
        .lg-caps { display: none; margin-top: 6px; font-size: 12.5px; font-weight: 600; color: var(--color-accent-ink, #b45309); }
        .lg-caps.on { display: block; }
        .lg-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin: 16px 0 20px; }
        .lg-check { display: inline-flex; align-items: center; gap: 9px; font-size: 14px; color: var(--mut); cursor: pointer; min-height: 32px; }
        .lg-check input { width: 18px; height: 18px; accent-color: var(--b); cursor: pointer; }
        .lg-btn { display: flex; align-items: center; justify-content: center; gap: 9px; width: 100%; height: 52px; border: 0; border-radius: 12px; cursor: pointer;
                  font: inherit; font-size: 16px; font-weight: 700; color: #fff; background: linear-gradient(135deg, var(--b), var(--bd));
                  box-shadow: 0 12px 22px -12px rgba(18,106,49,.8); transition: transform .15s, box-shadow .15s, filter .15s; }
        .lg-btn:hover { transform: translateY(-1px); box-shadow: 0 16px 26px -12px rgba(18,106,49,.85); filter: brightness(1.04); }
        .lg-btn:active { transform: none; }
        .lg-btn:disabled { opacity: .75; cursor: progress; transform: none; }
        .lg-btn svg { width: 19px; height: 19px; transition: transform .15s; }
        .lg-btn:hover svg { transform: translateX(3px); }
        .lg-spin { width: 18px; height: 18px; border: 2.5px solid rgba(255,255,255,.4); border-top-color: #fff; border-radius: 50%; animation: lg-spin .7s linear infinite; }
        .lg-help { margin: 20px 0 0; padding-top: 16px; border-top: 1px dashed var(--line); font-size: 13px; color: var(--mut); text-align: center; }
        .lg-alert { display: flex; gap: 10px; align-items: flex-start; margin-bottom: 18px; padding: 12px 14px; border-radius: 12px; font-size: 14px; line-height: 1.45; border: 1px solid; }
        .lg-alert svg { flex: none; width: 19px; height: 19px; margin-top: 1px; }
        .lg-alert.err { background: #fef2f2; border-color: #fecaca; color: #b91c1c; animation: lg-shake .45s; }
        .lg-alert.ok { background: var(--b50); border-color: rgba(24,131,61,.3); color: var(--bd); }
        .lg-alert.warn { background: var(--color-accent-50, #fffbeb); border-color: rgba(249,170,29,.5); color: var(--color-accent-ink, #b45309); }

        /* --- Animasi masuk --- */
        .lg-rise { animation: lg-rise .6s cubic-bezier(.22,1,.36,1) both; animation-delay: var(--d, 0s); }
        @keyframes lg-rise { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }
        @keyframes lg-spin { to { transform: rotate(360deg); } }
        @keyframes lg-float { 0%, 100% { transform: translate(0,0); } 50% { transform: translate(-10px,-12px); } }
        @keyframes lg-shake { 0%,100% { transform: none; } 20%,60% { transform: translateX(-6px); } 40%,80% { transform: translateX(6px); } }

        /* --- Responsif --- */
        @media (max-width: 900px) {
            .lg-main { padding: 22px 14px 32px; align-items: start; }
            .lg-shell { grid-template-columns: 1fr; border-radius: 24px; max-width: 520px; }
            .lg-hero { padding: 26px 24px 28px; gap: 14px; }
            .lg-nanas-1 { width: 9.5rem; height: 14.25rem; right: -2.2rem; bottom: -3.2rem; }
            .lg-nanas-2 { width: 4rem; height: 6rem; right: 6.5rem; top: .8rem; }
            .lg-nanas-3 { display: none; }
            .lg-title { font-size: 28px; }
            .lg-title span { display: inline-block; }
            .lg-lead { font-size: 14px; line-height: 1.55; }
            .lg-feat { display: none; }
            .lg-form { padding: 28px 24px 30px; }
        }
        @media (max-width: 420px) {
            .lg-main { padding: 16px 12px 28px; }
            .lg-hero { padding: 22px 20px 24px; }
            .lg-title { font-size: 25px; }
            .lg-chips li { font-size: 12px; padding-right: 10px; }
            .lg-form { padding: 24px 20px 26px; }
            .lg-form h2 { font-size: 23px; }
        }
        @media (prefers-reduced-motion: reduce) {
            .lg-rise, .lg-alert.err,
            .lg-btn, .lg-btn svg, .lg-in { transition: none; }
        }
    </style>
</head>
<body class="flex min-h-screen flex-col">
    @include('partials.header')

    <main class="lg-main flex-1">
        <div class="lg-shell lg-rise">
            {{-- ===== Panel kiri: identitas aplikasi ===== --}}
            <aside class="lg-hero">
                <svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
                    <defs>
                        <mask id="lg-hatch" maskUnits="userSpaceOnUse" x="0" y="0" width="200" height="300">
                            <rect width="200" height="300" fill="#fff"/>
                            <g stroke="#000" stroke-width="3.2" stroke-linecap="round">
                                <path d="M30 130L170 270M30 160L150 280M30 190L120 290M30 100L150 220M50 90L170 210M80 90L180 190M110 92L180 160"/>
                                <path d="M170 130L30 270M170 160L50 280M170 190L80 290M170 100L50 220M150 90L30 210M120 90L20 190M90 92L20 160"/>
                            </g>
                        </mask>
                        <symbol id="lg-nanas" viewBox="0 0 200 300">
                            <g fill="currentColor">
                                <path d="M100 118C87 84 90 42 100 4c10 38 13 80 0 114z"/>
                                <path d="M94 120C70 100 54 68 50 30c26 16 46 48 52 90z"/>
                                <path d="M106 120c24-20 40-52 44-90-26 16-46 48-52 90z"/>
                                <path d="M90 124C62 116 34 100 14 70c32 4 62 24 82 54z"/>
                                <path d="M110 124c28-8 56-24 76-54-32 4-62 24-82 54z"/>
                                <ellipse cx="100" cy="200" rx="64" ry="90" mask="url(#lg-hatch)"/>
                            </g>
                        </symbol>
                    </defs>
                </svg>
                <svg class="lg-nanas lg-nanas-1" viewBox="0 0 200 300" aria-hidden="true"><use href="#lg-nanas"/></svg>
                <svg class="lg-nanas lg-nanas-2" viewBox="0 0 200 300" aria-hidden="true"><use href="#lg-nanas"/></svg>
                <svg class="lg-nanas lg-nanas-3" viewBox="0 0 200 300" aria-hidden="true"><use href="#lg-nanas"/></svg>
                <span class="lg-eyebrow lg-rise" style="--d:.1s"><i></i> Sistem Sidak 5R Tempat Kerja</span>
                <h1 class="lg-title lg-rise" style="--d:.15s">Sidak Internal 5R <span>Estate PG1</span></h1>
                <p class="lg-lead lg-rise" style="--d:.2s">Catat temuan <strong>Ringkas, Rapi, Resik, Rawat, Rajin</strong> saat sidak, pantau tindak lanjut PIC, dan simpan bukti perbaikannya.</p>
                <ul class="lg-chips lg-rise" style="--d:.25s" aria-label="Lima prinsip 5R">
                    @foreach(['Ringkas', 'Rapi', 'Resik', 'Rawat', 'Rajin'] as $i => $r)
                        <li><b>{{ $i + 1 }}</b>{{ $r }}</li>
                    @endforeach
                </ul>
                <ul class="lg-feat lg-rise" style="--d:.3s">
                    <li><span class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13.5" r="3.5"/></svg></span>Catat temuan lengkap dengan foto langsung dari HP</li>
                    <li><span class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 3L10 14"/><path d="M21 3l-7 18-4-7-7-4z"/></svg></span>PIC menerima tugas dan mengirim bukti perbaikan</li>
                    <li><span class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.7 2.7L16 9.5"/></svg></span>Verifikasi hasil dan pantau skor 5R tiap area</li>
                </ul>
            </aside>

            {{-- ===== Panel kanan: form login ===== --}}
            <section class="lg-form">
                <h2 class="lg-rise" style="--d:.1s">Selamat datang</h2>
                <p class="lg-sub lg-rise" style="--d:.14s">Masuk untuk melanjutkan ke Sidak Internal 5R.</p>

                @foreach(['ok' => 'ok', 'warning' => 'warn', 'error' => 'err'] as $kunci => $kelas)
                    @if(session($kunci))<div class="lg-alert {{ $kelas }}" role="status">{{ session($kunci) }}</div>@endif
                @endforeach
                @if($errors->any())
                    <div class="lg-alert err" role="alert">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16.5v.01"/></svg>
                        <div>@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}" id="form-login">
                    @csrf
                    <div class="lg-rise" style="--d:.18s">
                        <label class="lg-label" for="username">Username</label>
                        <div class="lg-field">
                            <svg class="lead" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                            <input id="username" name="username" value="{{ old('username') }}" class="lg-in {{ $errors->any() ? 'is-err' : '' }}" placeholder="Masukkan username" autocomplete="username" autocapitalize="none" autofocus required>
                        </div>
                    </div>

                    <div class="lg-rise" style="--d:.22s; margin-top:16px">
                        <label class="lg-label" for="password">Password</label>
                        <div class="lg-field">
                            <svg class="lead" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                            <input id="password" type="password" name="password" class="lg-in" placeholder="Masukkan password" autocomplete="current-password" required>
                            <button type="button" class="lg-eye" id="lg-toggle" aria-label="Tampilkan password" aria-pressed="false">
                                <svg id="lg-eye-on" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg id="lg-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="display:none"><path d="M3 3l18 18"/><path d="M10.6 6.1A9.7 9.7 0 0 1 12 6c6 0 10 6 10 6a17 17 0 0 1-3.2 3.9M6.6 7.6C3.9 9.4 2 12 2 12s4 7 10 7a9.7 9.7 0 0 0 4-.9"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                            </button>
                        </div>
                        <div class="lg-caps" id="lg-caps" role="status">Caps Lock sedang aktif</div>
                    </div>

                    <div class="lg-row lg-rise" style="--d:.26s">
                        <label class="lg-check"><input type="checkbox" name="remember"> Ingat saya di perangkat ini</label>
                    </div>

                    <button class="lg-btn lg-rise" style="--d:.3s" id="lg-submit">
                        <span id="lg-label">Masuk</span>
                        <svg id="lg-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </button>
                </form>

                <p class="lg-help lg-rise" style="--d:.34s">Lupa password atau akun belum aktif? Hubungi admin sistem.</p>
            </section>
        </div>
    </main>

    <footer class="border-t border-line bg-white py-4 text-center text-xs text-muted">
        Sidak Internal 5R · Manajemen &amp; K3
    </footer>

    <script>
    (function () {
        var pw = document.getElementById('password'), tg = document.getElementById('lg-toggle'),
            on = document.getElementById('lg-eye-on'), off = document.getElementById('lg-eye-off'),
            caps = document.getElementById('lg-caps'), form = document.getElementById('form-login'),
            btn = document.getElementById('lg-submit');

        tg.addEventListener('click', function () {
            var show = pw.type === 'password';
            pw.type = show ? 'text' : 'password';
            on.style.display = show ? 'none' : ''; off.style.display = show ? '' : 'none';
            tg.setAttribute('aria-pressed', show ? 'true' : 'false');
            tg.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
            pw.focus();
        });

        function cek(e) { if (e.getModifierState) caps.classList.toggle('on', e.getModifierState('CapsLock')); }
        pw.addEventListener('keydown', cek); pw.addEventListener('keyup', cek);
        pw.addEventListener('blur', function () { caps.classList.remove('on'); });

        // Cegah klik ganda & beri tanda sedang memproses (form tetap terkirim seperti biasa)
        form.addEventListener('submit', function () {
            if (!form.checkValidity()) return;
            setTimeout(function () {
                btn.disabled = true;
                document.getElementById('lg-label').textContent = 'Memproses…';
                document.getElementById('lg-arrow').outerHTML = '<span class="lg-spin" aria-hidden="true"></span>';
            }, 0);
        });
        // Tombol "kembali" di browser: pulihkan tombol
        window.addEventListener('pageshow', function (e) { if (e.persisted) location.reload(); });
    })();
    </script>
</body>
</html>
