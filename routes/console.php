<?php

use Illuminate\Support\Facades\Schedule;

// Periksa deadline dan pengingat setiap menit berdasarkan waktu kalender
Schedule::command('sidak:proses')->everyMinute()->withoutOverlapping();

// Hapus foto yang melewati masa simpan
Schedule::command('sidak:bersihkan-foto')->hourly();
