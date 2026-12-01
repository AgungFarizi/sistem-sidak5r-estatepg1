@php
    $u = auth()->user();
    $logo = file_exists(public_path('images/logo.png')) ? asset('images/logo.png') : null;
    $nav = [];
    // Warna ikon per menu; kelas ditulis utuh agar terdeteksi Tailwind
    $tint = [
        'sky'     => 'bg-sky-50 text-sky-600',
        'indigo'  => 'bg-indigo-50 text-indigo-600',
        'teal'    => 'bg-teal-50 text-teal-600',
        'orange'  => 'bg-orange-50 text-orange-600',
        'emerald' => 'bg-emerald-50 text-emerald-600',
        'amber'   => 'bg-amber-50 text-amber-600',
        'rose'    => 'bg-rose-50 text-rose-600',
        'cyan'    => 'bg-cyan-50 text-cyan-600',
        'violet'  => 'bg-violet-50 text-violet-600',
        'blue'    => 'bg-blue-50 text-blue-600',
        'slate'   => 'bg-slate-100 text-slate-600',
        'green'   => 'bg-brand-50 text-brand',
    ];
    if ($u) {
        $nav[] = ['Dashboard', 'dashboard', 'home', 'dashboard', 'sky', 'utama'];
        $nav[] = ['Daftar Hasil Sidak', 'temuan.index', 'list', 'temuan.index', 'indigo', 'utama'];
        if ($u->isRole('admin', 'mandor', 'kabag')) $nav[] = ['Laporan Foto Temuan', 'temuan.laporan-foto', 'download', 'temuan.laporan-foto', 'teal', 'utama'];
        if ($u->isRole('mandor')) $nav[] = ['Buat Temuan Baru', 'temuan.create', 'plus', 'temuan.create', 'orange', 'utama'];
        if ($u->isRole('mandor')) $nav[] = ['Beri Nilai 5R', 'penilaian.create', 'check', 'penilaian.create', 'emerald', 'utama'];
        $nav[] = ['Nilai 5R', 'penilaian.index', 'star', 'penilaian.index', 'amber', 'utama'];
        if ($u->isRole('admin')) {
            $nav[] = ['Persetujuan Perpanjangan', 'perpanjangan.index', 'clock', 'perpanjangan.index', 'rose', 'admin'];
            $nav[] = ['Master Area', ['master.index', 'areas'], 'pin', 'master.index', 'cyan', 'admin'];
            $nav[] = ['Master Lokasi', ['master.index', 'lokasi'], 'pin', 'master.index', 'teal', 'admin'];
            $nav[] = ['Master PIC', ['master.index', 'pics'], 'users', 'master.index', 'violet', 'admin'];
            $nav[] = ['Pengguna', ['master.index', 'users'], 'user', 'master.index', 'blue', 'admin'];
            $nav[] = ['Pengaturan', 'pengaturan', 'settings', 'pengaturan', 'slate', 'admin'];
        }
    }
