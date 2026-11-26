<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Kategori;
use App\Models\Lokasi;
use App\Models\NotifikasiLog;
use App\Models\Pic;
use App\Models\Temuan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Satu mandor = satu area: Gyak (Mixer), Riji (Workshop), Daffa (Dipping) */
class MandorAreaTest extends TestCase
{
    use RefreshDatabase;

    protected User $gyak, $riji, $daffa, $admin;
    protected Area $mixer, $workshop, $dipping;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        Storage::fake('public');
        config(['sidak.wa.driver' => 'log']);
        Http::fake();
        Carbon::setTestNow(Carbon::parse('2026-11-23 10:00:00', config('app.timezone')));
        $this->gyak = User::where('username', 'gyak')->first();
        $this->riji = User::where('username', 'riji')->first();
        $this->daffa = User::where('username', 'daffa')->first();
        $this->admin = User::where('username', 'admin')->first();
        [$this->mixer, $this->workshop, $this->dipping] = [Area::where('nama', 'Mixer')->first(), Area::where('nama', 'Workshop')->first(), Area::where('nama', 'Dipping')->first()];
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function payload(Area $a, array $extra = []): array
    {
        return array_merge(['area_id' => $a->id, 'lokasi_id' => Lokasi::where('area_id', $a->id)->value('id'), 'kategori_id' => Kategori::first()->id, 'severity' => 'sedang',
            'deskripsi' => 'Temuan di ' . $a->nama, 'fotos' => [UploadedFile::fake()->image('a.jpg')]], $extra);
    }

    public function test_data_awal_satu_mandor_satu_area(): void
    {
        $this->assertSame('Mixer', $this->gyak->area->nama);
        $this->assertSame('Workshop', $this->riji->area->nama);
        $this->assertSame('Dipping', $this->daffa->area->nama);
        $this->assertSame('Mandor · Workshop', $this->riji->role_label);
        $this->assertSame('Admin / K3', $this->admin->role_label);
    }

    public function test_mandor_hanya_bisa_membuat_temuan_di_areanya(): void
    {
        foreach ([[$this->gyak, $this->mixer], [$this->riji, $this->workshop], [$this->daffa, $this->dipping]] as [$m, $a]) {
            $this->actingAs($m)->post('/temuan', $this->payload($a))->assertSessionHasNoErrors()->assertRedirect();
            $t = Temuan::latest('id')->first();
            $this->assertSame($a->id, $t->area_id);
            $this->assertSame($m->id, $t->mandor_id);
        }
        // mencoba area lain (mis. lewat manipulasi form) ditolak
        $this->actingAs($this->riji)->post('/temuan', $this->payload($this->mixer))->assertForbidden();
        $this->actingAs($this->gyak)->post('/temuan', $this->payload($this->dipping))->assertForbidden();
        $this->assertSame(3, Temuan::count());
    }

    public function test_area_tetap_dipakai_walau_form_tidak_mengirim_area(): void
    {
        $data = $this->payload($this->workshop);
        unset($data['area_id']);
        $this->actingAs($this->riji)->post('/temuan', $data)->assertSessionHasNoErrors();
        $this->assertSame($this->workshop->id, Temuan::first()->area_id);
    }

    public function test_form_buat_temuan_mandor_menampilkan_area_tetap(): void
    {
        $r = $this->actingAs($this->riji)->get('/temuan/buat')->assertOk();
        $r->assertSee('Workshop')->assertSee('area Anda')->assertDontSee('<select id="area_id"', false);
        $this->actingAs($this->admin)->get('/temuan/buat')->assertForbidden();
    }

