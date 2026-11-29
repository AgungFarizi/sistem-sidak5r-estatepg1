<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Foto;
use App\Models\HariLibur;
use App\Models\JadwalKerja;
use App\Models\Kategori;
use App\Models\Lokasi;
use App\Models\NotifikasiLog;
use App\Models\Perpanjangan;
use App\Models\Pic;
use App\Models\Temuan;
use App\Models\User;
use App\Services\WorkTime;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SidakFlowTest extends TestCase
{
    use RefreshDatabase;

    protected User $gyak, $kabag, $admin, $manajemen;
    protected Area $mixer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        Storage::fake('public');
        config(['sidak.wa.driver' => 'fonnte']);
        Http::fake(['api.fonnte.com/*' => Http::response(['status' => true, 'detail' => 'success'], 200)]);
        Carbon::setTestNow(Carbon::parse('2026-11-23 10:00:00', config('app.timezone'))); // Senin 10:00

        $this->gyak = User::where('username', 'gyak')->first();
        $this->gyak->update(['wa_token' => 'TOKEN-GYAK']);
        $this->kabag = User::where('username', 'kabag')->first();
        $this->admin = User::where('username', 'admin')->first();
        $this->manajemen = User::where('username', 'manajemen')->first();
        $this->mixer = Area::where('nama', 'Mixer')->first();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function foto(string $n = 'a.jpg'): UploadedFile { return UploadedFile::fake()->image($n, 800, 600); }

    protected function buat(string $sev = 'sedang', ?User $oleh = null): Temuan
    {
        $r = $this->actingAs($oleh ?? $this->gyak)->post('/temuan', [
            'area_id' => $this->mixer->id, 'lokasi_id' => Lokasi::where('area_id', $this->mixer->id)->value('id'), 'kategori_id' => Kategori::where('nama', 'Resik')->value('id'),
            'severity' => $sev, 'deskripsi' => 'Lantai sekitar mixer kotor', 'fotos' => [$this->foto()],
        ]);
        $r->assertSessionHasNoErrors();
        return Temuan::latest('id')->firstOrFail();
    }

    protected function kirimanKe(string $nomor62): int
    {
        return Http::recorded(fn (Request $r) => $r['target'] === $nomor62)->count();
    }

    // ---------------------------------------------------------------- AKSES
    public function test_login_dan_halaman_dasar_untuk_semua_peran(): void
    {
        $this->get('/')->assertRedirect('/masuk');
        $this->get('/dashboard')->assertRedirect('/masuk');
        $this->post('/masuk', ['username' => 'gyak', 'password' => 'salah'])->assertSessionHasErrors('username');
        $this->post('/masuk', ['username' => 'gyak', 'password' => 'password'])->assertRedirect('/dashboard');
        auth()->logout();
        $this->get('/masuk')->assertOk()->assertSee('Sidak Internal 5R');

        foreach (['admin', 'kabag', 'gyak', 'manajemen'] as $u) {
            $user = User::where('username', $u)->first();
            foreach (['/dashboard', '/temuan', '/penilaian', '/profil'] as $url) {
                $this->actingAs($user)->get($url)->assertOk();
            }
        }
    }

    public function test_pembatasan_peran(): void
    {
        $this->actingAs($this->gyak)->get('/admin/pengaturan')->assertForbidden();
        $this->actingAs($this->gyak)->get('/admin/master/users')->assertForbidden();
        $this->actingAs($this->kabag)->get('/admin/perpanjangan')->assertForbidden();
        $this->actingAs($this->manajemen)->get('/temuan/buat')->assertForbidden();
        $this->actingAs($this->admin)->get('/temuan/buat')->assertForbidden(); // admin tidak boleh sidak/menambah temuan
        $this->actingAs($this->manajemen)->post('/temuan', [])->assertForbidden();
        $this->actingAs($this->admin)->get('/admin/pengaturan')->assertOk();
    }

    public function test_halaman_admin_tampil(): void
    {
        foreach (['areas', 'pics', 'users', 'libur'] as $e) {
            $this->actingAs($this->admin)->get("/admin/master/$e")->assertOk();
            $this->actingAs($this->admin)->get("/admin/master/$e?edit=1")->assertOk();
        }
        $this->actingAs($this->admin)->get('/admin/perpanjangan')->assertOk();
        $this->actingAs($this->gyak)->get('/temuan/buat')->assertOk();
    }

    // ------------------------------------------------------- BUAT TEMUAN + WA
    public function test_buat_temuan_mengirim_wa_fonnte_ke_semua_pic(): void
    {
        $t = $this->buat();
        $this->assertSame('dikirim_ke_pic', $t->status);
        $this->assertMatchesRegularExpression('/^5R-2026-0001$/', $t->no_tiket);
        $this->assertCount(2, $t->pics);
        $this->assertSame('2026-11-24 09:00', $t->deadline_terbaru->format('Y-m-d H:i')); // 8 jam kerja dari Senin 10:00

        // Satu pesan per PIC: foto + teks + tombol "Perbaiki" dalam request yang sama
        Http::assertSentCount(2);
        Http::assertSent(function (Request $r) use ($t) {
            if ($r->url() !== 'https://api.fonnte.com/send' || ! isset($r['templateJSON'])) {
                return false;
            }
            $tpl = json_decode($r['templateJSON'], true);

            return $r->hasHeader('Authorization', 'TOKEN-GYAK')
                && str_contains($r['message'], $t->no_tiket)
                && ! str_contains($r['message'], '/t/' . $t->token) // tautan tidak lagi tampil sebagai teks
                && $tpl['buttons'][0]['message'] === 'Perbaiki'
                && $tpl['buttons'][0]['url'] === route('pic.show', $t->token)
                && in_array($r['target'], ['6281200000011', '6281200000012'], true);
        });
        $this->assertSame(2, NotifikasiLog::where('status', 'terkirim')->count());

        $this->actingAs($this->gyak)->get("/temuan/{$t->id}")->assertOk()->assertSee('Log WhatsApp');
    }

    public function test_reminder_pic_dikirim_sebagai_satu_pesan_tombol_perbaiki(): void
    {
        $t = $this->buat();
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake(['api.fonnte.com/*' => Http::response(['status' => true], 200)]);

        Carbon::setTestNow(Carbon::parse('2026-11-23 14:00', config('app.timezone')));
        $this->artisan('sidak:proses')->assertSuccessful();

        Http::assertSent(function (Request $r) use ($t) {
            if (! isset($r['templateJSON'])) {
                return false;
            }
            $tpl = json_decode($r['templateJSON'], true);

            return str_contains($r['message'], $t->no_tiket)
                && ! str_contains($r['message'], '/t/' . $t->token)
                && $tpl['buttons'][0]['message'] === 'Perbaiki'
                && str_contains($tpl['buttons'][0]['url'], '/t/' . $t->token);
        });
    }

    public function test_tombol_ditolak_gateway_kirim_tautan_teks_sebagai_cadangan(): void
    {
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake(function (Request $r) {
            return isset($r['templateJSON'])
                ? Http::response(['status' => false, 'reason' => 'button not supported'], 200)
                : Http::response(['status' => true], 200);
        });
        $t = $this->buat();

        // 2 PIC x (1 percobaan tombol ditolak + 1 cadangan teks) = 4 request, tetap 1 pesan sampai per PIC
        $this->assertSame(2, NotifikasiLog::where('status', 'terkirim')->count());
        Http::assertSentCount(4);
        Http::assertSent(fn (Request $r) => ! isset($r['templateJSON'])
            && str_contains($r['message'], '/t/' . $t->token));
    }

    public function test_tombol_bisa_dimatikan_lewat_config_dan_tautan_kembali_teks(): void
    {
        config(['sidak.wa.tombol' => false]);
        $t = $this->buat();

        Http::assertSentCount(2);
        Http::assertNotSent(fn (Request $r) => isset($r['templateJSON']));
        Http::assertSent(fn (Request $r) => str_contains($r['message'], '/t/' . $t->token));
    }

    public function test_nomor_awal_pic_wa_error_tidak_membuat_500(): void
    {
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake(['api.fonnte.com/*' => Http::response(['status' => false, 'reason' => 'device disconnected'], 200)]);
        $r = $this->actingAs($this->gyak)->post('/temuan', [
            'area_id' => $this->mixer->id, 'lokasi_id' => Lokasi::where('area_id', $this->mixer->id)->value('id'), 'kategori_id' => 1, 'severity' => 'sedang',
            'deskripsi' => 'Tes gagal kirim', 'fotos' => [$this->foto()],
        ]);
        $r->assertStatus(302);
        $t = Temuan::latest('id')->first();
        $this->assertNotNull($t, 'temuan harus tetap tersimpan');
        $this->assertSame('dikirim_ke_pic', $t->status);
        $this->assertSame(2, NotifikasiLog::where('status', 'gagal')->count());
    }

    public function test_tanpa_token_mandor_log_gagal_dengan_pesan_jelas(): void
    {
        $this->gyak->update(['wa_token' => null]);
        $this->buat();
        $log = NotifikasiLog::first();
        $this->assertSame('gagal', $log->status);
        $this->assertStringContainsString('Token', $log->error);
        Http::assertNothingSent();
    }

    public function test_validasi_form_temuan(): void
    {
        $this->actingAs($this->gyak)->post('/temuan', ['area_id' => $this->mixer->id])
            ->assertSessionHasErrors(['lokasi_id', 'kategori_id', 'severity', 'deskripsi', 'fotos']);
    }

    // ------------------------------------------------------------- HALAMAN PIC
    public function test_pic_unggah_foto_lewat_link(): void
    {
        $t = $this->buat();
        $this->get("/t/{$t->token}")->assertOk()->assertSee($t->no_tiket);
        $this->get('/t/tokensalah')->assertNotFound();

        $this->post("/t/{$t->token}", ['pic_id' => 999, 'fotos' => [$this->foto()]])->assertSessionHasErrors('pic_id');
        $this->post("/t/{$t->token}", ['pic_id' => $t->pics->first()->id])->assertSessionHasErrors('fotos');

        $this->post("/t/{$t->token}", ['pic_id' => $t->pics->first()->id, 'fotos' => [$this->foto('b.jpg')], 'catatan' => 'sudah bersih'])
            ->assertSessionHasNoErrors();
        $t->refresh();
        $this->assertSame('menunggu_verifikasi', $t->status);
        $this->assertSame(1, $t->fotoSesudah()->count());
        $this->get("/t/{$t->token}")->assertSee('Menunggu verifikasi');
    }

    // ------------------------------------------------------------ VERIFIKASI
    public function test_verifikasi_setuju_tutup_dan_retensi_foto(): void
    {
        $t = $this->buat();
        $this->post("/t/{$t->token}", ['pic_id' => $t->pics->first()->id, 'fotos' => [$this->foto()]]);
        $mandor2 = User::create(['name' => 'M2', 'username' => 'm2', 'email' => 'm2@x.local', 'password' => 'password', 'role' => 'mandor']);

        $this->actingAs($mandor2)->post("/temuan/{$t->id}/verifikasi", ['hasil' => 'setuju'])->assertForbidden();
        $this->actingAs($this->admin)->post("/temuan/{$t->id}/verifikasi", ['hasil' => 'setuju'])->assertForbidden();
        $this->actingAs($this->gyak)->get("/temuan/{$t->id}")->assertOk()->assertSee('Verifikasi perbaikan');

        $this->actingAs($this->gyak)->post("/temuan/{$t->id}/verifikasi", ['hasil' => 'setuju'])->assertSessionHasNoErrors();
        $t->refresh();
        $this->assertSame('closed', $t->status);
        $this->assertSame($this->gyak->id, $t->ditutup_oleh);
        $this->assertTrue($t->foto->every(fn ($f) => $f->hapus_pada && $f->hapus_pada->equalTo(now()->addHours(72))));
        $this->get("/t/{$t->token}")->assertSee('sudah selesai');
        $this->post("/t/{$t->token}", ['pic_id' => $t->pics->first()->id, 'fotos' => [$this->foto()]])->assertStatus(422);

        $this->artisan('sidak:bersihkan-foto')->assertSuccessful();
        $this->assertSame($t->foto()->count(), 2, 'belum waktunya dihapus');
        Carbon::setTestNow(now()->addHours(73));
        $this->artisan('sidak:bersihkan-foto')->assertSuccessful();
        $this->assertSame(0, Foto::count());
    }

    public function test_verifikasi_tolak_wajib_catatan_dan_kirim_revisi(): void
    {
        $t = $this->buat();
        $this->post("/t/{$t->token}", ['pic_id' => $t->pics->first()->id, 'fotos' => [$this->foto()]]);
        $this->actingAs($this->gyak)->post("/temuan/{$t->id}/verifikasi", ['hasil' => 'tolak'])->assertSessionHasErrors('catatan');

        Carbon::setTestNow(now()->addHour());
        $this->actingAs($this->gyak)->post("/temuan/{$t->id}/verifikasi", ['hasil' => 'tolak', 'catatan' => 'Masih ada sisa material']);
        $t->refresh();
        $this->assertSame('revisi', $t->status);
        $this->assertTrue($t->deadline_terbaru->gt(now()));
        Http::assertSent(fn (Request $r) => str_contains($r['message'] ?? '', 'Masih ada sisa material'));
        $this->post("/t/{$t->token}", ['pic_id' => $t->pics->first()->id, 'fotos' => [$this->foto()]])->assertSessionHasNoErrors();
        $this->assertSame('menunggu_verifikasi', $t->fresh()->status);
    }

    // ------------------------------------------------- REMINDER & ESKALASI
    public function test_reminder_lalu_eskalasi_ke_kabag(): void
    {
        $t = $this->buat();
        Http::fake(['api.fonnte.com/*' => Http::response(['status' => true], 200)]); // reset hitungan

        // Senin 14:00 -> 50% waktu kerja (4 dari 8 jam) -> reminder 1
        Carbon::setTestNow(Carbon::parse('2026-11-23 14:00', config('app.timezone')));
        $this->artisan('sidak:proses')->assertSuccessful();
        $t->refresh();
        $this->assertNotNull($t->reminder1_at);
        $this->assertNull($t->reminder2_at);
        $this->assertSame(2, $this->kirimanKe('6281200000011') + $this->kirimanKe('6281200000012'));
        $this->artisan('sidak:proses'); // jangan kirim dua kali
        $this->assertSame(2, $this->kirimanKe('6281200000011') + $this->kirimanKe('6281200000012'));

        // Senin 20:00 (di luar jam kerja) -> tidak ada proses
        Carbon::setTestNow(Carbon::parse('2026-11-23 20:00', config('app.timezone')));
        $this->artisan('sidak:proses')->expectsOutputToContain('Di luar jam kerja');

        // Selasa 07:30 -> sisa 90 menit kerja -> reminder 2
        Carbon::setTestNow(Carbon::parse('2026-11-24 07:30', config('app.timezone')));
        $this->artisan('sidak:proses');
        $this->assertNotNull($t->fresh()->reminder2_at);
        $this->assertSame('dikirim_ke_pic', $t->fresh()->status);

        // Selasa 09:05 -> lewat deadline 09:00 -> eskalasi
        Carbon::setTestNow(Carbon::parse('2026-11-24 09:05', config('app.timezone')));
        $this->artisan('sidak:proses')->assertSuccessful();
        $t->refresh();
        $this->assertSame('eskalasi_kabag', $t->status);
        $this->assertTrue($t->pernah_eskalasi);
        $this->assertSame(1, $this->kirimanKe('6281200000002'), 'Kabag menerima 1 pesan eskalasi');
        $this->assertSame(0, $this->kirimanKe('6281200000001'), 'K3 tidak ditembuskan untuk temuan sedang');

        $this->artisan('sidak:proses');
        $this->assertSame(1, $this->kirimanKe('6281200000002'), 'eskalasi tidak berulang');
        $this->assertDatabaseHas('temuan_log', ['temuan_id' => $t->id, 'aksi' => 'eskalasi']);
    }

    public function test_temuan_berat_menembuskan_ke_k3(): void
    {
        $t = $this->buat('berat');
        $this->assertSame('2026-11-23 14:00', $t->deadline_terbaru->format('Y-m-d H:i')); // 4 jam kerja
        Carbon::setTestNow(Carbon::parse('2026-11-23 14:10', config('app.timezone')));
        $this->artisan('sidak:proses');
        $this->assertSame('eskalasi_kabag', $t->fresh()->status);
        $this->assertSame(1, $this->kirimanKe('6281200000001'), 'K3/Admin ikut ditembuskan');
        $this->assertSame(1, $this->kirimanKe('6281200000002'));
    }

    public function test_eskalasi_tertunda_bila_ada_pengajuan_perpanjangan(): void
    {
        $t = $this->buat();
        $t->update(['deadline_terbaru' => now()->subHour(), 'status' => 'dikirim_ke_pic']);
        Perpanjangan::create(['temuan_id' => $t->id, 'diajukan_oleh' => $this->kabag->id, 'alasan' => 'x', 'tambahan_jam' => 4]);
        $this->artisan('sidak:proses');
        $this->assertSame('dikirim_ke_pic', $t->fresh()->status);
    }

    // ------------------------------------------------------------ KABAG & K3
    public function test_tindakan_kabag_dan_persetujuan_k3(): void
    {
        $t = $this->buat();
        $t->update(['deadline_terbaru' => now()->subHour()]);
        $this->artisan('sidak:proses');
        $this->assertSame('eskalasi_kabag', $t->fresh()->status);
        $kabag2 = User::create(['name' => 'K2', 'username' => 'k2', 'email' => 'k2@x.local', 'password' => 'password', 'role' => 'kabag']);

        $this->actingAs($this->kabag)->get("/temuan/{$t->id}")->assertOk()->assertSee('Tindakan Kabag');
        $this->actingAs($kabag2)->post("/temuan/{$t->id}/kabag/perintah")->assertForbidden();
        $this->actingAs($this->gyak)->post("/temuan/{$t->id}/kabag/perintah")->assertForbidden();

        $this->actingAs($this->kabag)->post("/temuan/{$t->id}/kabag/perintah")->assertSessionHasNoErrors();
        Http::assertSent(fn (Request $r) => str_contains($r['message'] ?? '', 'atas arahan Kabag'));

        $pic3 = Pic::where('nama', 'PIC Workshop')->first();
        $this->actingAs($this->kabag)->post("/temuan/{$t->id}/kabag/ganti-pic", ['pic_ids' => [$pic3->id]])->assertSessionHasNoErrors();
        $this->assertSame([$pic3->id], $t->fresh()->pics->pluck('id')->all());
        $this->assertGreaterThan(0, $this->kirimanKe('6281200000013'));

        // Kabag tidak bisa memperpanjang sendiri: hanya mengajukan
        $this->actingAs($this->kabag)->post("/temuan/{$t->id}/kabag/perpanjangan", ['tambahan_jam' => 4, 'alasan' => 'Menunggu suku cadang'])->assertSessionHasNoErrors();
        $deadlineLama = $t->fresh()->deadline_terbaru;
        $this->assertSame('eskalasi_kabag', $t->fresh()->status);
        $p = Perpanjangan::first();
        $this->assertSame('menunggu', $p->status);
        $this->actingAs($this->kabag)->post("/admin/perpanjangan/{$p->id}", ['keputusan' => 'setuju'])->assertForbidden();
        $this->actingAs($this->kabag)->post("/temuan/{$t->id}/kabag/perpanjangan", ['tambahan_jam' => 2, 'alasan' => 'lagi'])->assertStatus(422);

        $this->actingAs($this->admin)->get('/admin/perpanjangan')->assertOk()->assertSee('Menunggu suku cadang');
        $this->actingAs($this->admin)->post("/admin/perpanjangan/{$p->id}", ['keputusan' => 'setuju'])->assertSessionHasNoErrors();
        $t->refresh();
        $this->assertSame('disetujui', $p->fresh()->status);
        $this->assertTrue($t->deadline_terbaru->gt($deadlineLama));
        $this->assertTrue($t->deadline_terbaru->gt(now()));
        $this->assertSame('dikirim_ke_pic', $t->status);
        $this->assertNull($t->eskalasi_at);
    }

    public function test_kabag_unggah_foto_sendiri(): void
    {
        $t = $this->buat();
        $t->update(['status' => 'eskalasi_kabag']);
        $this->actingAs($this->kabag)->post("/temuan/{$t->id}/kabag/upload", ['fotos' => [$this->foto()]])->assertSessionHasNoErrors();
        $this->assertSame('menunggu_verifikasi', $t->fresh()->status);
        $this->assertSame(1, $t->fotoSesudah()->count());
    }

    // ------------------------------------------ DAFTAR, SKOR, MASTER
    public function test_daftar_filter_dan_hak_lihat(): void
    {
        $t = $this->buat();
        $m2 = User::create(['name' => 'M2', 'username' => 'm2', 'email' => 'm2@x.local', 'password' => 'password', 'role' => 'mandor']);
        $this->actingAs($this->gyak)->get('/temuan?status=dikirim_ke_pic&q=mixer')->assertOk()->assertSee($t->no_tiket);
        $this->actingAs($m2)->get('/temuan')->assertOk()->assertDontSee($t->no_tiket);
        $this->actingAs($m2)->get("/temuan/{$t->id}")->assertForbidden();
        $this->actingAs($this->admin)->get('/temuan?overdue=1&area_id=1&kategori_id=3&severity=sedang&dari=2026-11-01&sampai=2026-11-30')->assertOk();
    }

    public function test_master_data_crud(): void
    {
        $a = $this->actingAs($this->admin);
        $a->post('/admin/master/pics', ['nama' => 'PIC Baru', 'no_wa' => '0812999', 'aktif' => 1, 'area_ids' => [$this->mixer->id]])->assertSessionHasNoErrors();
        $pic = Pic::where('nama', 'PIC Baru')->first();
        $this->assertSame([$this->mixer->id], $pic->areas->pluck('id')->all());
        $a->post("/admin/master/pics/{$pic->id}", ['nama' => 'PIC Baru2', 'no_wa' => '0812888'])->assertSessionHasNoErrors();
        $this->assertFalse($pic->fresh()->aktif);

        $a->post('/admin/master/users', ['name' => 'Mandor B', 'username' => 'mandorb', 'role' => 'mandor', 'area_id' => $this->mixer->id, 'password' => 'rahasia1', 'is_active' => 1])->assertSessionHasNoErrors();
        $this->assertTrue(\Hash::check('rahasia1', User::where('username', 'mandorb')->value('password')));
        $a->post('/admin/master/users', ['name' => 'X', 'username' => 'mandorb', 'role' => 'mandor', 'area_id' => $this->mixer->id])->assertSessionHasErrors('username');
        $u = User::where('username', 'mandorb')->first();
        $a->post("/admin/master/users/{$u->id}", ['name' => 'Mandor B2', 'username' => 'mandorb', 'role' => 'mandor', 'area_id' => $this->mixer->id, 'is_active' => 1])->assertSessionHasNoErrors();
        $this->assertTrue(\Hash::check('rahasia1', $u->fresh()->password), 'password tidak berubah bila dikosongkan');

        $a->post('/admin/master/areas', ['nama' => 'Packing', 'kabag_id' => $this->kabag->id, 'pic_ids' => [$pic->id]])->assertSessionHasNoErrors();
        $a->post('/admin/master/libur', ['tanggal' => '2026-12-25', 'keterangan' => 'Natal'])->assertSessionHasNoErrors();
        $libur = HariLibur::first();
        $a->post("/admin/master/libur/{$libur->id}", ['tanggal' => '2026-12-25', 'keterangan' => 'Natal 2026'])->assertSessionHasNoErrors();

        $this->buat();
        $a = $this->actingAs($this->admin);
        $a->delete("/admin/master/areas/{$this->mixer->id}")->assertSessionHas('error'); // dipakai temuan
        $a->delete("/admin/master/users/{$this->admin->id}")->assertSessionHas('error'); // diri sendiri
        $a->delete("/admin/master/libur/{$libur->id}")->assertSessionHas('ok');
        $a->delete("/admin/master/pics/{$pic->id}")->assertSessionHas('ok');
    }

    public function test_profil_token_terenkripsi_dan_pengaturan(): void
    {
        $this->actingAs($this->gyak)->post('/profil', ['name' => 'Gyak', 'no_wa' => '0812777', 'wa_token' => 'RAHASIA-TOKEN'])->assertSessionHasNoErrors();
        $raw = \DB::table('users')->where('id', $this->gyak->id)->value('wa_token');
        $this->assertNotSame('RAHASIA-TOKEN', $raw);
        $this->assertSame('RAHASIA-TOKEN', $this->gyak->fresh()->wa_token);
        $this->actingAs($this->gyak)->get('/profil')->assertOk()->assertDontSee('RAHASIA-TOKEN');

        $payload = ['deadline_ringan' => 30, 'deadline_sedang' => 10, 'deadline_berat' => 3, 'retensi_foto_jam' => 48,
            'jadwal' => ['1' => ['1' => ['mulai' => '08:00', 'selesai' => '17:00'], '2' => ['mulai' => '', 'selesai' => '']]]];
        $this->actingAs($this->admin)->post('/admin/pengaturan', $payload)->assertSessionHasNoErrors();
        $this->assertSame(1, JadwalKerja::count());
        $this->actingAs($this->admin)->get('/admin/pengaturan')->assertOk()->assertSee('08:00');
        $this->actingAs($this->admin)->post('/admin/pengaturan', array_merge($payload, ['deadline_ringan' => 'abc']))->assertSessionHasErrors('deadline_ringan');
    }

    // --------------------------------------------------------------- JAM KERJA
    public function test_hitung_jam_kerja(): void
    {
        $tz = config('app.timezone');
        $w = fn (string $d) => Carbon::parse($d, $tz);
        $this->assertSame('2026-11-25 16:00', WorkTime::addMinutes($w('2026-11-23 10:00'), 24 * 60)->format('Y-m-d H:i'));
        $this->assertSame('2026-11-28 08:00', WorkTime::addMinutes($w('2026-11-27 15:00'), 120)->format('Y-m-d H:i')); // lewat Sabtu
        $this->assertSame('2026-11-30 07:30', WorkTime::addMinutes($w('2026-11-28 11:00'), 90)->format('Y-m-d H:i')); // Sabtu -> Senin
        $this->assertSame('2026-11-24 07:30', WorkTime::addMinutes($w('2026-11-23 20:00'), 30)->format('Y-m-d H:i')); // dari malam
        HariLibur::create(['tanggal' => '2026-11-24', 'keterangan' => 'Libur']);
        WorkTime::flush();
        $this->assertSame('2026-11-25 09:00', WorkTime::addMinutes($w('2026-11-23 10:00'), 480)->format('Y-m-d H:i'));
        $this->assertSame(360, WorkTime::minutesBetween($w('2026-11-23 10:00'), $w('2026-11-25 07:00')));
        $this->assertFalse(WorkTime::isWorking($w('2026-11-24 10:00')));
        $this->assertTrue(WorkTime::isWorking($w('2026-11-25 10:00')));
    }

    public function test_driver_log_tidak_memanggil_fonnte(): void
    {
        config(['sidak.wa.driver' => 'log']);
        $this->buat();
        Http::assertNothingSent();
        $this->assertSame(2, NotifikasiLog::where('status', 'terkirim')->count());
    }

    public function test_matriks_tampilan_semua_status_dan_peran(): void
    {
        $t = $this->buat();
        $t->perpanjangan()->create(['diajukan_oleh' => $this->kabag->id, 'alasan' => 'x', 'tambahan_jam' => 3]);
        foreach (array_keys(Temuan::STATUS) as $st) {
            $t->update(['status' => $st, 'pernah_eskalasi' => $st === 'eskalasi_kabag']);
            foreach ([$this->gyak, $this->kabag, $this->admin, $this->manajemen] as $u) {
                $this->actingAs($u)->get("/temuan/{$t->id}")->assertOk();
                $this->actingAs($u)->get('/dashboard')->assertOk();
                $this->actingAs($u)->get('/temuan')->assertOk();
            }
            auth()->logout();
            $this->get("/t/{$t->token}")->assertOk();
        }
        $this->actingAs($this->admin)->get('/admin/perpanjangan')->assertOk();
    }

    public function test_eskalasi_tetap_jalan_walau_gateway_menolak(): void
    {
        $t = $this->buat();
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake(['api.fonnte.com/*' => Http::response(['status' => false, 'reason' => 'token invalid'], 200)]);
        $t->update(['deadline_terbaru' => now()->subHour()]);
        $this->artisan('sidak:proses')->assertSuccessful();
        $this->assertSame('eskalasi_kabag', $t->fresh()->status);
        $this->assertTrue(NotifikasiLog::where('jenis', 'eskalasi')->where('status', 'gagal')->exists());
    }
}
