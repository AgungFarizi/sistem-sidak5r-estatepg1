@props(['riwayat' => [], 'maks' => 6])
{{-- Grafik batang mini: riwayat nilai 1-5 (kiri = lama, kanan = terbaru) --}}
@php
    $data = array_slice($riwayat, -$maks);
    $kosong = $maks - count($data);
    $lebar = 14; $jarak = 7; $tinggiMaks = 34; $dasar = 38;
@endphp
<svg viewBox="0 0 {{ $maks * ($lebar + $jarak) - $jarak }} 40" {{ $attributes->merge(['class' => 'h-12 w-28']) }} role="img" aria-label="Grafik nilai terakhir">
    @for($i = 0; $i < $kosong; $i++)
        <rect x="{{ $i * ($lebar + $jarak) }}" y="{{ $dasar - 2 }}" width="{{ $lebar }}" height="2" rx="1" class="fill-line"/>
    @endfor
    @foreach($data as $k => $r)
        @php
            $h = max(4, $r['nilai'] / 5 * $tinggiMaks);
            $x = ($kosong + $k) * ($lebar + $jarak);
            $akhir = $k === count($data) - 1;
            $kelas = $r['nilai'] >= 4 ? 'fill-brand' : ($r['nilai'] === 3 ? 'fill-accent' : 'fill-red-500');
        @endphp
        <rect x="{{ $x }}" y="{{ $dasar - $h }}" width="{{ $lebar }}" height="{{ $h }}" rx="2.5" class="score-mini-bar {{ $kelas }}" style="--bar-delay: {{ $k * 70 }}ms" opacity="{{ $akhir ? 1 : .5 }}">
            <title>{{ $r['tanggal']->format('d/m/Y H:i') }}: nilai {{ $r['nilai'] }}</title>
        </rect>
    @endforeach
</svg>
