<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\Notifier;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PengaturanController extends Controller
{
    public const FIELDS = [
        'deadline_ringan' => ['Deadline temuan Ringan (jam kalender)', 72],
        'deadline_sedang' => ['Deadline temuan Sedang (jam kalender)', 48],
        'deadline_berat' => ['Deadline temuan Berat / risiko K3 (jam kalender)', 24],
        'retensi_foto_bulan' => ['Masa simpan foto setelah Closed (bulan)', 3],
    ];

    public function edit(): View
    {
        $nilai = [];
        foreach (self::FIELDS as $k => [$label, $default]) {
            $nilai[$k] = Setting::get($k, $k === 'retensi_foto_bulan' ? config('sidak.retensi_foto_bulan') : $default);
        }

        return view('admin.pengaturan', [
            'fields' => self::FIELDS,
            'nilai' => $nilai,
            'messageTemplates' => Notifier::editableTemplates(),
        ]);
    }

    public function update(Request $r): RedirectResponse
    {
        $rules = [];
        foreach (self::FIELDS as $k => $v) {
            $rules[$k] = $k === 'retensi_foto_bulan'
                ? 'required|integer|min:1|max:36'
                : 'required|numeric|min:0|max:10000';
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

        return back()->with('ok', 'Pengaturan disimpan.');
    }
}
