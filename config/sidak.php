<?php

return [
    // Tautan tombol "Portal Utama" di header
    'portal_url' => env('PORTAL_URL', '#'),

    // Tautan tombol "Portal Sistem" di header (kosong atau # = pakai halaman portal internal)
    'portal_sistem_url' => env('PORTAL_SISTEM_URL', '#'),

    'wa' => [
        'driver'         => env('WA_DRIVER', 'log'),   // log = uji coba (tidak mengirim), fonnte = gateway Fonnte
        'fonnte_url'     => env('FONNTE_URL', 'https://api.fonnte.com/send'),
        'fallback_token' => env('WA_FALLBACK_TOKEN'),  // token cadangan (untuk pesan ke mandor)
        'tombol'         => env('WA_TOMBOL', true),    // true = tautan PIC dikirim sebagai tombol "Perbaiki"; false = tautan teks biasa
    ],

    // Foto dihapus otomatis sekian jam setelah temuan Closed (3 x 24 jam)
    'retensi_foto_jam' => (int) env('RETENSI_FOTO_JAM', 72),
];