    public function test_mandor_hanya_melihat_temuan_areanya(): void
    {
        $this->actingAs($this->gyak)->post('/temuan', $this->payload($this->mixer));
        $this->actingAs($this->riji)->post('/temuan', $this->payload($this->workshop));
        $this->actingAs($this->daffa)->post('/temuan', $this->payload($this->dipping));
        $tMixer = Temuan::where('area_id', $this->mixer->id)->first();
        $tWork = Temuan::where('area_id', $this->workshop->id)->first();

        $this->actingAs($this->riji)->get('/temuan')->assertOk()->assertSee($tWork->no_tiket)->assertDontSee($tMixer->no_tiket);
        $this->actingAs($this->riji)->get("/temuan/{$tMixer->id}")->assertForbidden();
        $this->actingAs($this->riji)->get("/temuan/{$tWork->id}")->assertOk();
        $this->actingAs($this->gyak)->get("/temuan/{$tWork->id}")->assertForbidden();

        // filter area lain tidak membuka data area lain
        $this->actingAs($this->riji)->get('/temuan?area_id=' . $this->mixer->id)->assertOk()->assertDontSee($tMixer->no_tiket);
        // ekspor CSV hanya area sendiri
        $csv = $this->actingAs($this->riji)->get('/temuan/export')->assertOk()->streamedContent();
        $this->assertStringContainsString($tWork->no_tiket, $csv);
        $this->assertStringNotContainsString($tMixer->no_tiket, $csv);
        // daftar filter area hanya memuat areanya
        $this->actingAs($this->riji)->get('/temuan')->assertSee('>Workshop</option>', false)->assertDontSee('>Mixer</option>', false)->assertDontSee('>Dipping</option>', false);

        // dashboard dan skor hanya area sendiri
        $this->actingAs($this->riji)->get('/dashboard')->assertOk()->assertSee('Mandor · Workshop');
        $skor = $this->actingAs($this->riji)->get('/penilaian')->assertOk();
        $skor->assertSee('Workshop')->assertDontSee('Mixer')->assertDontSee('Dipping');
        // admin dan manajemen tetap melihat semua
        $this->actingAs($this->admin)->get('/temuan')->assertSee($tMixer->no_tiket)->assertSee($tWork->no_tiket);
        $this->actingAs($this->admin)->get('/penilaian')->assertSee('Mixer')->assertSee('Dipping');
    }

    public function test_hanya_mandor_pelapor_yang_bisa_menutup_walau_satu_area(): void
    {
        $this->actingAs($this->gyak)->post('/temuan', $this->payload($this->mixer));
        $t = Temuan::first();
        $t->update(['status' => 'menunggu_verifikasi']);
        $lain = User::create(['name' => 'Mandor Mixer 2', 'username' => 'mixer2', 'email' => 'mixer2@x.local', 'password' => 'password', 'role' => 'mandor', 'area_id' => $this->mixer->id]);
        $this->actingAs($lain)->get("/temuan/{$t->id}")->assertOk(); // satu area: boleh melihat
        $this->actingAs($lain)->post("/temuan/{$t->id}/verifikasi", ['hasil' => 'setuju'])->assertForbidden(); // tetapi bukan pelapor
        $this->actingAs($this->riji)->post("/temuan/{$t->id}/verifikasi", ['hasil' => 'setuju'])->assertForbidden();
    }

    public function test_mandor_tanpa_area_tidak_bisa_apa_apa(): void
    {
        $x = User::create(['name' => 'Tanpa Area', 'username' => 'noarea', 'email' => 'n@x.local', 'password' => 'password', 'role' => 'mandor']);
        $this->actingAs($this->gyak)->post('/temuan', $this->payload($this->mixer));
        $this->actingAs($x)->get('/temuan/buat')->assertForbidden();
        $this->actingAs($x)->post('/temuan', $this->payload($this->mixer))->assertForbidden();
        $this->actingAs($x)->get('/temuan')->assertOk()->assertDontSee(Temuan::first()->no_tiket);
        $this->actingAs($x)->get('/dashboard')->assertOk();
        $this->actingAs($x)->get('/penilaian')->assertOk()->assertDontSee('Mixer');
    }

