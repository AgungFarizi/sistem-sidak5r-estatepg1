<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\Kategori;
use App\Models\Pic;
use App\Models\Setting;
use App\Models\Temuan;
use App\Services\Notifier;
use App\Services\WorkTime;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TemuanController extends Controller
{
    protected function filtered(Request $r)
    {
        return Temuan::with(['area', 'lokasi', 'kategori', 'mandor', 'fotoSebelum'])
            ->visibleTo($r->user())
            ->when($r->filled('status'), fn ($q) => $q->where('status', $r->status))
            ->when($r->filled('area_id'), fn ($q) => $q->where('area_id', $r->area_id))
            ->when($r->filled('lokasi_id'), fn ($q) => $q->where('lokasi_id', $r->lokasi_id))
            ->when($r->filled('kategori_id'), fn ($q) => $q->where('kategori_id', $r->kategori_id))
            ->when($r->filled('severity'), fn ($q) => $q->where('severity', $r->severity))
            ->when($r->filled('dari'), fn ($q) => $q->whereDate('tanggal_temuan', '>=', $r->dari))
            ->when($r->filled('sampai'), fn ($q) => $q->whereDate('tanggal_temuan', '<=', $r->sampai))
            ->when($r->boolean('overdue'), fn ($q) => $q->where('status', '!=', 'closed')->where('deadline_terbaru', '<', now()))
            ->when($r->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('no_tiket', 'like', '%' . $r->q . '%')
                ->orWhere('deskripsi', 'like', '%' . $r->q . '%')))
            ->latest('tanggal_temuan');
    }

    public function index(Request $r)
    {
        return view('temuan.index', [
            'items'     => $this->filtered($r)->paginate(12)->withQueryString(),
            'areas'     => $this->areaUntuk($r->user(), false),
            'lokasiList' => \App\Models\Lokasi::whereIn('area_id', $this->areaUntuk($r->user(), false)->pluck('id'))->orderBy('area_id')->orderBy('id')->get(),
            'kategoris' => Kategori::orderBy('id')->get(),
        ]);
    }

    /** Daftar area yang boleh dipilih pengguna: mandor hanya areanya sendiri */
    protected function areaUntuk($u, bool $denganPic)
    {
        $q = Area::when($denganPic, fn ($x) => $x->with(['pics', 'lokasi']))->orderBy('nama');
        if ($u->role === 'mandor') {
            $q->where('id', $u->area_id ?: 0);
        }

        return $q->get();
    }

    public function export(Request $r)
    {
        $rows = $this->filtered($r)->get();

        return response()->streamDownload(function () use ($rows) {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF"); // BOM agar terbaca benar di Excel
            fputcsv($f, ['No. Tiket', 'Tanggal', 'Area', 'Lokasi', 'Kategori 5R', 'Tingkat', 'Pelapor', 'Status', 'Deadline', 'Pernah Eskalasi', 'Ditutup', 'Deskripsi']);
            foreach ($rows as $t) {
                fputcsv($f, [
                    $t->no_tiket, $t->tanggal_temuan->format('Y-m-d H:i'), $t->area->nama, $t->lokasi?->nama, $t->kategori->nama,
                    $t->severityLabel(), $t->mandor->name, $t->statusLabel(), $t->deadline_terbaru->format('Y-m-d H:i'),
                    $t->pernah_eskalasi ? 'Ya' : 'Tidak', $t->ditutup_at?->format('Y-m-d H:i'), $t->deskripsi,
                ]);
            }
            fclose($f);
        }, 'laporan-temuan-5r-' . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function laporanFoto(Request $r): View
    {
        $filter = $r->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'bulan'   => ['nullable', 'integer', 'between:1,12'],
            'tahun'   => ['nullable', 'integer', 'between:2000,2100'],
        ]);

        $query = Temuan::with([
            'area', 'lokasi', 'kategori', 'mandor', 'fotoSebelum', 'fotoSesudah', 'tindakLanjut.pic', 'tindakLanjut.user',
        ])->visibleTo($r->user());

        if (! empty($filter['tanggal'])) {
            $query->whereDate('tanggal_temuan', $filter['tanggal']);
        }

        if (! empty($filter['bulan'])) {
            $query->whereMonth('tanggal_temuan', $filter['bulan']);
        }

        if (! empty($filter['tahun'])) {
            $query->whereYear('tanggal_temuan', $filter['tahun']);
        }

        return view('temuan.laporan-foto', [
            'items' => $query->latest('tanggal_temuan')->get(),
            'filter' => $filter,
            'bulanList' => [
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
            ],
        ]);
    }

    public function create(Request $r)
    {
        $u = $r->user();
        abort_unless($u->role === 'mandor', 403, 'Hanya mandor yang dapat menambah temuan.');
        abort_unless($u->area_id, 403, 'Akun mandor Anda belum memiliki area. Hubungi Admin.');

        return view('temuan.create', [
            'areas'     => $this->areaUntuk($u, true),
            'kategoris' => Kategori::orderBy('id')->get(),
        ]);
    }

    /** Menit kerja untuk deadline sesuai tingkat keparahan (pengaturan dalam jam kerja) */
    public static function menitDeadline(string $severity): int
    {
        $default = ['ringan' => 24, 'sedang' => 8, 'berat' => 4][$severity] ?? 8;

        return (int) round(((float) Setting::get('deadline_' . $severity, $default)) * 60);
    }

    public function store(Request $r)
    {
        $u = $r->user();
        // Hanya mandor yang melakukan sidak/temuan. Admin, Kabag, dan Manajemen tidak boleh.
        abort_unless($u->role === 'mandor', 403, 'Hanya mandor yang dapat menambah temuan.');
        if ($u->role === 'mandor') {
            abort_unless($u->area_id, 403, 'Akun mandor Anda belum memiliki area. Hubungi Admin.');
            abort_if($r->filled('area_id') && (int) $r->input('area_id') !== (int) $u->area_id, 403, 'Anda hanya dapat membuat temuan di area Anda sendiri.');
            $r->merge(['area_id' => $u->area_id]);
        }

        $d = $r->validate([
            'area_id'     => 'required|exists:areas,id',
            'lokasi_id'   => ['required', Rule::exists('lokasi', 'id')->where('area_id', $r->input('area_id'))],
            'kategori_id' => 'required|exists:kategori_5r,id',
            'severity'    => 'required|in:ringan,sedang,berat',
            'deskripsi'   => 'required|string|max:2000',
            'fotos'       => 'required|array|min:1|max:5',
            'fotos.*'     => 'image|max:10240',
        ], [
            'lokasi_id.required' => 'Lokasi wajib dipilih.',
            'lokasi_id.exists'   => 'Lokasi tidak sesuai dengan area Anda.',
            'fotos.required' => 'Foto temuan wajib diisi (minimal 1).',
            'fotos.*.image'  => 'Berkas harus berupa gambar.',
        ]);

        $area = Area::with('pics')->findOrFail($d['area_id']);
        $now = now();
        $deadline = WorkTime::addMinutes($now, self::menitDeadline($d['severity']));

        $t = DB::transaction(function () use ($d, $u, $area, $now, $deadline, $r) {
            $t = Temuan::create([
                'no_tiket'         => Temuan::buatNomorTiket(),
                'token'            => Str::random(40),
                'mandor_id'        => $u->id,
                'area_id'          => $area->id,
                'lokasi_id'        => $d['lokasi_id'],
                'kategori_id'      => $d['kategori_id'],
                'deskripsi'        => $d['deskripsi'],
                'severity'         => $d['severity'],
                'status'           => 'open',
                'tanggal_temuan'   => $now,
                'mulai_hitung_at'  => $now,
                'deadline_awal'    => $deadline,
                'deadline_terbaru' => $deadline,
            ]);
            $t->pics()->sync($area->pics->where('aktif', true)->pluck('id')->all());
            foreach ($r->file('fotos') as $f) {
                $t->foto()->create(['jenis' => 'sebelum', 'path' => $f->store("temuan/{$t->id}", 'public'), 'uploader' => $u->name]);
            }
            $t->log('dibuat', 'Temuan dibuat oleh ' . $u->name, $u->id);

            return $t;
        });

        $t->load('pics');
        if ($t->pics->isEmpty()) {
            return redirect()->route('temuan.show', $t)->with('warning', 'Temuan tersimpan, tetapi area ini belum punya PIC aktif sehingga WhatsApp belum dikirim. Hubungi Admin.');
        }

        Notifier::temuanBaru($t);
        $t->update(['status' => 'dikirim_ke_pic']);
        $t->log('dikirim ke PIC', 'WhatsApp dikirim ke ' . $t->pics->pluck('nama')->join(', '));

        return redirect()->route('temuan.show', $t)->with('ok', "Temuan {$t->no_tiket} tersimpan dan WhatsApp dikirim ke PIC.");
    }

    public function show(Request $r, Temuan $temuan)
    {
        $u = $r->user();
        abort_unless(Temuan::visibleTo($u)->whereKey($temuan->id)->exists(), 403);

        $temuan->load(['area.kabag', 'lokasi', 'kategori', 'mandor', 'penutup', 'pics', 'fotoSebelum', 'fotoSesudah',
            'tindakLanjut.pic', 'tindakLanjut.user', 'perpanjangan.pengaju', 'logs.user']);

        return view('temuan.show', [
            'temuan'  => $temuan,
            'semuaPic' => Pic::where('aktif', true)->orderBy('nama')->get(),
            'notif'   => ($u->role === 'admin' || $temuan->mandor_id === $u->id) ? $temuan->notifikasi()->limit(15)->get() : collect(),
        ]);
    }

    /** Verifikasi oleh mandor pelapor: setuju (Closed) atau tolak (Revisi) */
    public function verifikasi(Request $r, Temuan $temuan)
    {
        $u = $r->user();
        abort_unless($temuan->mandor_id === $u->id, 403, 'Hanya mandor pelapor yang dapat memverifikasi dan menutup temuan.');
        abort_unless($temuan->status === 'menunggu_verifikasi', 422, 'Temuan tidak sedang menunggu verifikasi.');

        $d = $r->validate([
            'hasil'   => 'required|in:setuju,tolak',
            'catatan' => 'required_if:hasil,tolak|nullable|string|max:1000',
        ], ['catatan.required_if' => 'Catatan wajib diisi saat menolak.']);

        $tl = $temuan->tindakLanjut()->first();
        $tl?->update(['hasil_verifikasi' => $d['hasil'], 'catatan_verifikasi' => $d['catatan'] ?? null, 'verifikator_id' => $u->id, 'verified_at' => now()]);

        if ($d['hasil'] === 'setuju') {
            $retensi = (int) Setting::get('retensi_foto_jam', config('sidak.retensi_foto_jam'));
            $temuan->update(['status' => 'closed', 'ditutup_oleh' => $u->id, 'ditutup_at' => now()]);
            $temuan->foto()->update(['hapus_pada' => now()->addHours($retensi)]);
            $temuan->log('closed', 'Diverifikasi dan ditutup oleh ' . $u->name, $u->id);

            return back()->with('ok', 'Temuan ditutup (Closed).');
        }

        $now = now();
        $deadline = WorkTime::addMinutes($now, self::menitDeadline($temuan->severity));
        $temuan->update([
            'status' => 'revisi', 'mulai_hitung_at' => $now, 'deadline_terbaru' => $deadline,
            'reminder1_at' => null, 'reminder2_at' => null, 'eskalasi_at' => null,
        ]);
        $temuan->log('revisi', $d['catatan'], $u->id);
        Notifier::revisi($temuan->fresh(), $d['catatan']);

        return back()->with('ok', 'Perbaikan ditolak. PIC diberi tahu dan deadline baru ditetapkan.');
    }
}
