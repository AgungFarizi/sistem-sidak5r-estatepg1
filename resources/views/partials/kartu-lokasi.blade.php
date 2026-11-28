{{-- Kartu nilai satu lokasi: nilai terakhir, arah perubahan (naik/turun), persen, grafik batang --}}
@php
    $arah = $s['arah'];
    [$ikon, $chip, $border, $teksArah] = match ($arah) {
        'naik'  => ['arrow-up', 'bg-brand-50 text-brand', 'border-t-brand', 'Naik'],
        'turun' => ['arrow-down', 'bg-red-50 text-red-700', 'border-t-red-500', 'Turun'],
        'tetap' => ['minus', 'bg-sky-50 text-sky-700', 'border-t-sky-500', 'Tetap'],
        'baru'  => ['star', 'bg-slate-100 text-slate-600', 'border-t-line', 'Penilaian pertama'],
        default => ['clock', 'bg-slate-100 text-slate-500', 'border-t-line', 'Belum dinilai'],
    };
    $warna = \App\Models\Penilaian::warna($s['nilai']);
    $persen = $s['persen'];
@endphp
<div class="card score-card border-t-4 {{ $border }} p-4 sm:p-5" data-score-animate style="--score-delay: {{ $animasiDelay ?? 0 }}ms">
    <div class="flex items-start justify-between gap-2">
        <div class="min-w-0">
            <div class="flex items-center gap-1.5 font-bold"><x-icon name="pin" class="h-4 w-4 shrink-0 text-muted"/><span class="truncate">{{ $s['lokasi']->nama }}</span></div>
            @if(!empty($tampilArea))<div class="truncate text-xs text-muted">{{ $s['lokasi']->area->nama ?? '' }}</div>@endif
        </div>
        <span class="badge shrink-0 {{ $chip }}">
            <x-icon :name="$ikon" class="h-3.5 w-3.5"/>
            {{ $teksArah }}@if($persen !== null && $arah !== 'tetap') {{ $persen > 0 ? '+' : '' }}{{ $persen }}%@endif
        </span>
    </div>

    <div class="mt-3 flex items-end justify-between gap-3">
        @if($s['nilai'] !== null)
            <div>
                <div class="flex items-baseline gap-1"><span class="text-4xl font-extrabold leading-none {{ $warna[1] }}">{{ $s['nilai'] }}</span><span class="text-sm text-muted">/ 5</span></div>
                <div class="mt-1 text-xs font-semibold {{ $warna[1] }}">{{ \App\Models\Penilaian::LABEL[$s['nilai']] }} · {{ $s['persen_nilai'] }}%</div>
            </div>
            <x-mini-chart :riwayat="$s['riwayat']"/>
        @else
            <p class="text-sm text-muted">Belum ada penilaian untuk lokasi ini.</p>
        @endif
    </div>

    @if($s['nilai'] !== null)
        <div class="mt-3 h-2 overflow-hidden rounded-full bg-line"><div class="score-progress-fill h-full rounded-full {{ $warna[0] }}" style="width: {{ $s['persen_nilai'] }}%"></div></div>
        <div class="mt-2 flex flex-wrap items-center justify-between gap-x-3 gap-y-0.5 text-xs text-muted">
            <span>
                @if($s['sebelumnya'] !== null)
                    Sebelumnya {{ $s['sebelumnya'] }} &rarr; {{ $s['nilai'] }}
                    ({{ $s['selisih'] > 0 ? '+' : '' }}{{ $s['selisih'] }}@if($persen !== null), {{ $persen > 0 ? '+' : '' }}{{ $persen }}%@endif)
                @else
                    Belum ada pembanding
                @endif
            </span>
            <span>{{ $s['tanggal']->format('d/m H:i') }}@if($s['oleh']) · {{ $s['oleh'] }}@endif</span>
        </div>
    @endif
</div>
