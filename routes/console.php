<?php

use Illuminate\Support\Facades\Schedule;

// Reminder & eskalasi (hanya berjalan pada jam kerja, dicek di dalam command)
Schedule::command('sidak:proses')->everyFiveMinutes()->withoutOverlapping();

// Hapus foto yang melewati masa simpan
Schedule::command('sidak:bersihkan-foto')->hourly();
