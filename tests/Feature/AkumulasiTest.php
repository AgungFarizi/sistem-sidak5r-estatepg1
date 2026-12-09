<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Lokasi;
use App\Models\Penilaian;
use App\Models\User;
use App\Services\NilaiAkumulasi;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Akumulasi penilaian 5R seluruh mandor: peringkat lokasi, peringkat area, dan hak akses */
class AkumulasiTest extends TestCase
{
    use RefreshDatabase;

    protected User $gyak;

    protected User $riji;

    protected User $daffa;

    protected User $admin;

    protected User $kabag;

    protected Area $mixer;

    protected Area $workshop;

    protected Area $dipping;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        Carbon::setTestNow(Carbon::parse('2026-11-23 10:00:00', 'Asia/Jakarta'));
        foreach (['gyak', 'riji', 'daffa', 'admin', 'kabag'] as $n) {
            $this->$n = User::where('username', $n)->first();
        }
        $this->mixer = Area::where('nama', 'Mixer')->first();
        $this->workshop = Area::where('nama', 'Workshop')->first();
        $this->dipping = Area::where('nama', 'Dipping')->first();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function beri(User $mandor, Area $area, string $lokasi, int $nilai, string $waktu = '2026-11-23 09:00'): void
    {
        Penilaian::create([
            'area_id' => $area->id,
            'lokasi_id' => Lokasi::where('area_id', $area->id)->where('nama', $lokasi)->value('id'),
            'mandor_id' => $mandor->id,
            'nilai' => $nilai,
            'dinilai_at' => Carbon::parse($waktu, 'Asia/Jakarta'),
        ]);
    }

    /** Kijung 5/4/3 (rata 4), Lakop 3/3/4 (rata 3,33), Divisi 2 2/2/2 (rata 2) */
    protected function isiTigaArea(): void
    {
        foreach ([[$this->gyak, $this->mixer, 5, 3, 2], [$this->riji, $this->workshop, 4, 3, 2], [$this->daffa, $this->dipping, 3, 4, 2]] as [$m, $a, $k, $l, $d]) {
            $this->beri($m, $a, 'Kijung', $k);
            $this->beri($m, $a, 'Lakop', $l);
            $this->beri($m, $a, 'Divisi 2', $d);
        }
    }

