<?php

namespace App\Http\Controllers;

use App\Models\JadwalKerja;
use App\Models\Setting;
use App\Services\Notifier;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PengaturanController extends Controller
{
    public const HARI = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    public const FIELDS = [
        'deadline_ringan' => ['Deadline temuan Ringan (jam kalender)', 72],
        'deadline_sedang' => ['Deadline temuan Sedang (jam kalender)', 48],
        'deadline_berat' => ['Deadline temuan Berat / risiko K3 (jam kalender)', 24],
        'retensi_foto_jam' => ['Masa simpan foto setelah Closed (jam)', 72],
    ];

    public function edit(): View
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

        return view('admin.pengaturan', [
            'hari' => self::HARI,
            'fields' => self::FIELDS,
            'nilai' => $nilai,
            'jadwal' => $jadwal,
            'messageTemplates' => Notifier::editableTemplates(),
        ]);
    }

    public function update(Request $r): RedirectResponse
    {
        $rules = ['jadwal.*.*.mulai' => 'nullable|date_format:H:i', 'jadwal.*.*.selesai' => 'nullable|date_format:H:i'];
        foreach (self::FIELDS as $k => $v) {
            $rules[$k] = 'required|numeric|min:0|max:10000';
        }
        $messageTemplates = Notifier::editableTemplates();
        foreach ($messageTemplates as $key => $template) {
            $attribute = 'templates.'.$key;
            $rules[$attribute] = ['bail', 'required', 'string', 'max:5000'];
            foreach ($template['required_placeholders'] as $placeholder) {
                $rules[$attribute][] = static function (string $attribute, mixed $value, Closure $fail) use ($placeholder): void {
                    if (! is_string($value) || ! str_contains($value, '{'.$placeholder.'}')) {
                        $fail('Placeholder wajib {'.$placeholder.'} harus dipertahankan agar data dan tautan pesan berfungsi.');
                    }
                };
            }
            $placeholders = $template['placeholders'];
            $rules[$attribute][] = static function (string $attribute, mixed $value, Closure $fail) use ($placeholders): void {
                if (! is_string($value)) {
                    return;
                }

                preg_match_all('/\{[a-z_]+\}/', $value, $matches);
                $unknownPlaceholders = array_diff($matches[0], $placeholders);

                if ($unknownPlaceholders !== []) {
                    $fail('Gunakan hanya variabel yang tercantum pada petunjuk template.');
                }
            };
        }
        $data = $r->validate($rules);

        foreach (self::FIELDS as $k => $v) {
            Setting::put($k, $data[$k]);
        }
        foreach ($messageTemplates as $key => $template) {
            Setting::put('wa_template_'.$key, $data['templates'][$key]);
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

        return back()->with('ok', 'Pengaturan disimpan.');
    }
}
