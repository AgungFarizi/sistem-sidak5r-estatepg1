<?php

use Illuminate\Support\Facades\Schedule;

// Periksa deadline setiap menit; reminder tetap dibatasi jam kerja di dalam command
Schedule::command('sidak:proses')->everyMinute()->withoutOverlapping();

// Hapus foto yang melewati masa simpan
Schedule::command('sidak:bersihkan-foto')->hourly();
