@props([
    'lilin' => [],
    'tinggi' => 280,
    'kompak' => false,
    'judul' => 'Grafik bagan lilin progres sidak 5R',
])

@php
    $slots = array_values($lilin);
    $jumlah = count($slots);
    $padL = 44;
    $padR = 16;
    $padT = $kompak ? 20 : 26;
    $padB = $kompak ? 46 : 54;
    $slotW = match (true) {
        $jumlah <= 2 => $kompak ? 96 : 140,
        $jumlah <= 6 => $kompak ? 64 : 86,
        $jumlah <= 12 => $kompak ? 42 : 54,
        default => $kompak ? 28 : 36,
    };
    $plotW = max(160, $jumlah * $slotW);
    $lebarSvg = $padL + $plotW + $padR;
    $plotH = max(110, (int) $tinggi - $padT - $padB);
    $yBase = $padT + $plotH;
    $yUntuk = fn (float $v): float => $yBase - (max(0.0, min(100.0, $v)) / 100.0) * $plotH;
    $bodyW = min($kompak ? 16 : 22, max(10, (int) floor($slotW * 0.46)));
    $tampilLabelPersen = ! $kompak && $jumlah <= 12;

    // Kelompokkan indeks slot berdasarkan bulan untuk label & pembatas bulan di sumbu X
    $grupBulan = [];
    foreach ($slots as $idx => $slot) {
        $kunciBulan = $slot['tahun'].'-'.$slot['bulan'];
        if (! isset($grupBulan[$kunciBulan])) {
            $grupBulan[$kunciBulan] = [
                'label' => $jumlah <= 6 ? ($slot['nama_bulan'].' '.$slot['tahun']) : $slot['bulan_singkat'],
                'start' => $idx,
                'end' => $idx,
            ];
        } else {
            $grupBulan[$kunciBulan]['end'] = $idx;
        }
    }
    $grupBulan = array_values($grupBulan);

    $warnaLilin = [
        'naik' => ['fill' => '#18833d', 'stroke' => '#126a31', 'text' => '#126a31'],
        'turun' => ['fill' => '#dc2626', 'stroke' => '#b91c1c', 'text' => '#b91c1c'],
        'tetap' => ['fill' => '#f59e0b', 'stroke' => '#b45309', 'text' => '#b45309'],
        'baru' => ['fill' => '#0284c7', 'stroke' => '#0369a1', 'text' => '#0369a1'],
    ];

    $minLebarCss = $jumlah > 8 ? ($kompak ? 'min-w-[560px]' : 'min-w-[700px]') : 'w-full';
@endphp

