<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') | Sidak Internal 5R - Estate PG1 </title>
    <meta name="theme-color" content="#18833d">
    @include('partials.favicon')
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col">
    <div class="page-loader" data-page-loader aria-hidden="true"><div class="page-loader-bar"></div></div>
    @include('partials.header')
    <main class="flex-1">
        <div class="mx-auto w-full max-w-none px-4 py-8 sm:px-6 sm:py-10">
            @include('partials.flash')
            @yield('content')
        </div>
    </main>
    <dialog data-image-preview-dialog aria-label="Pratinjau gambar" class="fixed inset-0 m-0 h-dvh max-h-none w-screen max-w-none border-0 bg-transparent p-4 backdrop:bg-black/90 sm:p-6">
        <div class="relative flex h-full w-full items-center justify-center">
            <button type="button" data-image-preview-close aria-label="Tutup gambar" class="absolute right-2 top-2 z-10 inline-flex h-11 items-center gap-2 rounded-full bg-white px-4 text-sm font-semibold text-ink shadow-lg transition hover:bg-gray-100">
                <x-icon name="x" class="size-5"/>
                <span>Tutup</span>
            </button>
            <img data-image-preview-image alt="" class="max-h-full max-w-full rounded-lg object-contain shadow-2xl">
        </div>
    </dialog>
    <footer class="border-t border-line bg-white py-4 text-center text-xs text-muted">
        © 2026 Sidak Internal 5R - Estate PG1 v1.1
    </footer>
    @stack('scripts')
    <script>
        (() => {
            const loader = document.querySelector('[data-page-loader]');
            const showLoader = () => loader?.classList.add('is-visible');
            window.addEventListener('pageshow', () => loader?.classList.remove('is-visible'));
            document.addEventListener('click', (event) => {
                const link = event.target.closest('a[href]');
                if (link && link.origin === location.origin && !link.hash && !link.hasAttribute('download') && !event.defaultPrevented && event.button === 0 && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey) showLoader();
            });
            document.addEventListener('submit', (event) => {
                if (event.target.method.toLowerCase() !== 'dialog') showLoader();
            });
        })();
    </script>
</body>
</html>
