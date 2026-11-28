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
        <h2 class="font-semibold">Deadline dan masa simpan foto</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            @foreach($fields as $k => [$label])
                <div><label class="label" for="s-{{ $k }}">{{ $label }}</label><input id="s-{{ $k }}" type="number" step="0.5" min="0" name="{{ $k }}" value="{{ old($k, $nilai[$k]) }}" class="input" required></div>
            @endforeach
        </div>
    </section>

    <section class="card p-5 sm:p-6" aria-labelledby="judul-template-pesan">
        <h2 id="judul-template-pesan" class="text-lg font-bold">Template Pesan WhatsApp</h2>
        <p class="mt-1 text-sm text-muted">Ubah narasi pesan untuk PIC dan Kabag. Pesan baru akan memakai perubahan setelah disimpan; pesan yang sudah masuk antrean tidak berubah. Untuk temuan risiko berat, salinan eskalasi Kabag juga dikirim ke Admin/K3.</p>

        <div class="mt-5 space-y-6">
            @foreach(['PIC', 'Kabag'] as $recipient)
                <div>
                    <h3 class="font-semibold">Pesan untuk {{ $recipient }}</h3>
                    <div class="mt-3 grid gap-4 lg:grid-cols-2">
                        @foreach($messageTemplates as $key => $template)
                            @if($template['recipient'] === $recipient)
                                <section class="rounded-xl border border-line p-4">
                                    <label for="template-{{ $key }}" class="label">{{ $template['label'] }}</label>
                                    <p class="mb-3 text-xs text-muted">{{ $template['trigger'] }}</p>
                                    <textarea id="template-{{ $key }}" name="templates[{{ $key }}]" rows="9" maxlength="5000" class="input font-mono text-xs leading-relaxed" required>{{ old('templates.'.$key, $template['content']) }}</textarea>
                                    @error('templates.'.$key)
                                        <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                                    @enderror
                                    <div class="mt-2 flex flex-wrap items-center gap-1.5 text-xs text-muted">
                                        <span>Variabel yang dapat digunakan:</span>
                                        @foreach($template['placeholders'] as $placeholder)
                                            <code class="rounded bg-pill px-1.5 py-0.5 text-ink">{{ $placeholder }}</code>
                                        @endforeach
                                    </div>
                                    <p class="mt-1 text-xs text-muted">Tautan pada pesan wajib dipertahankan agar penerima dapat membuka tindak lanjut.</p>
                                </section>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <button class="btn-primary">Simpan pengaturan</button>
</form>
@endsection