<div class="overflow-x-auto pb-1">
    <svg viewBox="0 0 {{ $lebarSvg }} {{ (int) $tinggi }}"
         class="block h-auto w-full {{ $minLebarCss }} select-none"
         role="img"
         aria-label="{{ $judul }}">
        {{-- Latar belakang bergantian tiap bulan --}}
        @foreach($grupBulan as $gIndex => $grup)
            @php
                $gx = $padL + $grup['start'] * $slotW;
                $gw = ($grup['end'] - $grup['start'] + 1) * $slotW;
            @endphp
            @if($gIndex % 2 === 1)
                <rect x="{{ $gx }}" y="{{ $padT }}" width="{{ $gw }}" height="{{ $plotH }}" fill="#f8faf9"/>
            @endif
            @if($gIndex > 0)
                <line x1="{{ $gx }}" y1="{{ $padT }}" x2="{{ $gx }}" y2="{{ $yBase + 26 }}" stroke="#dde5df" stroke-width="1" stroke-dasharray="3 3"/>
            @endif
        @endforeach

        {{-- Garis kisi horizontal 0% - 100% --}}
        @foreach([0, 25, 50, 75, 100] as $tick)
            @php $yt = round($yUntuk((float) $tick), 2); @endphp
            <line x1="{{ $padL }}" y1="{{ $yt }}" x2="{{ $padL + $plotW }}" y2="{{ $yt }}"
                  stroke="{{ $tick === 0 ? '#cbd5ce' : '#e6ece7' }}"
                  stroke-width="1"
                  @if($tick > 0) stroke-dasharray="4 4" @endif/>
            <text x="{{ $padL - 8 }}" y="{{ $yt + 3.5 }}" text-anchor="end" fill="#67726a" font-size="{{ $kompak ? 10 : 11 }}" font-weight="600">{{ $tick }}%</text>
        @endforeach

        {{-- Setiap slot minggu + lilin --}}
        @foreach($slots as $idx => $slot)
            @php
                $cx = round($padL + ($idx + 0.5) * $slotW, 2);
                $slotX = $padL + $idx * $slotW;
                $ada = (bool) ($slot['ada_data'] ?? false);
            @endphp

            <g class="candle-slot">
                @if($ada)
                    @php
                        $open = (float) $slot['open'];
                        $close = (float) $slot['close'];
                        $high = (float) $slot['high'];
                        $low = (float) $slot['low'];

                        $yHigh = $yUntuk($high);
                        $yLow = $yUntuk($low);
                        $yOpen = $yUntuk($open);
                        $yClose = $yUntuk($close);

                        $bodyTop = min($yOpen, $yClose);
                        $bodyH = abs($yOpen - $yClose);
                        if ($bodyH < 6) {
                            $bodyTop = max($padT, min($yBase - 6, $yClose - 3));
                            $bodyH = 6;
                        }

                        $palet = $warnaLilin[$slot['arah']] ?? $warnaLilin['baru'];
                        $labelMinggu = $jumlah <= 6 ? ('Minggu '.$slot['minggu']) : $slot['label_minggu'];
                    @endphp

                    {{-- Sumbu High - Low (wick) --}}
                    <line x1="{{ $cx }}" y1="{{ round($yHigh, 2) }}" x2="{{ $cx }}" y2="{{ round($yLow, 2) }}"
                          stroke="{{ $palet['stroke'] }}" stroke-width="2" stroke-linecap="round"/>
                    <line x1="{{ $cx - 4 }}" y1="{{ round($yHigh, 2) }}" x2="{{ $cx + 4 }}" y2="{{ round($yHigh, 2) }}"
                          stroke="{{ $palet['stroke'] }}" stroke-width="1.6" stroke-linecap="round"/>
                    <line x1="{{ $cx - 4 }}" y1="{{ round($yLow, 2) }}" x2="{{ $cx + 4 }}" y2="{{ round($yLow, 2) }}"
                          stroke="{{ $palet['stroke'] }}" stroke-width="1.6" stroke-linecap="round"/>

                    {{-- Badan lilin (Open - Close) --}}
                    <rect x="{{ round($cx - $bodyW / 2, 2) }}" y="{{ round($bodyTop, 2) }}"
                          width="{{ $bodyW }}" height="{{ round($bodyH, 2) }}"
                          rx="3" fill="{{ $palet['fill'] }}" stroke="{{ $palet['stroke'] }}" stroke-width="1"/>

                    @if($tampilLabelPersen)
                        <text x="{{ $cx }}" y="{{ max(12, round($yHigh, 2) - 6) }}"
                              text-anchor="middle" fill="{{ $palet['text'] }}" font-size="11" font-weight="700">
                            {{ number_format($close, 1, ',', '') }}%
                        </text>
                    @endif
                @else
                    @php $labelMinggu = $jumlah <= 6 ? ('Minggu '.$slot['minggu']) : $slot['label_minggu']; @endphp
                    <rect x="{{ round($cx - $bodyW / 2, 2) }}" y="{{ $yBase - 3 }}"
                          width="{{ $bodyW }}" height="3" rx="1.5" fill="#dde5df"/>
                @endif

                {{-- Tick minggu --}}
                <text x="{{ $cx }}" y="{{ $yBase + 15 }}" text-anchor="middle" fill="#67726a" font-size="{{ $kompak ? 9.5 : 10.5 }}" font-weight="600">
                    {{ $labelMinggu }}
                </text>

                {{-- Area interaktif untuk tooltip --}}
                <rect x="{{ $slotX }}" y="{{ $padT }}" width="{{ $slotW }}" height="{{ $plotH + 22 }}"
                      fill="transparent"
                      class="cursor-pointer transition-colors hover:fill-brand/5 focus:fill-brand/10 focus:outline-none"
                      tabindex="0"
                      role="button"
                      aria-label="{{ $slot['label_periode'] }}"
                      data-candle='@json($slot)'/>
            </g>
        @endforeach

        {{-- Keterangan bulan di bawah minggu --}}
        @foreach($grupBulan as $grup)
            @php
                $gxCenter = $padL + (($grup['start'] + $grup['end'] + 1) / 2) * $slotW;
            @endphp
            <text x="{{ round($gxCenter, 2) }}" y="{{ $yBase + ($kompak ? 32 : 36) }}"
                  text-anchor="middle" fill="#17231b" font-size="{{ $kompak ? 10.5 : 11.5 }}" font-weight="700">
                {{ $grup['label'] }}
            </text>
        @endforeach
    </svg>
</div>
