@php
    $notifikasi = [
        'ok' => ['judul' => 'Berhasil', 'ikon' => 'check', 'jenis' => 'success', 'durasi' => 5500],
        'warning' => ['judul' => 'Perhatian', 'ikon' => 'clock', 'jenis' => 'warning', 'durasi' => 7000],
        'error' => ['judul' => 'Gagal', 'ikon' => 'alert', 'jenis' => 'error', 'durasi' => 0],
    ];
@endphp

<div class="flash-notifications">
    @foreach($notifikasi as $kunci => $item)
        @if(session($kunci))
            <section
                class="flash-toast flash-toast--{{ $item['jenis'] }}"
                role="{{ $kunci === 'error' ? 'alert' : 'status' }}"
                data-flash-toast
                data-duration="{{ $item['durasi'] }}"
                style="--flash-duration: {{ $item['durasi'] }}ms"
            >
                <span class="flash-toast__icon flash-toast__icon--{{ $item['jenis'] }}">
                    <x-icon :name="$item['ikon']" class="h-5 w-5"/>
                </span>
                <div class="flash-toast__body">
                    <div class="flash-toast__title">{{ $item['judul'] }}</div>
                    <p class="flash-toast__message">{{ session($kunci) }}</p>
                </div>
                <button type="button" class="flash-toast__close" data-dismiss-flash aria-label="Tutup notifikasi">
                    <x-icon name="x" class="h-4 w-4"/>
                </button>
                @if($item['durasi'] > 0)
                    <span class="flash-toast__progress" aria-hidden="true"></span>
                @endif
            </section>
        @endif
    @endforeach

    @if($errors->any())
        <section class="flash-toast flash-toast--error" role="alert" data-flash-toast data-duration="0">
            <span class="flash-toast__icon flash-toast__icon--error"><x-icon name="alert" class="h-5 w-5"/></span>
            <div class="flash-toast__body">
                <div class="flash-toast__title">Periksa kembali isian Anda</div>
                <ul class="flash-toast__errors">
                    @foreach($errors->all() as $pesan)
                        <li>{{ __($pesan) }}</li>
                    @endforeach
                </ul>
            </div>
            <button type="button" class="flash-toast__close" data-dismiss-flash aria-label="Tutup notifikasi">
                <x-icon name="x" class="h-4 w-4"/>
            </button>
        </section>
    @endif
</div>
