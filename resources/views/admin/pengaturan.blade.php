@extends('layouts.app')
@section('title', 'Pengaturan')
@section('content')
<x-page-heading title="Pengaturan" subtitle="Atur durasi deadline, masa simpan foto, dan template pesan WhatsApp." />

<form method="POST" action="{{ route('pengaturan.update') }}" class="mt-6 space-y-6">
    @csrf
    <section class="card p-5 sm:p-6">
        <h2 class="font-semibold">Deadline dan masa simpan foto</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            @foreach($fields as $k => [$label])
                <div><label class="label" for="s-{{ $k }}">{{ $label }}</label><input id="s-{{ $k }}" type="number" step="{{ $k === 'retensi_foto_bulan' ? 1 : 0.5 }}" min="{{ $k === 'retensi_foto_bulan' ? 1 : 0 }}" name="{{ $k }}" value="{{ old($k, $nilai[$k]) }}" class="input" required></div>
            @endforeach
        </div>
    </section>

    <section class="card p-5 sm:p-6" aria-labelledby="judul-template-pesan">
        <h2 id="judul-template-pesan" class="text-lg font-bold">Template Pesan WhatsApp</h2>
        <p class="mt-1 text-sm text-muted">Ubah narasi pesan untuk PIC dan Kabag. Pesan baru akan memakai perubahan setelah disimpan; pesan yang sudah masuk antrean tidak berubah. Untuk temuan risiko berat, salinan eskalasi Kabag juga dikirim ke Admin.</p>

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

    <button class="btn-primary bg-blue-600 hover:bg-blue-700">Simpan pengaturan</button>
</form>
@endsection
