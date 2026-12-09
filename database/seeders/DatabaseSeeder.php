<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\Kategori;
use App\Models\Lokasi;
use App\Models\Pic;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun awal (password: "password") -- WAJIB diganti setelah login pertama
        $mk = fn ($name, $username, $role, $wa = null, $areaId = null) => User::updateOrCreate(
            ['username' => $username],
            ['name' => $name, 'email' => "{$username}@sidak.local", 'password' => 'password', 'role' => $role, 'no_wa' => $wa, 'area_id' => $areaId, 'is_active' => true]
        );
        $mk('Admin K3', 'admin', 'admin', '081200000001');
        $kabag = $mk('Kabag Produksi', 'kabag', 'kabag', '081200000002');

        foreach (['Ringkas', 'Rapi', 'Resik', 'Rawat', 'Rajin'] as $k) {
            Kategori::firstOrCreate(['nama' => $k]);
        }

        // Satu Kabag membawahi seluruh area audit
        $areas = [];
        foreach (['Mixer', 'Workshop', 'Dipping', 'Office', 'Field Support'] as $nama) {
            $areas[$nama] = Area::firstOrCreate(['nama' => $nama], ['kabag_id' => $kabag->id]);
        }

        // Setiap area (bagian) memiliki tiga lokasi: Kijung, Lakop, Divisi 2
        foreach ($areas as $a) {
            foreach (Lokasi::STANDAR as $nama) {
                Lokasi::firstOrCreate(['area_id' => $a->id, 'nama' => $nama]);
            }
        }

        // Satu mandor per area: hanya dapat membuat dan melihat temuan di areanya sendiri
        $mk('Gyak', 'gyak', 'mandor', '081200000003', $areas['Mixer']->id);
        $mk('Riji', 'riji', 'mandor', '081200000004', $areas['Workshop']->id);
        $mk('Daffa', 'daffa', 'mandor', '081200000005', $areas['Dipping']->id);

        // Contoh PIC (ganti nomor dengan nomor sebenarnya)
        $pic1 = Pic::firstOrCreate(['nama' => 'PIC Mixer 1'], ['no_wa' => '081200000011', 'aktif' => true]);
        $pic2 = Pic::firstOrCreate(['nama' => 'PIC Mixer 2'], ['no_wa' => '081200000012', 'aktif' => true]);
        $pic3 = Pic::firstOrCreate(['nama' => 'PIC Workshop'], ['no_wa' => '081200000013', 'aktif' => true]);
        $pic4 = Pic::firstOrCreate(['nama' => 'PIC Dipping'], ['no_wa' => '081200000014', 'aktif' => true]);
        $areas['Mixer']->pics()->syncWithoutDetaching([$pic1->id, $pic2->id]);
        $areas['Workshop']->pics()->syncWithoutDetaching([$pic3->id]);
        $areas['Dipping']->pics()->syncWithoutDetaching([$pic4->id]);

        // Pengaturan awal (deadline memakai jam kalender / 24 jam per hari)
        foreach (['deadline_ringan' => 72, 'deadline_sedang' => 48, 'deadline_berat' => 24, 'retensi_foto_bulan' => 3,
            'skor_ringan' => 1, 'skor_sedang' => 3, 'skor_berat' => 5, 'skor_telat' => 2] as $k => $v) {
            if (Setting::find($k) === null) {
                Setting::put($k, $v);
            }
        }
    }
}
