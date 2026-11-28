@php
    $u = auth()->user();
    $logo = file_exists(public_path('images/logo.png')) ? asset('images/logo.png') : null;
    $nav = [];
    if ($u) {
        $nav[] = ['Dashboard', 'dashboard', 'home', 'dashboard'];
        $nav[] = ['Daftar Hasil Sidak', 'temuan.index', 'list', 'temuan.index'];
        if ($u->isRole('admin', 'mandor', 'kabag')) $nav[] = ['Laporan Foto Temuan', 'temuan.laporan-foto', 'download', 'temuan.laporan-foto'];
        if ($u->isRole('mandor')) $nav[] = ['Buat Temuan Baru', 'temuan.create', 'plus', 'temuan.create'];
        if ($u->isRole('mandor')) $nav[] = ['Beri Nilai 5R', 'penilaian.create', 'check', 'penilaian.create'];
        $nav[] = ['Nilai 5R', 'penilaian.index', 'star', 'penilaian.index'];
        if ($u->isRole('admin')) {
            $nav[] = ['Persetujuan Perpanjangan', 'perpanjangan.index', 'clock', 'perpanjangan.index'];
            $nav[] = ['Master Area', ['master.index', 'areas'], 'pin', 'master.index'];
            $nav[] = ['Master Lokasi', ['master.index', 'lokasi'], 'pin', 'master.index'];
            $nav[] = ['Master PIC', ['master.index', 'pics'], 'users', 'master.index'];
            $nav[] = ['Pengguna', ['master.index', 'users'], 'user', 'master.index'];
            $nav[] = ['Hari Libur', ['master.index', 'libur'], 'calendar', 'master.index'];
            $nav[] = ['Pengaturan', 'pengaturan', 'settings', 'pengaturan'];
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
                <a href="{{ route('portal.system') }}" class="btn-pill" title="Portal Sistem">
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
                        @foreach($nav as [$label, $route, $icon, $match])
                            @php
                                $href = is_array($route) ? route($route[0], $route[1]) : route($route);
                                $aktif = is_array($route) ? (request()->routeIs($match) && request()->route('entity') === $route[1]) : request()->routeIs($match);
                            @endphp
                            <a href="{{ $href }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm {{ $aktif ? 'bg-brand-50 font-semibold text-brand' : 'text-ink hover:bg-pill' }}">
                                <x-icon :name="$icon" class="h-[18px] w-[18px] {{ $aktif ? 'text-brand' : 'text-muted' }}"/> {{ $label }}
                            </a>
                        @endforeach
                        <a href="{{ route('profil') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm hover:bg-pill"><x-icon name="shield" class="h-[18px] w-[18px] text-muted"/> Profil &amp; WhatsApp</a>
                    </nav>
                    <form method="POST" action="{{ route('logout') }}" class="border-t border-line pt-1">
                        @csrf
                        <button class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm text-red-700 hover:bg-red-50"><x-icon name="logout" class="h-[18px] w-[18px]"/> Keluar</button>
                    </form>
                </div>
            </details>
            @endif
        </div>
    </div>
</header>
