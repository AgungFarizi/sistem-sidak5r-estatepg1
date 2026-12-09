<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\AuditSidak;
use App\Models\Lokasi;
use App\Models\User;
use App\Services\ProgresAudit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProgresAuditTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $kabag;

    protected User $auditorMixer;

    protected Area $mixer;

    protected Area $dipping;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();

        $this->admin = User::where('username', 'admin')->firstOrFail();
        $this->kabag = User::where('username', 'kabag')->firstOrFail();
        $this->auditorMixer = User::where('username', 'gyak')->firstOrFail();
        $this->mixer = Area::where('nama', 'Mixer')->firstOrFail();
        $this->dipping = Area::where('nama', 'Dipping')->firstOrFail();
    }

    public function test_menu_dan_halaman_progres_tersedia_untuk_auditor_kabag_dan_admin(): void
    {
        $this->get('/progres')->assertRedirect('/masuk');

        foreach ([$this->auditorMixer, $this->kabag, $this->admin] as $user) {
            $response = $this->actingAs($user)->get('/progres');
            $response->assertOk();
            $response->assertSee('Progres Audit Sidak 5R');
            $response->assertSee('href="'.route('progres.index').'"', false);
        }
    }

    public function test_perhitungan_bagan_lilin_per_minggu_dan_keterangan_bulan(): void
    {
        $lokasiMixer = Lokasi::where('area_id', $this->mixer->id)->orderBy('id')->get();
        $kijung = $lokasiMixer[0];
        $lakop = $lokasiMixer[1];

        // November Minggu 1: rata-rata 70.00% (Kijung 65%, Lakop 75%)
        AuditSidak::create([
            'mandor_id' => $this->auditorMixer->id,
            'area_id' => $this->mixer->id,
            'lokasi_id' => $kijung->id,
            'tahun' => 2026,
            'bulan' => 11,
            'minggu' => 1,
            'nilai' => ['1.1' => 3],
            'hasil_total' => 65,
            'persentase' => 65.00,
        ]);
        AuditSidak::create([
            'mandor_id' => $this->auditorMixer->id,
            'area_id' => $this->mixer->id,
            'lokasi_id' => $lakop->id,
            'tahun' => 2026,
            'bulan' => 11,
            'minggu' => 1,
            'nilai' => ['1.1' => 4],
            'hasil_total' => 75,
            'persentase' => 75.00,
        ]);

        // November Minggu 2: naik ke rata-rata 85.00% (Kijung 80%, Lakop 90%)
        AuditSidak::create([
            'mandor_id' => $this->auditorMixer->id,
            'area_id' => $this->mixer->id,
            'lokasi_id' => $kijung->id,
            'tahun' => 2026,
            'bulan' => 11,
            'minggu' => 2,
            'nilai' => ['1.1' => 4],
            'hasil_total' => 80,
            'persentase' => 80.00,
        ]);
        AuditSidak::create([
            'mandor_id' => $this->auditorMixer->id,
            'area_id' => $this->mixer->id,
            'lokasi_id' => $lakop->id,
            'tahun' => 2026,
            'bulan' => 11,
            'minggu' => 2,
            'nilai' => ['1.1' => 5],
            'hasil_total' => 90,
            'persentase' => 90.00,
        ]);

        // Desember Minggu 1: turun ke 72.00%
        AuditSidak::create([
            'mandor_id' => $this->auditorMixer->id,
            'area_id' => $this->mixer->id,
            'lokasi_id' => $kijung->id,
            'tahun' => 2026,
            'bulan' => 12,
            'minggu' => 1,
            'nilai' => ['1.1' => 3],
            'hasil_total' => 72,
            'persentase' => 72.00,
        ]);

        $data = ProgresAudit::hitung($this->auditorMixer, ['tahun' => 2026]);
        $lilin = collect($data['lilin_utama']);

        $novM1 = $lilin->firstWhere('label_periode', 'November 2026 · Minggu 1');
        $novM2 = $lilin->firstWhere('label_periode', 'November 2026 · Minggu 2');
        $desM1 = $lilin->firstWhere('label_periode', 'Desember 2026 · Minggu 1');

        $this->assertSame('baru', $novM1['arah']);
        $this->assertSame(70.0, $novM1['close']);
        $this->assertSame(65.0, $novM1['low']);
        $this->assertSame(75.0, $novM1['high']);

        $this->assertSame('naik', $novM2['arah']);
        $this->assertSame(70.0, $novM2['open']);
        $this->assertSame(85.0, $novM2['close']);
        $this->assertSame(15.0, $novM2['selisih']);
        $this->assertSame(70.0, $novM2['low']);
        $this->assertSame(90.0, $novM2['high']);

        $this->assertSame('turun', $desM1['arah']);
        $this->assertSame(85.0, $desM1['open']);
        $this->assertSame(72.0, $desM1['close']);
        $this->assertSame(-13.0, $desM1['selisih']);

        // Filter khusus bulan Desember tetap menjaga Open dari minggu sebelumnya (November M2 = 85%)
        $desemberOnly = ProgresAudit::hitung($this->auditorMixer, ['tahun' => 2026, 'bulan' => 12]);
        $this->assertCount(2, $desemberOnly['lilin_utama']);
        $this->assertSame(85.0, $desemberOnly['lilin_utama'][0]['open']);
        $this->assertSame(72.0, $desemberOnly['lilin_utama'][0]['close']);
    }

    public function test_filter_dan_pembatasan_area_untuk_auditor_kabag_dan_admin(): void
    {
        $lokasiMixer = Lokasi::where('area_id', $this->mixer->id)->firstOrFail();
        $lokasiDipping = Lokasi::where('area_id', $this->dipping->id)->firstOrFail();

        AuditSidak::create([
            'mandor_id' => $this->auditorMixer->id,
            'area_id' => $this->mixer->id,
            'lokasi_id' => $lokasiMixer->id,
            'tahun' => 2026,
            'bulan' => 12,
            'minggu' => 1,
            'nilai' => ['1.1' => 4],
            'hasil_total' => 81.5,
            'persentase' => 81.50,
        ]);

        AuditSidak::create([
            'mandor_id' => $this->auditorMixer->id,
            'area_id' => $this->dipping->id,
            'lokasi_id' => $lokasiDipping->id,
            'tahun' => 2026,
            'bulan' => 12,
            'minggu' => 1,
            'nilai' => ['1.1' => 5],
            'hasil_total' => 92.0,
            'persentase' => 92.00,
        ]);

        // Auditor hanya melihat areanya sendiri (Mixer), walau mengirim area_id Dipping
        $resAuditor = $this->actingAs($this->auditorMixer)->get('/progres?tahun=2026&bulan=12&area_id='.$this->dipping->id);
        $resAuditor->assertOk();
        $resAuditor->assertSee('81,50%');
        $resAuditor->assertDontSee('92,00%');

        // Kabag & Admin dapat melihat semua area dan melakukan filter area/bulan/minggu
        $resKabagAll = $this->actingAs($this->kabag)->get('/progres?tahun=2026&bulan=12');
        $resKabagAll->assertOk();
        $resKabagAll->assertSee('Progres Bagan Lilin per Area');
        $resKabagAll->assertSee('81,50%');
        $resKabagAll->assertSee('92,00%');

        $resAdminFilter = $this->actingAs($this->admin)->get('/progres?tahun=2026&bulan=12&minggu=1&area_id='.$this->dipping->id);
        $resAdminFilter->assertOk();
        $resAdminFilter->assertSee('92,00%');
        $resAdminFilter->assertDontSee('81,50%');
    }
}
