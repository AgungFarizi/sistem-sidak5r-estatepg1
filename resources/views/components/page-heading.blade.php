@props(['title', 'subtitle' => null])

<header {{ $attributes->merge(['class' => 'mb-6 flex flex-wrap items-end justify-between gap-3']) }}>
    <div class="min-w-0 flex-1 border-l-4 border-brand pl-4">
        <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">{{ $title }}</h1>
        @if($subtitle)
            <p class="mt-1 max-w-4xl text-sm leading-relaxed text-muted">{{ $subtitle }}</p>
        @endif
    </div>
    <div class="flex flex-wrap items-center gap-2">{{ $slot }}</div>
</header>