    public function test_admin_wajib_memilih_area_saat_membuat_mandor(): void
    {
        $a = $this->actingAs($this->admin);
        $a->post('/admin/master/users', ['name' => 'Mandor Baru', 'username' => 'baru', 'role' => 'mandor', 'password' => 'rahasia1', 'is_active' => 1])
            ->assertSessionHasErrors(['area_id' => 'Area wajib dipilih untuk akun mandor.']);
        $this->assertNull(User::where('username', 'baru')->first());

        $a->post('/admin/master/users', ['name' => 'Mandor Baru', 'username' => 'baru', 'role' => 'mandor', 'area_id' => $this->dipping->id, 'password' => 'rahasia1', 'is_active' => 1])
            ->assertSessionHasNoErrors();
        $baru = User::where('username', 'baru')->first();
        $this->assertSame($this->dipping->id, $baru->area_id);

        // peran selain mandor: area dikosongkan walaupun dikirim
        $a->post('/admin/master/users', ['name' => 'Kabag Baru', 'username' => 'kabag2', 'role' => 'kabag', 'area_id' => $this->mixer->id, 'password' => 'rahasia1', 'is_active' => 1])->assertSessionHasNoErrors();
        $this->assertNull(User::where('username', 'kabag2')->value('area_id'));

        // memindahkan mandor ke area lain, dan mengubah perannya menghapus area
        $a->post("/admin/master/users/{$baru->id}", ['name' => 'Mandor Baru', 'username' => 'baru', 'role' => 'mandor', 'area_id' => $this->workshop->id, 'is_active' => 1])->assertSessionHasNoErrors();
        $this->assertSame($this->workshop->id, $baru->fresh()->area_id);
        $a->post("/admin/master/users/{$baru->id}", ['name' => 'Mandor Baru', 'username' => 'baru', 'role' => 'manajemen', 'is_active' => 1])->assertSessionHasNoErrors();
        $this->assertNull($baru->fresh()->area_id);

        // daftar pengguna menampilkan kolom area
        $this->actingAs($this->admin)->get('/admin/master/users')->assertOk()->assertSee('Mandor · Workshop')->assertSee('Dipping');
        $this->actingAs($this->admin)->get("/admin/master/users?edit={$this->riji->id}")->assertOk();
    }

    public function test_pic_dibuat_admin_per_area_dan_wa_hanya_ke_pic_area_itu(): void
    {
        $a = $this->actingAs($this->admin);
        $a->post('/admin/master/pics', ['nama' => 'PIC Workshop 2', 'no_wa' => '081299990001', 'aktif' => 1, 'area_ids' => [$this->workshop->id]])->assertSessionHasNoErrors();
        $pic = Pic::where('nama', 'PIC Workshop 2')->first();
        $this->assertSame([$this->workshop->id], $pic->areas->pluck('id')->all());

        $this->actingAs($this->riji)->post('/temuan', $this->payload($this->workshop))->assertSessionHasNoErrors();
        $t = Temuan::first();
        $this->assertEqualsCanonicalizing(['PIC Workshop', 'PIC Workshop 2'], $t->pics->pluck('nama')->all());
        $tujuan = NotifikasiLog::where('jenis', 'awal')->pluck('tujuan')->all();
        $this->assertEqualsCanonicalizing(['081200000013', '081299990001'], $tujuan);
        $this->assertNotContains('081200000011', $tujuan); // PIC Mixer tidak ikut
    }

    public function test_kabag_tetap_melihat_ketiga_area(): void
    {
        $this->actingAs($this->gyak)->post('/temuan', $this->payload($this->mixer));
        $this->actingAs($this->riji)->post('/temuan', $this->payload($this->workshop));
        $this->actingAs($this->daffa)->post('/temuan', $this->payload($this->dipping));
        $kabag = User::where('username', 'kabag')->first();
        $this->actingAs($kabag)->get('/temuan')->assertOk()->assertSee(Temuan::find(1)->no_tiket)->assertSee(Temuan::find(2)->no_tiket)->assertSee(Temuan::find(3)->no_tiket);
    }
}
