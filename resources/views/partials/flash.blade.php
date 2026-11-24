@foreach(['ok' => 'border-brand/30 bg-brand-50 text-brand-dark', 'warning' => 'border-accent/50 bg-accent-50 text-accent-ink', 'error' => 'border-red-200 bg-red-50 text-red-700'] as $k => $cls)
    @if(session($k))
        <div class="mb-4 rounded-xl border px-4 py-3 text-sm font-medium {{ $cls }}" role="status">{{ session($k) }}</div>
    @endif
@endforeach
@if($errors->any())
    <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
        <div class="mb-1 font-semibold">Periksa kembali isian Anda:</div>
        <ul class="list-disc pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif
