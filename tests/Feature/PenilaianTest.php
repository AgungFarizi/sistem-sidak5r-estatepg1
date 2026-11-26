<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Kategori;
use App\Models\Lokasi;
use App\Models\NotifikasiLog;
use App\Models\Penilaian;
use App\Models\Temuan;
use App\Models\User;
use App\Services\NilaiStat;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Lokasi (Kijung, Lakop, Divisi 2) per area dan penilaian 5R manual 1-5 oleh mandor */
class PenilaianTest extends TestCase
{
    use RefreshDatabase;

    protected User $gyak, $riji, $daffa, $admin, $kabag, $manajemen;
    protected Area $mixer, $workshop, $dipping;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        Storage::fake('public');
        Http::fake();
        config(['sidak.wa.driver' => 'log']);
        Carbon::setTestNow(Carbon::parse('2026-11-23 10:00:00', 'Asia/Jakarta'));
        foreach (['gyak', 'riji', 'daffa', 'admin', 'kabag', 'manajemen'] as $n) {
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

    protected function lok(Area $a, string $nama): Lokasi { return Lokasi::where('area_id', $a->id)->where('nama', $nama)->firstOrFail(); }

    protected function nilai(User $m, array $nilaiPerLokasi, array $catatan = [])
    {
        return $this->actingAs($m)->post('/penilaian', ['nilai' => $nilaiPerLokasi, 'catatan' => $catatan]);
    }

    protected function beriNilai(User $m, Lokasi $l, int $n, string $waktu): void
    {
        Carbon::setTestNow(Carbon::parse($waktu, 'Asia/Jakarta'));
        $this->nilai($m, [$l->id => $n])->assertSessionHasNoErrors();
    }

    // ------------------------------------------------------------ LOKASI
    public function test_setiap_area_punya_tiga_lokasi_standar(): void
    {
        foreach ([$this->mixer, $this->workshop, $this->dipping] as $a) {
            $this->assertSame(['Kijung', 'Lakop', 'Divisi 2'], $a->lokasi()->pluck('nama')->all(), $a->nama);
        }
        $this->assertSame(9, Lokasi::count());
        $this->assertSame('Kijung, Lakop, Divisi 2', $this->mixer->fresh()->lokasi_list);
    }

    public function test_migrasi_mengisi_lokasi_untuk_area_yang_sudah_ada(): void
    {
        Artisan::call('migrate:rollback', ['--step' => 1, '--force' => true]);
        $baru = Area::create(['nama' => 'Packing', 'kabag_id' => $this->kabag->id]);
        Artisan::call('migrate', ['--force' => true]);
        $this->assertSame(['Kijung', 'Lakop', 'Divisi 2'], Lokasi::where('area_id', $baru->id)->orderBy('id')->pluck('nama')->all());
        $this->assertSame(12, Lokasi::count());
    }

    public function test_master_lokasi_admin(): void
    {
        $a = $this->actingAs($this->admin);
        $a->get('/admin/master/lokasi')->assertOk()->assertSee('Kijung')->assertSee('Divisi 2');
        $a->get('/admin/master/lokasi?edit=1')->assertOk();
        $this->actingAs($this->gyak)->get('/admin/master/lokasi')->assertForbidden();

        $a = $this->actingAs($this->admin); // actingAs gyak di atas mengganti pengguna
        $a->post('/admin/master/lokasi', ['area_id' => $this->mixer->id, 'nama' => 'Gudang'])->assertSessionHasNoErrors();
        $a->post('/admin/master/lokasi', ['area_id' => $this->mixer->id, 'nama' => 'Gudang'])->assertSessionHasErrors(['nama' => 'Lokasi dengan nama itu sudah ada di area ini.']);
        $a->post('/admin/master/lokasi', ['area_id' => $this->workshop->id, 'nama' => 'Gudang'])->assertSessionHasNoErrors(); // nama sama, area berbeda
        $g = $this->lok($this->mixer, 'Gudang');
        $a->post("/admin/master/lokasi/{$g->id}", ['area_id' => $this->mixer->id, 'nama' => 'Gudang Utama'])->assertSessionHasNoErrors();
        $this->assertSame('Gudang Utama', $g->fresh()->nama);
        $a->delete("/admin/master/lokasi/{$g->id}")->assertSessionHas('ok');

        // lokasi yang sudah dipakai penilaian tidak boleh dihapus
        $this->nilai($this->gyak, [$this->lok($this->mixer, 'Kijung')->id => 4]);
        $a = $this->actingAs($this->admin);
        $a->delete('/admin/master/lokasi/' . $this->lok($this->mixer, 'Kijung')->id)->assertSessionHas('error');
        $this->assertNotNull($this->lok($this->mixer, 'Kijung'));
    }

    public function test_area_baru_otomatis_mendapat_tiga_lokasi(): void
    {
        $this->actingAs($this->admin)->post('/admin/master/areas', ['nama' => 'Packing', 'kabag_id' => $this->kabag->id])->assertSessionHasNoErrors();
        $a = Area::where('nama', 'Packing')->first();
        $this->assertSame(['Kijung', 'Lakop', 'Divisi 2'], $a->lokasi()->pluck('nama')->all());
        $this->actingAs($this->admin)->get('/admin/master/areas')->assertOk()->assertSee('Kijung, Lakop, Divisi 2');
    }

    // -------------------------------------------------------- BERI NILAI
    public function test_mandor_memberi_nilai_manual_untuk_tiga_lokasi(): void
    {
        $this->actingAs($this->riji)->get('/penilaian/buat')->assertOk()->assertSee('Workshop')->assertSee('Kijung')->assertSee('Lakop')->assertSee('Divisi 2')->assertDontSee('Mixer');
        $ids = $this->workshop->lokasi()->pluck('id', 'nama');
        $r = $this->nilai($this->riji, [$ids['Kijung'] => 5, $ids['Lakop'] => '3', $ids['Divisi 2'] => 1], [$ids['Lakop'] => 'Perlu dirapikan']);
        $r->assertSessionHasNoErrors()->assertRedirect('/penilaian');

        $this->assertSame(3, Penilaian::count());
        $p = Penilaian::where('lokasi_id', $ids['Lakop'])->first();
        $this->assertSame(3, $p->nilai);
        $this->assertSame('Perlu dirapikan', $p->catatan);
        $this->assertSame($this->workshop->id, $p->area_id);
        $this->assertSame($this->riji->id, $p->mandor_id);
        $this->assertSame('2026-11-23 10:00:00', $p->getRawOriginal('dinilai_at'));
        $this->assertNull(Penilaian::where('lokasi_id', $ids['Kijung'])->value('catatan'));
    }

    public function test_boleh_menilai_sebagian_lokasi_tetapi_minimal_satu(): void
    {
        $l = $this->lok($this->dipping, 'Lakop');
        $this->nilai($this->daffa, [$l->id => 4, $this->lok($this->dipping, 'Kijung')->id => ''])->assertSessionHasNoErrors();
        $this->assertSame(1, Penilaian::count());
        $this->nilai($this->daffa, [])->assertSessionHasErrors('nilai');
        $this->nilai($this->daffa, [$l->id => ''])->assertSessionHasErrors('nilai');
        $this->assertSame(1, Penilaian::count());
    }

    public function test_nilai_harus_1_sampai_5(): void
    {
        $l = $this->lok($this->mixer, 'Kijung')->id;
        foreach ([0, 6, -1, 'abc', '4.5', 10] as $salah) {
            $this->nilai($this->gyak, [$l => $salah])->assertSessionHasErrors('nilai.' . $l);
        }
        $this->assertSame(0, Penilaian::count());
        foreach ([1, 2, 3, 4, 5] as $benar) {
            $this->nilai($this->gyak, [$l => $benar])->assertSessionHasNoErrors();
        }
        $this->assertSame(5, Penilaian::count());
        $this->nilai($this->gyak, [$l => 4], [$l => str_repeat('x', 501)])->assertSessionHasErrors('catatan.' . $l);
    }

    public function test_mandor_hanya_menilai_lokasi_areanya(): void
    {
        $lain = $this->lok($this->mixer, 'Kijung')->id;
        $sendiri = $this->lok($this->workshop, 'Kijung')->id;
        // satu permintaan berisi lokasi sendiri dan lokasi area lain: seluruhnya ditolak
        $this->nilai($this->riji, [$sendiri => 5, $lain => 5])->assertForbidden();
        $this->assertSame(0, Penilaian::count());
        $this->nilai($this->riji, [9999 => 3])->assertForbidden();
    }

    public function test_selain_mandor_tidak_boleh_menilai_atau_menambah_temuan(): void
    {
        $l = $this->lok($this->mixer, 'Kijung')->id;
        $foto = fn () => UploadedFile::fake()->image('a.jpg');
        foreach ([$this->admin, $this->kabag, $this->manajemen] as $u) {
            $this->actingAs($u)->get('/penilaian/buat')->assertForbidden();
            $this->actingAs($u)->post('/penilaian', ['nilai' => [$l => 4]])->assertForbidden();
            $this->actingAs($u)->get('/temuan/buat')->assertForbidden();
            $this->actingAs($u)->post('/temuan', ['area_id' => $this->mixer->id, 'lokasi_id' => $l, 'kategori_id' => 1, 'severity' => 'sedang', 'deskripsi' => 'x', 'fotos' => [$foto()]])->assertForbidden();
        }
        $this->assertSame(0, Penilaian::count());
        $this->assertSame(0, Temuan::count());
        // tombol/menu untuk membuat temuan dan menilai tidak muncul bagi admin
        $this->actingAs($this->admin)->get('/dashboard')->assertOk()->assertDontSee('Buat Temuan Baru')->assertDontSee('Beri Nilai 5R')->assertDontSee('Buat temuan baru');
        $this->actingAs($this->admin)->get('/temuan')->assertOk()->assertDontSee('Temuan baru');
        $this->actingAs($this->admin)->get('/penilaian')->assertOk()->assertDontSee('Beri nilai 5R');
        $this->actingAs($this->gyak)->get('/dashboard')->assertSee('Buat Temuan Baru')->assertSee('Beri Nilai 5R');
    }

    public function test_mandor_tanpa_area_tidak_bisa_menilai(): void
    {
        $x = User::create(['name' => 'Tanpa Area', 'username' => 'noarea', 'email' => 'n@x.local', 'password' => 'password', 'role' => 'mandor']);
        $this->actingAs($x)->get('/penilaian/buat')->assertForbidden();
        $this->nilai($x, [$this->lok($this->mixer, 'Kijung')->id => 4])->assertForbidden();
        $this->actingAs($x)->get('/penilaian')->assertOk()->assertDontSee('Kijung');
    }

    // ------------------------------------------------- NAIK / TURUN / PERSEN
    public function test_arah_dan_persen_perubahan_per_lokasi(): void
    {
        $l = $this->lok($this->mixer, 'Kijung');
        $this->assertSame('kosong', NilaiStat::lokasi($l)['arah']);

        $this->beriNilai($this->gyak, $l, 3, '2026-11-02 09:00');
        $s = NilaiStat::lokasi($l);
        $this->assertSame(['baru', 3, null, null], [$s['arah'], $s['nilai'], $s['sebelumnya'], $s['persen']]);
        $this->assertSame(60, $s['persen_nilai']);

        $this->beriNilai($this->gyak, $l, 4, '2026-11-09 09:00');
        $s = NilaiStat::lokasi($l);
        $this->assertSame(['naik', 1, 33], [$s['arah'], $s['selisih'], $s['persen']]);

        $this->beriNilai($this->gyak, $l, 2, '2026-11-16 09:00');
        $s = NilaiStat::lokasi($l);
        $this->assertSame(['turun', -2, -50], [$s['arah'], $s['selisih'], $s['persen']]);

        $this->beriNilai($this->gyak, $l, 2, '2026-11-23 09:00');
        $s = NilaiStat::lokasi($l);
        $this->assertSame(['tetap', 0, 0], [$s['arah'], $s['selisih'], $s['persen']]);
        // riwayat berurutan dari lama ke baru, untuk grafik
        $this->assertSame([3, 4, 2, 2], array_column($s['riwayat'], 'nilai'));
        $this->assertSame(2.8, $s['rata']);
    }

    public function test_riwayat_grafik_dibatasi_enam_penilaian_terakhir(): void
    {
        $l = $this->lok($this->mixer, 'Lakop');
        foreach ([1, 2, 3, 4, 5, 4, 3, 2] as $i => $n) {
            $this->beriNilai($this->gyak, $l, $n, '2026-11-0' . ($i + 1) . ' 08:00');
        }
        $s = NilaiStat::lokasi($l);
        $this->assertSame([3, 4, 5, 4, 3, 2], array_column($s['riwayat'], 'nilai'));
        $this->assertSame(['turun', -33], [$s['arah'], $s['persen']]); // 3 -> 2
    }

    public function test_ringkasan_area_rata_rata_dan_arah(): void
    {
        $k = $this->lok($this->mixer, 'Kijung'); $la = $this->lok($this->mixer, 'Lakop'); $d = $this->lok($this->mixer, 'Divisi 2');
        $this->beriNilai($this->gyak, $k, 2, '2026-11-02 09:00'); $this->beriNilai($this->gyak, $la, 4, '2026-11-02 09:00');
        $a = NilaiStat::area($this->mixer->fresh()->load('lokasi'));
        $this->assertSame('baru', $a['arah']);
        $this->assertSame(3.0, $a['rata']);

        $this->beriNilai($this->gyak, $k, 4, '2026-11-09 09:00'); $this->beriNilai($this->gyak, $la, 5, '2026-11-09 09:00');
        $a = NilaiStat::area($this->mixer->fresh()->load('lokasi'));
        $this->assertSame(4.5, $a['rata']);
        $this->assertSame('naik', $a['arah']);
        $this->assertSame(50, $a['persen']); // rata-rata 3 -> 4,5
        $this->assertSame([2, 0, 0, 1], [$a['naik'], $a['turun'], $a['tetap'], $a['belum']]);
    }

    public function test_dashboard_mandor_menampilkan_lokasi_naik_dan_turun(): void
    {
        $ids = $this->workshop->lokasi()->pluck('id', 'nama');
        $this->beriNilai($this->riji, $this->lok($this->workshop, 'Kijung'), 3, '2026-11-02 09:00');
        $this->beriNilai($this->riji, $this->lok($this->workshop, 'Kijung'), 4, '2026-11-09 09:00');
        $this->beriNilai($this->riji, $this->lok($this->workshop, 'Lakop'), 4, '2026-11-02 09:00');
        $this->beriNilai($this->riji, $this->lok($this->workshop, 'Lakop'), 3, '2026-11-09 09:00');
        Carbon::setTestNow(Carbon::parse('2026-11-23 10:00', 'Asia/Jakarta'));

        $r = $this->actingAs($this->riji)->get('/dashboard')->assertOk();
        $r->assertSee('Nilai 5R lokasi Anda')->assertSee('Naik +33%')->assertSee('Turun -25%')->assertSee('Belum dinilai');
        $r->assertSee('Kijung')->assertSee('Lakop')->assertSee('Divisi 2')->assertDontSee('Mixer');
        $r->assertSee('1 naik')->assertSee('1 turun');
        $r->assertSee('<svg', false); // grafik batang mini

        $p = $this->actingAs($this->riji)->get('/penilaian')->assertOk();
        $p->assertSee('Naik +33%')->assertSee('Turun -25%')->assertSee('Riwayat penilaian');
    }

    // ------------------------------------------------------------ HAK LIHAT
    public function test_hak_lihat_nilai_per_peran(): void
    {
        $this->nilai($this->gyak, [$this->lok($this->mixer, 'Kijung')->id => 5], [$this->lok($this->mixer, 'Kijung')->id => 'Catatan rahasia Mixer']);
        $this->nilai($this->riji, [$this->lok($this->workshop, 'Kijung')->id => 2], [$this->lok($this->workshop, 'Kijung')->id => 'Catatan Workshop']);

        $this->actingAs($this->riji)->get('/penilaian')->assertOk()->assertSee('Catatan Workshop')->assertDontSee('Catatan rahasia Mixer')->assertDontSee('Mixer');
        $this->actingAs($this->gyak)->get('/penilaian')->assertOk()->assertSee('Catatan rahasia Mixer')->assertDontSee('Catatan Workshop');
        // mandor tidak bisa memperluas lewat parameter
        $this->actingAs($this->riji)->get('/penilaian?area_id=' . $this->mixer->id)->assertOk()->assertDontSee('Catatan rahasia Mixer');
        foreach ([$this->admin, $this->kabag, $this->manajemen] as $u) {
            $this->actingAs($u)->get('/penilaian')->assertOk()->assertSee('Catatan rahasia Mixer')->assertSee('Catatan Workshop')->assertSee('Dipping');
            $this->actingAs($u)->get('/penilaian?area_id=' . $this->workshop->id)->assertOk()->assertSee('Catatan Workshop')->assertDontSee('Catatan rahasia Mixer');
            $this->actingAs($u)->get('/dashboard')->assertOk()->assertSee('Nilai 5R per area');
        }
        $this->actingAs($this->admin)->get('/skor-5r')->assertRedirect('/penilaian');
    }

    public function test_pengaturan_tidak_lagi_menentukan_skor(): void
    {
        $this->actingAs($this->admin)->get('/admin/pengaturan')->assertOk()->assertDontSee('Penalti skor')->assertDontSee('skor_ringan');
    }

    // ------------------------------------------------ TEMUAN PER LOKASI
    protected function buatTemuan(User $m, Area $a, ?int $lokasiId, array $extra = [])
    {
        return $this->actingAs($m)->post('/temuan', array_merge(['area_id' => $a->id, 'lokasi_id' => $lokasiId, 'kategori_id' => Kategori::where('nama', 'Resik')->value('id'),
            'severity' => 'sedang', 'deskripsi' => 'Lantai kotor', 'fotos' => [UploadedFile::fake()->image('a.jpg')]], $extra));
    }

    public function test_temuan_wajib_punya_lokasi_dari_area_yang_sama(): void
    {
        $this->buatTemuan($this->gyak, $this->mixer, null)->assertSessionHasErrors(['lokasi_id' => 'Lokasi wajib dipilih.']);
        $this->buatTemuan($this->gyak, $this->mixer, $this->lok($this->workshop, 'Kijung')->id)->assertSessionHasErrors(['lokasi_id' => 'Lokasi tidak sesuai dengan area Anda.']);
        $this->buatTemuan($this->gyak, $this->mixer, 99999)->assertSessionHasErrors('lokasi_id');
        $this->assertSame(0, Temuan::count());

        $this->buatTemuan($this->gyak, $this->mixer, $this->lok($this->mixer, 'Lakop')->id)->assertSessionHasNoErrors();
        $t = Temuan::first();
        $this->assertSame('Lakop', $t->lokasi->nama);
        $this->assertSame('Mixer - Lakop', $t->areaLabel());
    }

    public function test_lokasi_tampil_di_form_daftar_detail_csv_dan_pesan_wa(): void
    {
        $this->actingAs($this->gyak)->get('/temuan/buat')->assertOk()->assertSee('Lokasi di Mixer')->assertSee('Kijung')->assertSee('Divisi 2')->assertSee('name="lokasi_id"', false);
        $this->buatTemuan($this->gyak, $this->mixer, $this->lok($this->mixer, 'Divisi 2')->id)->assertSessionHasNoErrors();
        $t = Temuan::first();

        $this->actingAs($this->gyak)->get('/temuan')->assertOk()->assertSee('Mixer - Divisi 2');
        $this->actingAs($this->gyak)->get('/temuan?lokasi_id=' . $this->lok($this->mixer, 'Kijung')->id)->assertOk()->assertDontSee($t->no_tiket);
        $this->actingAs($this->gyak)->get('/temuan?lokasi_id=' . $t->lokasi_id)->assertOk()->assertSee($t->no_tiket);
        $this->actingAs($this->gyak)->get("/temuan/{$t->id}")->assertOk()->assertSee('Mixer / Divisi 2');
        $this->actingAs($this->gyak)->get('/dashboard')->assertOk()->assertSee('Mixer - Divisi 2');
        $csv = $this->actingAs($this->admin)->get('/temuan/export')->streamedContent();
        $this->assertStringContainsString('Lokasi', explode("\n", $csv)[0]);
        $this->assertStringContainsString('Divisi 2', $csv);

        $isi = NotifikasiLog::where('jenis', 'awal')->first()->isi;
        $this->assertStringContainsString('Lokasi: Divisi 2', $isi);
        $this->assertStringContainsString('Mixer - Divisi 2', Temuan::first() ? $this->actingAs($this->gyak)->get('/temuan')->getContent() : '');
        $this->get("/t/{$t->token}")->assertOk()->assertSee('Mixer - Divisi 2');
    }

    public function test_temuan_lama_tanpa_lokasi_tetap_tampil(): void
    {
        $this->buatTemuan($this->gyak, $this->mixer, $this->lok($this->mixer, 'Kijung')->id);
        $t = Temuan::first();
        $t->update(['lokasi_id' => null]);
        $this->actingAs($this->gyak)->get("/temuan/{$t->id}")->assertOk()->assertSee('Mixer / -');
        $this->actingAs($this->gyak)->get('/temuan')->assertOk()->assertSee($t->no_tiket);
        $this->assertSame('Mixer', $t->fresh()->areaLabel());
    }
}