@endphp
<header class="border-b border-line bg-white">
    <div class="mx-auto flex h-[76px] max-w-[1400px] items-center justify-between gap-3 px-4 sm:h-[82px] sm:px-8 lg:px-16">
        <a href="{{ url('/') }}" class="flex min-w-0 items-center gap-3 sm:gap-4">
            @if($logo)
                <img src="{{ $logo }}" alt="Logo" class="h-9 w-auto shrink-0 sm:h-11">
            @else
                <span class="text-2xl font-extrabold tracking-tight text-brand">GGF</span>
            @endif
            <span class="min-w-0 leading-tight">
                <span class="block truncate text-base font-bold text-ink sm:text-[17px]">Portal Sidak Internal 5R</span>
                <span class="block truncate text-xs text-muted sm:text-sm">Sitem Informasi Sidak Internal 5R Estate PG1</span>
            </span>
        </a>

        <div class="flex shrink-0 items-center gap-2 sm:gap-3">
            @unless($u)
                <a href="{{ config('sidak.portal_url') }}" class="btn-pill" title="Portal Utama">
                    <x-icon name="globe" class="h-[18px] w-[18px] text-muted"/>
                    <span class="hidden sm:inline">Portal Utama</span>
                </a>
                @php
                    $portalSistem = config('sidak.portal_sistem_url');
                    $portalSistem = (is_string($portalSistem) && $portalSistem !== '' && $portalSistem !== '#') ? $portalSistem : route('portal.system');
                @endphp
                <a href="{{ $portalSistem }}" class="btn-pill" title="Portal Sistem">
                    <x-icon name="home" class="h-[18px] w-[18px] text-muted"/>
                    <span class="hidden sm:inline">Portal Sistem</span>
                </a>
            @endunless

            @if($u)
            <details class="relative" data-menu>
                <summary class="btn-pill cursor-pointer list-none select-none" title="Daftar Menu">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center overflow-hidden rounded-full bg-brand-50 text-brand">
                        @if($u->profile_photo_path)
                            <img src="{{ $u->profilePhotoUrl() }}" alt="" class="h-full w-full object-cover">
                        @else
                            <x-icon name="user" class="h-4 w-4"/>
                        @endif
                    </span>
                    <x-icon name="menu" class="h-[18px] w-[18px] text-muted"/>
                    <span class="hidden sm:inline">Daftar Menu</span>
                </summary>
                <div class="absolute right-0 z-40 mt-2 w-[min(18rem,calc(100vw-2rem))] rounded-xl border border-line bg-white p-2 shadow-lg">
                    <div class="flex items-center gap-3 border-b border-line px-3 pb-3 pt-1">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-full bg-brand-50 text-brand">
                            @if($u->profile_photo_path)
                                <img src="{{ $u->profilePhotoUrl() }}" alt="Foto profil {{ $u->name }}" class="h-full w-full object-cover">
                            @else
                                <x-icon name="user" class="h-5 w-5"/>
                            @endif
                        </span>
                        <div class="min-w-0">
                            <div class="truncate text-sm font-semibold">{{ $u->name }}</div>
                            <div class="truncate text-xs text-muted">{{ $u->role_label }}</div>
                        </div>
                    </div>
                    <nav class="max-h-[60vh] overflow-y-auto py-1">
                        @php $grupSebelumnya = null; @endphp
                        @foreach($nav as [$label, $route, $icon, $match, $warna, $grup])
                            @php
                                $href = is_array($route) ? route($route[0], $route[1]) : route($route);
                                $aktif = is_array($route) ? (request()->routeIs($match) && request()->route('entity') === $route[1]) : request()->routeIs($match);
                            @endphp
                            @if($grup === 'admin' && $grupSebelumnya !== 'admin')
                                <div class="mx-3 mb-1 mt-2 flex items-center gap-2 border-t border-line pt-3 text-[11px] font-semibold uppercase tracking-wider text-muted">Administrasi</div>
                            @endif
                            @php $grupSebelumnya = $grup; @endphp
                            <a href="{{ $href }}" class="group flex items-center gap-3 rounded-lg px-2.5 py-1.5 text-sm transition {{ $aktif ? 'bg-brand-50 font-semibold text-brand' : 'text-ink hover:bg-pill' }}">
                                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg transition group-hover:scale-105 {{ $tint[$warna] }} {{ $aktif ? 'ring-1 ring-current/30' : '' }}">
                                    <x-icon :name="$icon" class="h-[18px] w-[18px]"/>
                                </span>
                                {{ $label }}
                            </a>
                        @endforeach
                        @if($u->isRole('mandor'))
                            {{-- Fitur Eksternal: belum tersedia. Teks "Tahap Pembuatan" muncul saat kursor diarahkan ke tombol --}}
                            <button type="button" data-eksternal aria-disabled="true" title="Tahap Pembuatan" class="group flex w-full cursor-not-allowed items-center gap-3 rounded-lg px-2.5 py-1.5 text-left text-sm text-ink transition hover:bg-pill focus-visible:bg-pill focus-visible:outline-none">
                                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg {{ $tint['violet'] }}"><x-icon name="globe" class="h-[18px] w-[18px]"/></span>
                                <span class="flex-1">Eksternal</span>
                                <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-700 opacity-0 transition group-hover:opacity-100 group-focus-visible:opacity-100 group-data-[info]:opacity-100">Tahap Pembuatan</span>
                            </button>
                        @endif
                        <a href="{{ route('profil') }}" class="group mt-1 flex items-center gap-3 rounded-lg border-t border-line px-2.5 py-1.5 pt-2.5 text-sm text-ink hover:bg-pill">
                            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg transition group-hover:scale-105 {{ $tint['green'] }}"><x-icon name="shield" class="h-[18px] w-[18px]"/></span>
                            Profil &amp; WhatsApp
                        </a>
                    </nav>
                    <form method="POST" action="{{ route('logout') }}" class="border-t border-line pt-1">
                        @csrf
                        <button class="group flex w-full items-center gap-3 rounded-lg px-2.5 py-1.5 text-sm font-medium text-red-700 hover:bg-red-50"><span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-red-50 text-red-600 transition group-hover:scale-105"><x-icon name="logout" class="h-[18px] w-[18px]"/></span> Keluar</button>
                    </form>
                </div>
            </details>
            @endif
        </div>
    </div>
</header>

@if($u && $u->isRole('mandor'))
    @push('scripts')
    {{-- Layar sentuh tidak punya hover: ketuk tombol Eksternal menampilkan teks "Tahap Pembuatan" sebentar --}}
    <script>
    (() => {
        const tombol = document.querySelector('[data-eksternal]');
        if (!tombol) return;
        let timer;
        tombol.addEventListener('click', () => {
            tombol.setAttribute('data-info', '');
            clearTimeout(timer);
            timer = setTimeout(() => tombol.removeAttribute('data-info'), 2500);
        });
    })();
    </script>
    @endpush
@endif
