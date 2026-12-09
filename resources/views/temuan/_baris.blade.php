@php($foto = $t->fotoSebelum->first())
<a href="{{ route('temuan.show', $t) }}" class="card flex gap-4 p-3 transition hover:shadow-md sm:p-4">
    <div class="h-20 w-20 shrink-0 overflow-hidden rounded-xl bg-pill sm:h-24 sm:w-24">
        @if($foto)<img src="{{ $foto->url() }}" alt="" class="h-full w-full object-cover" loading="lazy">@else<div class="grid h-full place-items-center text-muted"><x-icon name="camera" class="h-6 w-6"/></div>@endif
    </div>
    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
            <span class="text-xs font-semibold text-muted">{{ $t->no_tiket }}</span>
            <span class="badge {{ $t->statusClass() }}">{{ $t->statusLabel() }}</span>
            <span class="badge {{ $t->eksternal ? 'bg-violet-50 text-violet-700' : 'bg-slate-100 text-slate-700' }}">{{ $t->eksternal ? 'Eksternal' : 'Internal' }}</span>
            @if($t->pernah_eskalasi)<span class="badge bg-red-50 text-red-700">Terlambat / Eskalasi</span>@endif
        </div>
        <div class="mt-1 truncate font-semibold">{{ $t->areaLabel() }} · {{ $t->kategori->nama }}</div>
        <div class="line-clamp-1 text-sm text-muted">{{ $t->deskripsi }}</div>
        <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted">
            <span class="badge {{ $t->severityClass() }}">{{ $t->severityLabel() }}</span>
            <span class="{{ $t->isOverdue() ? 'font-semibold text-red-700' : '' }}">Deadline {{ $t->deadline_terbaru->format('d/m H:i') }}</span>
            <span>{{ $t->mandor->name }}</span>
        </div>
    </div>
</a>
