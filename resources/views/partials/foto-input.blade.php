@php($max = $max ?? 5)
@php($picMode = $picMode ?? false)
@php($kelasAmbilFoto = $picMode ? 'btn-outline cursor-pointer border-red-200 bg-red-50 text-red-700 hover:border-red-300 hover:bg-red-100' : 'btn-outline cursor-pointer')
@php($kelasGaleri = $picMode ? 'btn-outline cursor-pointer border-green-200 bg-green-50 text-green-700 hover:border-green-300 hover:bg-green-100' : 'btn-outline cursor-pointer')
<div data-foto-input data-max="{{ $max }}" class="space-y-3">
    <input type="file" name="fotos[]" accept="image/*" multiple required class="sr-only" data-main tabindex="-1">
    <div class="flex flex-wrap gap-2">
        <label class="{{ $kelasAmbilFoto }}"><x-icon name="camera"/> Ambil foto
            <input type="file" accept="image/*" capture="environment" class="hidden" data-source>
        </label>
        <label class="{{ $kelasGaleri }}"><x-icon name="upload"/> Pilih dari galeri
            <input type="file" accept="image/*" multiple class="hidden" data-source>
        </label>
        <button type="button" class="btn-ghost" data-clear>Hapus semua</button>
    </div>
    <div class="text-xs text-muted" data-count>Belum ada foto (maks. {{ $max }})</div>
    <p class="text-xs text-muted">Nomor pada foto menunjukkan urutan foto dipilih.</p>
    <div class="flex flex-wrap gap-2" data-preview></div>
</div>
