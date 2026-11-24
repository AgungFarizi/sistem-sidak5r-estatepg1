@extends('layouts.app')
@section('title', $def['title'])
@section('content')
<h1 class="text-2xl font-bold">{{ $def['title'] }}</h1>
<p class="mt-1 text-sm text-muted">{{ $def['hint'] }}</p>

<div class="mt-6 grid gap-6 lg:grid-cols-3">
    <section class="card overflow-hidden lg:col-span-2">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[32rem]">
                <thead class="border-b border-line bg-pill"><tr>
                    @foreach($def['cols'] as $label)<th class="th-cell">{{ $label }}</th>@endforeach
                    <th class="th-cell w-24 text-right">Aksi</th>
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
                        <td class="td-cell">
                            <div class="flex justify-end gap-1">
                                <a href="{{ route('master.index', [$entity, 'edit' => $row->id]) }}" class="rounded-lg p-2 text-muted hover:bg-pill hover:text-ink" title="Ubah"><x-icon name="pencil"/></a>
                                <form method="POST" action="{{ route('master.destroy', [$entity, $row->id]) }}" onsubmit="return confirm('Hapus data ini?')">
                                    @csrf @method('DELETE')
                                    <button class="rounded-lg p-2 text-muted hover:bg-red-50 hover:text-red-700" title="Hapus"><x-icon name="trash"/></button>
                                </form>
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

    <section class="card h-fit border-t-4 border-t-brand p-5">
        <h2 class="font-semibold">{{ $edit ? 'Ubah data' : 'Tambah data' }}</h2>
        <form method="POST" action="{{ $edit ? route('master.update', [$entity, $edit->id]) : route('master.store', $entity) }}" class="mt-4 space-y-4">
            @csrf
            @foreach($def['fields'] as $f)
                @php
                    $n = $f['name'];
                    $val = old($n, $edit ? ($f['type'] === 'password' ? '' : data_get($edit, $n)) : ($f['default'] ?? null));
                @endphp
                @if($f['type'] === 'check')
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="{{ $n }}" value="1" @checked($val) class="rounded border-line text-brand focus:ring-brand"> {{ $f['label'] }}</label>
                @else
                    <div>
                        <label class="label" for="f-{{ $n }}">{{ $f['label'] }}</label>
                        @if($f['type'] === 'select')
                            <select id="f-{{ $n }}" name="{{ $n }}" class="input"><option value="">Pilih</option>@foreach($f['options'] as $k => $o)<option value="{{ $k }}" @selected((string) $val === (string) $k)>{{ $o }}</option>@endforeach</select>
                        @elseif($f['type'] === 'multi')
                            <div class="max-h-44 space-y-1.5 overflow-y-auto rounded-lg border border-line p-3">
                                @forelse($f['options'] as $k => $o)
                                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="{{ $n }}[]" value="{{ $k }}" @checked(in_array($k, (array) $val)) class="rounded border-line text-brand focus:ring-brand"> {{ $o }}</label>
                                @empty<span class="text-sm text-muted">Belum ada pilihan.</span>@endforelse
                            </div>
                        @else
                            <input id="f-{{ $n }}" type="{{ $f['type'] }}" name="{{ $n }}" value="{{ $f['type'] === 'password' ? '' : $val }}" class="input" @if($f['type'] === 'password') autocomplete="new-password" @endif>
                        @endif
                    </div>
                @endif
            @endforeach
            <div class="flex gap-2">
                <button class="btn-primary flex-1">{{ $edit ? 'Simpan perubahan' : 'Tambahkan' }}</button>
                @if($edit)<a href="{{ route('master.index', $entity) }}" class="btn-outline">Batal</a>@endif
            </div>
        </form>
    </section>
</div>
@endsection