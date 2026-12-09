<?php

namespace Database\Factories;

use App\Models\Area;
use App\Models\AuditSidak;
use App\Models\Lokasi;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditSidak>
 */
class AuditSidakFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $area = Area::firstOrCreate(['nama' => 'Mixer']);
        $lokasi = Lokasi::firstOrCreate(['area_id' => $area->id, 'nama' => Lokasi::STANDAR[0]]);
        $kelompok = config('audit.kelompok');
        $nilai = [];
        $hasilTotal = 0;

        foreach ($kelompok as $bagian) {
            $subtotal = 0;
            foreach ($bagian['poin'] as $butir) {
                $score = fake()->numberBetween(0, 5);
                $nilai[$butir['kode']] = $score;
                if ($butir['dihitung'] ?? true) {
                    $subtotal += $score;
                }
            }
            $hasilTotal += $subtotal * $bagian['bobot'];
        }

        $hasilTotal = round($hasilTotal, 2);

        return [
            'mandor_id' => User::factory()->state(['area_id' => $area->id, 'role' => 'mandor']),
            'area_id' => $area->id,
            'lokasi_id' => $lokasi->id,
            'tahun' => fake()->numberBetween(2025, 2030),
            'bulan' => fake()->numberBetween(1, 12),
            'minggu' => fake()->numberBetween(1, 2),
            'nilai' => $nilai,
            'hasil_total' => $hasilTotal,
            'persentase' => round(($hasilTotal / config('audit.parameter_maksimum')) * 100, 2),
        ];
    }
}
