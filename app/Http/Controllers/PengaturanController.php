<?php

namespace App\Http\Controllers;

use App\Models\JadwalKerja;
use App\Models\Setting;
use App\Services\WorkTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PengaturanController extends Controller
{
    public const HARI = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    public const FIELDS = [
        'deadline_ringan' => ['Deadline temuan Ringan (jam kerja)', 24],
        'deadline_sedang' => ['Deadline temuan Sedang (jam kerja)', 8],
        'deadline_berat'  => ['Deadline temuan Berat / risiko K3 (jam kerja)', 4],
        'retensi_foto_jam' => ['Masa simpan foto setelah Closed (jam)', 72],
        'skor_ringan' => ['Penalti skor: temuan Ringan', 1],
        'skor_sedang' => ['Penalti skor: temuan Sedang', 3],
        'skor_berat'  => ['Penalti skor: temuan Berat', 5],
        'skor_telat'  => ['Penalti tambahan: terlambat / dieskalasi', 2],
    ];

    public function edit()
    {
        $jadwal = [];
        foreach (JadwalKerja::orderBy('mulai')->get()->groupBy('hari') as $hari => $rows) {
            foreach ($rows->values() as $i => $r) {
                $jadwal[$hari][$i + 1] = ['mulai' => substr($r->mulai, 0, 5), 'selesai' => substr($r->selesai, 0, 5)];
            }
        }
        $nilai = [];
        foreach (self::FIELDS as $k => [$label, $default]) {
            $nilai[$k] = Setting::get($k, $k === 'retensi_foto_jam' ? config('sidak.retensi_foto_jam') : $default);
        }

        return view('admin.pengaturan', ['hari' => self::HARI, 'fields' => self::FIELDS, 'nilai' => $nilai, 'jadwal' => $jadwal]);
    }

    public function update(Request $r)
    {
        $rules = ['jadwal.*.*.mulai' => 'nullable|date_format:H:i', 'jadwal.*.*.selesai' => 'nullable|date_format:H:i'];
        foreach (self::FIELDS as $k => $v) {
            $rules[$k] = 'required|numeric|min:0|max:10000';
        }
        $r->validate($rules);

        foreach (self::FIELDS as $k => $v) {
            Setting::put($k, $r->input($k));
        }

        DB::transaction(function () use ($r) {
            JadwalKerja::query()->delete();
            foreach ((array) $r->input('jadwal', []) as $hari => $shifts) {
                foreach ($shifts as $shift => $w) {
                    if (! empty($w['mulai']) && ! empty($w['selesai']) && $w['mulai'] < $w['selesai']) {
                        JadwalKerja::create(['hari' => (int) $hari, 'shift' => (int) $shift, 'mulai' => $w['mulai'], 'selesai' => $w['selesai']]);
                    }
                }
            }
        });
        WorkTime::flush();

        return back()->with('ok', 'Pengaturan disimpan.');
    }
}
