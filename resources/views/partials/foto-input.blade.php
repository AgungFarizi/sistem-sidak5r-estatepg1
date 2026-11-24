@php($max = $max ?? 5)
<div data-foto-input data-max="{{ $max }}" class="space-y-3">
    <input type="file" name="fotos[]" accept="image/*" multiple required class="sr-only" data-main tabindex="-1">
    <div class="flex flex-wrap gap-2">
        <label class="btn-outline cursor-pointer"><x-icon name="camera"/> Ambil foto
            <input type="file" accept="image/*" capture="environment" class="hidden" data-source>
        </label>
        <label class="btn-outline cursor-pointer"><x-icon name="upload"/> Pilih dari galeri
            <input type="file" accept="image/*" multiple class="hidden" data-source>
        </label>
        <button type="button" class="btn-ghost" data-clear>Hapus semua</button>
    </div>
    <div class="text-xs text-muted" data-count>Belum ada foto (maks. {{ $max }})</div>
    <div class="flex flex-wrap gap-2" data-preview></div>
</div>
