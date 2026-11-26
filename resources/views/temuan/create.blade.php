@extends('layouts.app')
@section('title', 'Buat Temuan Baru')
@section('content')
<a href="{{ route('temuan.index') }}" class="mb-4 inline-flex items-center gap-1 text-sm text-muted hover:text-ink"><x-icon name="arrow-left"/> Kembali</a>
<h1 class="text-2xl font-bold">Buat Temuan Baru</h1>
<p class="mt-1 text-sm text-muted">Isi temuan sidak. Setelah disimpan, WhatsApp otomatis dikirim ke PIC area.</p>

<form method="POST" action="{{ route('temuan.store') }}" enctype="multipart/form-data" class="card mt-6 space-y-5 border-t-4 border-t-brand p-5 sm:p-6">
    @csrf
    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label class="label" for="area_id">Area sidak</label>
            @if(auth()->user()->role === 'mandor')
                {{-- Mandor hanya dapat membuat temuan di areanya sendiri --}}
                <input type="hidden" id="area_id" name="area_id" value="{{ $areas->first()->id }}">
                <div class="input flex items-center justify-between bg-pill font-medium">{{ $areas->first()->nama }} <span class="text-xs font-normal text-muted">area Anda</span></div>
            @else
            <select id="area_id" name="area_id" class="input" required>
                <option value="">Pilih area</option>
                @foreach($areas as $a)<option value="{{ $a->id }}" @selected(old('area_id') == $a->id)>{{ $a->nama }}</option>@endforeach
            </select>
            @endif
            <p class="mt-1 text-xs text-muted" id="info-pic"></p>
        </div>
        <div>
            <label class="label" for="kategori_id">Kategori 5R</label>
            <select id="kategori_id" name="kategori_id" class="input" required>
                <option value="">Pilih kategori</option>
                @foreach($kategoris as $k)<option value="{{ $k->id }}" @selected(old('kategori_id') == $k->id)>{{ $k->nama }}</option>@endforeach
            </select>
        </div>
    </div>

    <div>
        <span class="label">Lokasi di {{ $areas->first()->nama }}</span>
        <div class="grid gap-2 sm:grid-cols-3">
            @foreach($areas->first()->lokasi as $l)
                <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-line p-3 has-[:checked]:border-brand has-[:checked]:bg-brand-50">
                    <input type="radio" name="lokasi_id" value="{{ $l->id }}" class="text-brand focus:ring-brand" @checked(old('lokasi_id') == $l->id) required>
                    <span class="flex items-center gap-1.5 text-sm font-semibold"><x-icon name="pin" class="h-4 w-4 text-muted"/> {{ $l->nama }}</span>
                </label>
            @endforeach
        </div>
    </div>

    <div>
        <span class="label">Tingkat keparahan</span>
        <div class="grid gap-2 sm:grid-cols-3">
            @foreach(['ringan' => ['Ringan', 'Perbaikan tidak mendesak'], 'sedang' => ['Sedang', 'Perlu segera dibereskan'], 'berat' => ['Berat', 'Berisiko keselamatan (K3)']] as $k => [$t, $d])
                <label class="flex cursor-pointer gap-3 rounded-xl border border-line p-3 has-[:checked]:border-brand has-[:checked]:bg-brand-50">
                    <input type="radio" name="severity" value="{{ $k }}" class="mt-1 text-brand focus:ring-brand" @checked(old('severity', 'sedang') === $k) required>
                    <span><span class="block text-sm font-semibold">{{ $t }}</span><span class="text-xs text-muted">{{ $d }}</span></span>
                </label>
            @endforeach
        </div>
    </div>

    <div>
        <label class="label" for="deskripsi">Deskripsi penyimpangan</label>
        <textarea id="deskripsi" name="deskripsi" rows="3" maxlength="2000" class="input" placeholder="Contoh: lantai di sekitar mixer berceceran material" required>{{ old('deskripsi') }}</textarea>
    </div>

    <div>
        <span class="label">Foto temuan</span>
        @include('partials.foto-input', ['max' => 5])
    </div>

    <button class="btn-primary w-full sm:w-auto"><x-icon name="send"/> Simpan &amp; kirim ke PIC</button>
</form>

@push('scripts')
<script>
    const pics = @json($areas->mapWithKeys(fn ($a) => [$a->id => $a->pics->where('aktif', true)->pluck('nama')->join(', ')]));
    const sel = document.getElementById('area_id'), info = document.getElementById('info-pic');
    const tampil = () => info.textContent = sel.value ? (pics[sel.value] ? 'PIC penerima WhatsApp: ' + pics[sel.value] : 'Area ini belum punya PIC aktif.') : '';
    sel.addEventListener('change', tampil); tampil();
</script>
@endpush
@endsection
