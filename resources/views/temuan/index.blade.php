@extends('layouts.app')
@section('title', 'Daftar Temuan')
@section('content')
<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold">Daftar Temuan</h1>
        <p class="text-sm text-muted">{{ $items->total() }} temuan ditemukan</p>
    </div>
    <div class="flex flex-wrap gap-2">
        @if(auth()->user()->isRole('admin', 'mandor', 'kabag'))<a href="{{ route('temuan.laporan-foto') }}" class="btn-outline"><x-icon name="download"/> Laporan Foto</a>@endif
        <a href="{{ route('temuan.export', request()->query()) }}" class="btn-outline"><x-icon name="download"/> Ekspor CSV</a>
        @if(auth()->user()->isRole('mandor'))<a href="{{ route('temuan.create') }}" class="btn-primary"><x-icon name="plus"/> Temuan baru</a>@endif
    </div>
</div>

<form method="GET" class="card mt-5 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4">
    <input name="q" value="{{ request('q') }}" placeholder="Cari tiket / deskripsi" class="input sm:col-span-2 lg:col-span-4">
    <select name="status" class="input"><option value="">Semua status</option>@foreach(\App\Models\Temuan::STATUS as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select>
    <select name="area_id" class="input"><option value="">Semua area</option>@foreach($areas as $a)<option value="{{ $a->id }}" @selected(request('area_id') == $a->id)>{{ $a->nama }}</option>@endforeach</select>
    <select name="lokasi_id" class="input"><option value="">Semua lokasi</option>@foreach($lokasiList as $l)<option value="{{ $l->id }}" @selected(request('lokasi_id') == $l->id)>{{ $l->nama }}{{ auth()->user()->role === 'mandor' ? '' : ' (' . $areas->firstWhere('id', $l->area_id)?->nama . ')' }}</option>@endforeach</select>
    <select name="kategori_id" class="input"><option value="">Semua kategori 5R</option>@foreach($kategoris as $k)<option value="{{ $k->id }}" @selected(request('kategori_id') == $k->id)>{{ $k->nama }}</option>@endforeach</select>
    <select name="severity" class="input"><option value="">Semua tingkat</option>@foreach(\App\Models\Temuan::SEVERITY as $k => $v)<option value="{{ $k }}" @selected(request('severity') === $k)>{{ $v }}</option>@endforeach</select>
    <div><label class="mb-1 block text-xs text-muted">Dari tanggal</label><input type="date" name="dari" value="{{ request('dari') }}" class="input"></div>
    <div><label class="mb-1 block text-xs text-muted">Sampai tanggal</label><input type="date" name="sampai" value="{{ request('sampai') }}" class="input"></div>
    <label class="flex items-center gap-2 text-sm sm:col-span-2 lg:pt-5"><input type="checkbox" name="overdue" value="1" @checked(request('overdue')) class="rounded border-line text-brand focus:ring-brand"> Hanya yang melewati deadline</label>
    <div class="flex gap-2 sm:col-span-2 lg:col-span-4"><button class="btn-primary">Terapkan filter</button><a href="{{ route('temuan.index') }}" class="btn-outline">Atur ulang</a></div>
</form>

<div class="mt-5 space-y-3">
    @forelse($items as $t)
        @include('temuan._baris', ['t' => $t])
    @empty
        <div class="card p-10 text-center text-sm text-muted">Tidak ada temuan yang cocok dengan filter.</div>
    @endforelse
</div>
<div class="mt-6">{{ $items->links() }}</div>
@endsection
