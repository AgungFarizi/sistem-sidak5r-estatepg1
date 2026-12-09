{{-- Cincin nilai 1-5: lingkaran progres dengan angka rata-rata di tengah --}}
@props(['rata' => null, 'ukuran' => 'h-24 w-24', 'terang' => false, 'besar' => false])
@php
    $keliling = 2 * M_PI * 36;
    $bagian = $rata === null ? 0 : max(0, min(1, $rata / 5));
    $isi = round($bagian * $keliling, 2);
    $warna = \App\Models\Penilaian::warna($rata === null ? null : (int) round($rata));
    // Kelas ditulis utuh agar terdeteksi Tailwind
    $garis = $terang ? 'stroke-white' : match ($warna[0]) {
        'bg-brand' => 'stroke-brand',
        'bg-accent' => 'stroke-accent',
        'bg-red-500' => 'stroke-red-500',
        default => 'stroke-line',
    };
    $jalur = $terang ? 'stroke-white/20' : 'stroke-line';
    $angka = $terang ? 'text-white' : $warna[1];
@endphp
<div {{ $attributes->merge(['class' => 'relative shrink-0 '.$ukuran]) }}>
    <svg viewBox="0 0 88 88" class="h-full w-full -rotate-90" aria-hidden="true">
        <circle cx="44" cy="44" r="36" fill="none" stroke-width="8" class="{{ $jalur }}"/>
        @if($rata !== null)
            <circle cx="44" cy="44" r="36" fill="none" stroke-width="8" stroke-linecap="round" class="ring-draw {{ $garis }}" style="stroke-dasharray: {{ $isi }} {{ round($keliling, 2) }}"/>
        @endif
    </svg>
    <div class="absolute inset-0 grid place-items-center text-center">
        <div>
            <span class="block font-extrabold leading-none {{ $besar ? 'text-3xl' : 'text-xl' }} {{ $angka }}">{{ $rata === null ? '-' : number_format($rata, 2, ',', '') }}</span>
            <span class="mt-0.5 block text-[10px] font-medium {{ $terang ? 'text-white/70' : 'text-muted' }}">dari 5</span>
        </div>
    </div>
</div>