    public function test_hanya_admin_dan_kabag_dapat_membuka_halaman(): void
    {
        foreach ([$this->admin, $this->kabag] as $u) {
            $this->actingAs($u)->get('/akumulasi')->assertOk()->assertSee('Akumulasi Nilai 5R');
        }
        foreach ([$this->gyak, $this->riji, $this->daffa] as $u) {
            $this->actingAs($u)->get('/akumulasi')->assertForbidden();
        }
    }

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get('/akumulasi')->assertRedirect(route('login'));
    }

    public function test_menu_akumulasi_hanya_tampil_untuk_admin_dan_kabag(): void
    {
        $this->actingAs($this->admin)->get('/dashboard')->assertOk()->assertSee('Akumulasi Nilai');
        $this->actingAs($this->kabag)->get('/dashboard')->assertOk()->assertSee('Akumulasi Nilai');
        $this->actingAs($this->gyak)->get('/dashboard')->assertOk()->assertDontSee('Akumulasi Nilai');
    }

    public function test_lokasi_diakumulasi_dari_semua_area_dan_diberi_peringkat(): void
    {
        $this->isiTigaArea();
        $hasil = NilaiAkumulasi::hitung($this->admin);

        $this->assertSame(9, $hasil['total']);
        $this->assertSame(3, $hasil['mandor']);
        $this->assertSame(3, $hasil['area_dinilai']);
        $this->assertSame(['Kijung', 'Lakop', 'Divisi 2'], $hasil['lokasi']->pluck('nama')->all());
        $this->assertEquals([4.0, 3.33, 2.0], $hasil['lokasi']->pluck('rata')->all());
        $this->assertSame([1, 2, 3], $hasil['lokasi']->pluck('peringkat')->all());
        $this->assertSame([3, 3, 3], $hasil['lokasi']->pluck('jumlah')->all());
        $this->assertSame([3, 3, 3], $hasil['lokasi']->pluck('jml_area')->all());
        $this->assertSame('Kijung', $hasil['lokasi_tertinggi']['nama']);
        $this->assertEquals(5.0, $hasil['terbaik']['Kijung']);

        $this->actingAs($this->admin)->get('/akumulasi')->assertOk()
            ->assertSeeInOrder(['Peringkat lokasi', 'Kijung', 'Lakop', 'Divisi 2'])
            ->assertSee('4,00')->assertSee('3,33')->assertSee('2,00')->assertSee('Tertinggi');
    }

    public function test_area_diurutkan_dari_rata_rata_tertinggi(): void
    {
        $this->isiTigaArea();
        $hasil = NilaiAkumulasi::hitung($this->admin);

        // Mixer (5+3+2)/3 = 3,33; Workshop (4+3+2)/3 = 3; Dipping (3+4+2)/3 = 3
        $this->assertSame('Mixer', $hasil['area']->first()['nama']);
        $this->assertSame(1, $hasil['area']->first()['peringkat']);
        $this->assertSame('Mixer', $hasil['area_tertinggi']['nama']);
        // Workshop dan Dipping sama-sama 3: peringkat sama (2), tidak ada peringkat 3
        $this->assertSame([1, 2, 2], $hasil['area']->pluck('peringkat')->all());
    }

    public function test_rata_rata_sama_mendapat_peringkat_sama(): void
    {
        $this->beri($this->gyak, $this->mixer, 'Kijung', 4);
        $this->beri($this->gyak, $this->mixer, 'Lakop', 4);
        $this->beri($this->gyak, $this->mixer, 'Divisi 2', 3);

        $hasil = NilaiAkumulasi::hitung($this->admin);

        $this->assertSame(['Kijung', 'Lakop', 'Divisi 2'], $hasil['lokasi']->pluck('nama')->all());
        $this->assertSame([1, 1, 3], $hasil['lokasi']->pluck('peringkat')->all());
    }

    public function test_semua_penilaian_dihitung_bukan_hanya_yang_terbaru(): void
    {
        $this->beri($this->gyak, $this->mixer, 'Kijung', 5, '2026-11-20 09:00');
        $this->beri($this->gyak, $this->mixer, 'Kijung', 3, '2026-11-22 09:00');

        $kijung = NilaiAkumulasi::hitung($this->admin)['lokasi']->firstWhere('nama', 'Kijung');

        $this->assertEquals(4.0, $kijung['rata']);
        $this->assertSame(2, $kijung['jumlah']);
    }

    public function test_filter_periode_mengabaikan_penilaian_lama(): void
    {
        $this->beri($this->gyak, $this->mixer, 'Kijung', 5, '2026-10-01 09:00');
        $this->beri($this->gyak, $this->mixer, 'Kijung', 3, '2026-11-20 09:00');

        $this->assertEquals(4.0, NilaiAkumulasi::hitung($this->admin, 'semua')['lokasi']->firstWhere('nama', 'Kijung')['rata']);
        $this->assertEquals(3.0, NilaiAkumulasi::hitung($this->admin, '30_hari')['lokasi']->firstWhere('nama', 'Kijung')['rata']);
        $this->assertEquals(3.0, NilaiAkumulasi::hitung($this->admin, 'bulan_ini')['lokasi']->firstWhere('nama', 'Kijung')['rata']);
        $this->assertSame(1, NilaiAkumulasi::hitung($this->admin, 'bulan_ini')['total']);

        // Periode yang tidak dikenal dianggap "semua waktu"
        $this->assertSame('semua', NilaiAkumulasi::periodeValid('ngawur'));
        $this->assertSame('semua', NilaiAkumulasi::periodeValid(['x']));
        $this->actingAs($this->admin)->get('/akumulasi?periode=30_hari')->assertOk()->assertSee('30 hari terakhir');
        $this->actingAs($this->admin)->get('/akumulasi?periode[]=x')->assertOk();
    }

    public function test_filter_area_membatasi_perhitungan(): void
    {
        $this->isiTigaArea();

        $hasil = NilaiAkumulasi::hitung($this->admin, 'semua', $this->mixer->id);

        $this->assertSame(3, $hasil['total']);
        $this->assertSame($this->mixer->id, $hasil['area_id']);
        $this->assertSame(['Mixer'], $hasil['area']->pluck('nama')->all());
        $this->assertEquals(5.0, $hasil['lokasi']->firstWhere('nama', 'Kijung')['rata']);
        // Area yang tidak dikenal diabaikan: tampil semua area
        $this->assertSame(9, NilaiAkumulasi::hitung($this->admin, 'semua', 99999)['total']);
    }

    public function test_kabag_hanya_menghitung_area_miliknya(): void
    {
        $kabagLain = User::create([
            'name' => 'Kabag Lain', 'username' => 'kabaglain', 'email' => 'kabaglain@sidak.local',
            'password' => 'password', 'role' => 'kabag', 'is_active' => true,
        ]);
        $this->dipping->update(['kabag_id' => $kabagLain->id]);
        $this->isiTigaArea();

        $this->assertSame(6, NilaiAkumulasi::hitung($this->kabag)['total']);
        $this->assertSame(3, NilaiAkumulasi::hitung($kabagLain)['total']);

        $this->actingAs($kabagLain)->get('/akumulasi')->assertOk()->assertSee('Dipping')
            ->assertDontSee('Mixer')->assertDontSee('Workshop');
        $this->actingAs($this->kabag)->get('/akumulasi')->assertOk()->assertSee('Mixer')->assertSee('Workshop')
            ->assertDontSee('Dipping');
    }

    public function test_tanpa_penilaian_halaman_tetap_aman(): void
    {
        $hasil = NilaiAkumulasi::hitung($this->admin);

        $this->assertSame(0, $hasil['total']);
        $this->assertNull($hasil['lokasi_tertinggi']);
        $this->assertNull($hasil['area_tertinggi']);
        $this->assertSame([null, null, null], $hasil['lokasi']->pluck('peringkat')->all());

        $this->actingAs($this->admin)->get('/akumulasi')->assertOk()->assertSee('Belum ada penilaian pada periode ini');
    }
}
