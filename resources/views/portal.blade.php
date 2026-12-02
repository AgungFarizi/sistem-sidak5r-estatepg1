@extends('layouts.app')

@section('title', 'Portal Sistem')

@section('content')
    <div class="flex min-h-[calc(100dvh-12rem)] items-center justify-center py-6">
        <section class="relative w-full max-w-md overflow-hidden rounded-2xl border border-line bg-white shadow-[0_24px_60px_-32px_rgba(18,106,49,0.38)]"
                 style="border-radius:28px;">
                 
            {{-- Header --}}
            <div class="relative px-6 pb-7 pt-9 text-center sm:px-8"
                 style="background:linear-gradient(to bottom, rgba(18,106,49,0.08), rgba(255,255,255,0) 90%);">

                {{-- Pola titik dekoratif --}}
                <div aria-hidden="true" class="pointer-events-none absolute inset-0"
                     style="background-image:radial-gradient(rgba(18,106,49,0.14) 1px, transparent 1px);background-size:18px 18px;-webkit-mask-image:linear-gradient(to bottom,#000,transparent 80%);mask-image:linear-gradient(to bottom,#000,transparent 80%);"></div>

                {{-- Ikon --}}
                <div class="relative mx-auto" style="width:72px;height:72px;">
                    <span aria-hidden="true" class="absolute rounded-3xl"
                          style="inset:-8px;border:1px dashed rgba(18,106,49,0.3);"></span>
                    <div class="relative grid place-items-center bg-brand text-white"
                         style="width:72px;height:72px;border-radius:22px;box-shadow:0 0 0 4px #fff, 0 12px 24px -8px rgba(18,106,49,0.5);background-image:linear-gradient(135deg, rgba(255,255,255,0.28), rgba(255,255,255,0) 60%);">
                        <x-icon name="shield" class="size-7"/>
                    </div>
                </div>

                {{-- Label pill --}}
                <p class="relative mt-6 inline-flex items-center gap-2 rounded-full border border-brand/15 bg-white px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.16em] text-brand">
                    <span class="inline-block rounded-full bg-brand" style="width:6px;height:6px;"></span>
                    Estate PG1
                </p>

                <h1 class="relative mt-3 text-2xl font-extrabold tracking-tight text-ink sm:text-[28px]">Sidak Internal 5R</h1>
                <p class="relative mx-auto mt-2 max-w-sm text-sm leading-6 text-muted">
                    Wujudkan lingkungan kerja yang ringkas, rapi, resik, rawat, dan rajin bersama-sama.
                </p>
            </div>

            {{-- Body --}}
            <div class="px-5 pb-6 sm:px-7">

                {{-- Kartu sistem --}}
                <div class="relative overflow-hidden rounded-2xl border border-line p-4"
                     style="background:#fbfcfb;">
                    <span aria-hidden="true" class="absolute bg-brand"
                          style="left:0;top:14px;bottom:14px;width:4px;border-radius:0 4px 4px 0;"></span>

                    <div class="flex items-center gap-3 pl-2">
                        <div class="grid size-11 shrink-0 place-items-center rounded-xl border border-brand/15 bg-brand-50 text-brand">
                            <x-icon name="list" class="size-5"/>
                        </div>
                        <div class="min-w-0 flex-1">
                            <h2 class="font-bold text-ink">Sidak Internal 5R</h2>
                            <p class="mt-1 text-sm text-brand">Sistem Informasi Sidak Estate PG1</p>
                        </div>
                        <span class="self-start rounded-full bg-accent/30 px-2.5 py-1 text-xs font-bold text-ink">5R</span>
                    </div>
                </div>

                {{-- Tombol --}}
                <a href="{{ route('login') }}"
                   class="group mt-4 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-brand px-5 py-3 text-sm font-bold text-white shadow-md shadow-brand/20 transition duration-200 ease-out hover:-translate-y-0.5 hover:bg-brand-dark hover:shadow-lg active:translate-y-0 active:scale-[0.99] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 motion-reduce:transform-none motion-reduce:transition-none"
                   style="border-radius:16px;background-image:linear-gradient(to bottom, rgba(255,255,255,0.14), rgba(255,255,255,0));">
                    Masuk ke Sistem
                    <x-icon name="arrow-right" class="size-[18px] transition-transform duration-200 group-hover:translate-x-1 group-active:translate-x-0 motion-reduce:transform-none motion-reduce:transition-none"/>
                </a>

                <p class="mt-4 text-center text-xs text-muted">Gunakan akun pengguna yang sudah terdaftar.</p>
            </div>
        </section>
    </div>
@endsection


