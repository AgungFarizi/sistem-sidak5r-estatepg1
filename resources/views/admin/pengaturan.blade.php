@extends('layouts.app')
@section('title', 'Pengaturan')
@section('content')
<h1 class="text-2xl font-bold">Pengaturan</h1>
<p class="mt-1 text-sm text-muted">Durasi deadline dihitung hanya pada jam kerja di bawah ini (di luar hari libur).</p>

<form method="POST" action="{{ route('pengaturan.update') }}" class="mt-6 space-y-6">
    @csrf
    <section class="card border-t-4 border-t-brand p-5 sm:p-6">
        <h2 class="font-semibold">Jam kerja dan shift</h2>
        <p class="mt-1 text-xs text-muted">Kosongkan jam untuk hari libur mingguan. Isi Shift 2 bila ada shift kedua. Bila semua kosong, waktu dihitung 24 jam.</p>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[34rem] text-sm">
                <thead><tr><th class="th-cell">Hari</th><th class="th-cell">Shift 1</th><th class="th-cell">Shift 2</th></tr></thead>
                <tbody class="divide-y divide-line">
                @foreach($hari as $h => $nama)
                    <tr>
                        <td class="td-cell font-medium">{{ $nama }}</td>
                        @foreach([1, 2] as $s)
                            <td class="td-cell"><div class="flex items-center gap-2">
                                <input type="time" name="jadwal[{{ $h }}][{{ $s }}][mulai]" value="{{ $jadwal[$h][$s]['mulai'] ?? '' }}" class="input !w-auto">
                                <span class="text-muted">s/d</span>
                                <input type="time" name="jadwal[{{ $h }}][{{ $s }}][selesai]" value="{{ $jadwal[$h][$s]['selesai'] ?? '' }}" class="input !w-auto">
                            </div></td>
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="card p-5 sm:p-6">
        <h2 class="font-semibold">Deadline, masa simpan foto, dan skor 5R</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            @foreach($fields as $k => [$label])
                <div><label class="label" for="s-{{ $k }}">{{ $label }}</label><input id="s-{{ $k }}" type="number" step="0.5" min="0" name="{{ $k }}" value="{{ old($k, $nilai[$k]) }}" class="input" required></div>
            @endforeach
        </div>
    </section>

    <button class="btn-primary">Simpan pengaturan</button>
</form>
@endsection
