{{-- Ringkasan nilai satu area: rata-rata nilai terakhir seluruh lokasi dan arah perubahannya --}}
@php
    $arah = $a['arah'];
    [$ikon, $chip, $border, $teksArah] = match ($arah) {
        'naik'  => ['arrow-up', 'bg-brand-50 text-brand', 'border-t-brand', 'Naik'],
        'turun' => ['arrow-down', 'bg-red-50 text-red-700', 'border-t-red-500', 'Turun'],
        'tetap' => ['minus', 'bg-sky-50 text-sky-700', 'border-t-sky-500', 'Tetap'],
        'baru'  => ['star', 'bg-slate-100 text-slate-600', 'border-t-line', 'Penilaian pertama'],
        default => ['clock', 'bg-slate-100 text-slate-500', 'border-t-line', 'Belum dinilai'],
    };
    $warna = \App\Models\Penilaian::warna($a['rata'] !== null ? (int) round($a['rata']) : null);
    $persen = $a['persen'];
@endphp
<div class="card score-card border-t-4 {{ $border }} p-4 sm:p-5" data-score-animate style="--score-delay: {{ $animasiDelay ?? 0 }}ms">
    <div class="flex items-start justify-between gap-2">
        <span class="flex min-w-0 items-center gap-1.5 text-sm font-bold"><x-icon name="pin" class="h-4 w-4 shrink-0 text-muted"/><span class="truncate">{{ $a['area']->nama }}</span></span>
        <span class="badge shrink-0 {{ $chip }}"><x-icon :name="$ikon" class="h-3.5 w-3.5"/> {{ $teksArah }}@if($persen !== null && $arah !== 'tetap') {{ $persen > 0 ? '+' : '' }}{{ $persen }}%@endif</span>
    </div>
    @if($a['rata'] !== null)
        <div class="mt-2 flex items-baseline gap-1"><span class="text-4xl font-extrabold leading-none {{ $warna[1] }}">{{ number_format($a['rata'], 1, ',', '') }}</span><span class="text-sm text-muted">/ 5 · {{ $a['persen_nilai'] }}%</span></div>
        <div class="mt-3 h-2 overflow-hidden rounded-full bg-line"><div class="score-progress-fill h-full rounded-full {{ $warna[0] }}" style="width: {{ $a['persen_nilai'] }}%"></div></div>
    @else
        <p class="mt-2 text-sm text-muted">Belum ada penilaian.</p>
    @endif
    <ul class="mt-3 space-y-1.5 text-sm">
        @foreach($a['lokasi'] as $s)
            @php
                $ik = match ($s['arah']) { 'naik' => ['arrow-up', 'text-brand'], 'turun' => ['arrow-down', 'text-red-700'], 'tetap' => ['minus', 'text-sky-700'], default => ['minus', 'text-muted'] };
            @endphp
            <li class="flex items-center justify-between gap-2">
                <span class="truncate">{{ $s['lokasi']->nama }}</span>
                <span class="flex shrink-0 items-center gap-1.5 font-semibold">
                    @if($s['nilai'] !== null)
                        <x-icon :name="$ik[0]" class="h-3.5 w-3.5 {{ $ik[1] }}"/>
                        @if($s['persen'] !== null && $s['arah'] !== 'tetap')<span class="text-xs {{ $ik[1] }}">{{ $s['persen'] > 0 ? '+' : '' }}{{ $s['persen'] }}%</span>@endif
                        <span>{{ $s['nilai'] }}</span>
                    @else
                        <span class="text-xs font-normal text-muted">belum dinilai</span>
                    @endif
                </span>
            </li>
        @endforeach
    </ul>
</div>
