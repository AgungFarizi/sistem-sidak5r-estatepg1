@extends('layouts.app')
@section('title', $def['title'])
@section('content')
<x-page-heading :title="$def['title']" :subtitle="$def['hint']">
    <a href="{{ route('master.index', [$entity, 'create' => 1]) }}" class="btn-primary bg-blue-600 hover:bg-blue-700"><x-icon name="plus"/> Tambah data</a>
</x-page-heading>

<div class="mt-6">
    <section class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[32rem]">
                <thead class="border-b border-line bg-pill"><tr>
                    @foreach($def['cols'] as $label)<th class="th-cell">{{ $label }}</th>@endforeach
                    <th class="th-cell sticky right-0 z-20 w-28 bg-pill text-right">Aksi</th>
                </tr></thead>
                <tbody class="divide-y divide-line">
                @forelse($rows as $row)
                    <tr class="{{ $edit && $edit->id === $row->id ? 'bg-brand-50' : '' }}">
                        @foreach($def['cols'] as $key => $label)
                            @php $v = data_get($row, $key); @endphp
                            <td class="td-cell">
                                @if(is_bool($v))
                                    <span class="badge {{ $v ? 'bg-brand-50 text-brand' : 'bg-slate-100 text-slate-600' }}">{{ $v ? 'Aktif' : 'Nonaktif' }}</span>
                                @else
                                    {{ $v !== null && $v !== '' ? $v : '-' }}
                                @endif
                            </td>
                        @endforeach
                        <td class="td-cell sticky right-0 z-10 {{ $edit && $edit->id === $row->id ? 'bg-brand-50' : 'bg-white' }}">
                            <div class="flex justify-end gap-1">
                                <a href="{{ route('master.index', [$entity, 'edit' => $row->id]) }}" class="grid size-10 place-items-center rounded-lg bg-blue-50 text-blue-700 transition hover:bg-blue-100 hover:text-blue-800 sm:size-9" title="Ubah" aria-label="Ubah data"><x-icon name="pencil"/></a>
                                @if($entity !== 'users' || $row->id !== auth()->id())
                                    <a href="{{ route('master.index', [$entity, 'delete' => $row->id]) }}" class="grid size-10 place-items-center rounded-lg bg-red-50 text-red-700 transition hover:bg-red-100 hover:text-red-800 sm:size-9" title="Hapus" aria-label="Hapus data"><x-icon name="trash"/></a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ count($def['cols']) + 1 }}" class="px-3 py-10 text-center text-sm text-muted">Belum ada data.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

</div>

@if($edit || $tambah)
    <div class="fixed inset-0 z-50 grid place-items-center overflow-y-auto bg-ink/50 p-3 sm:p-6">
        <section role="dialog" aria-modal="true" aria-labelledby="judul-form-master" class="max-h-[calc(100dvh-1.5rem)] w-full max-w-2xl overflow-y-auto rounded-2xl border border-line bg-white shadow-2xl sm:max-h-[calc(100dvh-3rem)]">
            <div class="sticky top-0 z-10 flex items-center justify-between border-b border-line bg-white px-5 py-4">
                <div>
                    <h2 id="judul-form-master" class="font-semibold">{{ $edit ? 'Ubah data' : 'Tambah data' }} · {{ $def['title'] }}</h2>
                    @if($edit)<p class="mt-0.5 text-xs text-muted">{{ data_get($edit, array_key_first($def['cols'])) }}</p>@endif
                </div>
                <a href="{{ route('master.index', $entity) }}" class="grid size-10 place-items-center rounded-lg text-muted hover:bg-pill hover:text-ink" aria-label="Tutup"><x-icon name="x"/></a>
            </div>

            <form method="POST" action="{{ $edit ? route('master.update', [$entity, $edit->id]) : route('master.store', $entity) }}" class="grid gap-4 p-5 sm:grid-cols-2">
                @csrf
                @foreach($def['fields'] as $f)
                    @php
                        $n = $f['name'];
                        $nilaiEdit = $edit ? match ($n) {
                            'pic_ids' => $edit->pics->modelKeys(),
                            'area_ids' => $edit->areas->modelKeys(),
                            default => $f['type'] === 'password' ? '' : data_get($edit, $n),
                        } : ($f['default'] ?? null);
                        $val = old($n, $nilaiEdit);
                    @endphp
                    @if($f['type'] === 'check')
                        <label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" name="{{ $n }}" value="1" @checked($val) class="rounded border-line text-brand focus:ring-brand"> {{ $f['label'] }}</label>
                    @elseif($f['type'] === 'multi')
                        <div class="sm:col-span-2">
                            <label class="label">{{ $f['label'] }}</label>
                            <div class="max-h-44 space-y-1.5 overflow-y-auto rounded-lg border border-line p-3">
                                @forelse($f['options'] as $k => $o)
                                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="{{ $n }}[]" value="{{ $k }}" @checked(in_array($k, (array) $val)) class="rounded border-line text-brand focus:ring-brand"> {{ $o }}</label>
                                @empty<span class="text-sm text-muted">Belum ada pilihan.</span>@endforelse
                            </div>
                            @error($n)<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
                        </div>
                    @else
                        <div>
                            <label class="label" for="modal-f-{{ $n }}">{{ $f['label'] }}</label>
                            @if($f['type'] === 'select')
                                <select id="modal-f-{{ $n }}" name="{{ $n }}" class="input"><option value="">Pilih</option>@foreach($f['options'] as $k => $o)<option value="{{ $k }}" @selected((string) $val === (string) $k)>{{ $o }}</option>@endforeach</select>
                            @else
                                <input id="modal-f-{{ $n }}" type="{{ $f['type'] }}" name="{{ $n }}" value="{{ $f['type'] === 'password' ? '' : $val }}" class="input" @if($f['type'] === 'password') autocomplete="new-password" @endif>
                            @endif
                            @error($n)<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
                        </div>
                    @endif
                @endforeach
                <div class="flex gap-2 sm:col-span-2">
                    <button class="btn-primary flex-1">{{ $edit ? 'Simpan perubahan' : 'Tambahkan' }}</button>
                    <a href="{{ route('master.index', $entity) }}" class="btn-outline">Batal</a>
                </div>
            </form>
        </section>
    </div>
@endif

@if($hapus)
    @php
        $labelHapus = match ($entity) {
            'lokasi' => $hapus->nama.' ('.$hapus->area?->nama.')',
            'libur' => $hapus->tanggal.' - '.$hapus->keterangan,
            default => data_get($hapus, array_key_first($def['cols'])) ?? $hapus->getKey(),
        };
    @endphp
    <div class="fixed inset-0 z-50 grid place-items-center overflow-y-auto bg-ink/50 p-3 sm:p-6">
        <section role="dialog" aria-modal="true" aria-labelledby="judul-hapus-master" class="w-full max-w-md rounded-2xl border border-line bg-white p-5 shadow-2xl sm:p-6">
            <h2 id="judul-hapus-master" class="text-lg font-bold">Hapus data?</h2>
            <p class="mt-2 text-sm text-muted">Data <strong class="text-ink">{{ $labelHapus }}</strong> akan dihapus. Tindakan ini tidak dapat dibatalkan.</p>
            <form method="POST" action="{{ route('master.destroy', [$entity, $hapus->id]) }}" class="mt-5 flex gap-2">
                @csrf @method('DELETE')
                <a href="{{ route('master.index', $entity) }}" class="btn-outline flex-1">Batal</a>
                <button class="btn-danger flex-1">Ya, hapus</button>
            </form>
        </section>
    </div>
@endif
@endsection
