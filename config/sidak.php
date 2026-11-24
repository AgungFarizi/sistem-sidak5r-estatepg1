<?php

return [
    // Tautan tombol "Portal Utama" di header
    'portal_url' => env('PORTAL_URL', '#'),

    'wa' => [
        'driver'         => env('WA_DRIVER', 'log'),   // log = uji coba (tidak mengirim), fonnte = gateway Fonnte
        'fonnte_url'     => env('FONNTE_URL', 'https://api.fonnte.com/send'),
        'fallback_token' => env('WA_FALLBACK_TOKEN'),  // token cadangan (untuk pesan ke mandor)
    ],

    // Foto dihapus otomatis sekian jam setelah temuan Closed (3 x 24 jam)
    'retensi_foto_jam' => (int) env('RETENSI_FOTO_JAM', 72),
];
