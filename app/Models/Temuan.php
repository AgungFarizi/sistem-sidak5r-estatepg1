<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Temuan extends Model
{
    protected $table = 'temuan';

    protected $guarded = [];

    protected $casts = [
        'tanggal_temuan' => 'datetime',
        'mulai_hitung_at' => 'datetime',
        'deadline_awal' => 'datetime',
        'deadline_terbaru' => 'datetime',
        'reminder1_at' => 'datetime',
        'reminder2_at' => 'datetime',
        'eskalasi_at' => 'datetime',
        'ditutup_at' => 'datetime',
        'pernah_eskalasi' => 'boolean',
        'eksternal' => 'boolean',
    ];

    public const STATUS = [
        'open' => 'Open',
        'dikirim_ke_pic' => 'Dikirim ke PIC',
        'eskalasi_kabag' => 'Eskalasi ke Kabag',
        'menunggu_verifikasi' => 'Menunggu Verifikasi',
        'revisi' => 'Revisi',
        'closed' => 'Closed',
    ];

    public const SEVERITY = [
        'ringan' => 'Ringan',
        'sedang' => 'Sedang',
        'berat' => 'Berat (risiko K3)',
    ];

    /** Status ketika temuan masih menunggu perbaikan dari PIC */
    public const MENUNGGU_PIC = ['open', 'dikirim_ke_pic', 'eskalasi_kabag', 'revisi'];

    public function mandor()
    {
        return $this->belongsTo(User::class, 'mandor_id');
    }

    public function area()
    {
        return $this->belongsTo(Area::class);
    }

    public function lokasi()
    {
        return $this->belongsTo(Lokasi::class, 'lokasi_id');
    }

    public function kategori()
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }

    public function penutup()
    {
        return $this->belongsTo(User::class, 'ditutup_oleh');
    }

    public function pics()
    {
        return $this->belongsToMany(Pic::class, 'temuan_pic');
    }

    public function foto()
    {
        return $this->hasMany(Foto::class);
    }

    public function fotoSebelum()
    {
        return $this->hasMany(Foto::class)->where('jenis', 'sebelum');
    }

    public function fotoSesudah()
    {
        return $this->hasMany(Foto::class)->where('jenis', 'sesudah');
    }

    public function tindakLanjut()
    {
        return $this->hasMany(TindakLanjut::class)->latest();
    }

    public function logs()
    {
        return $this->hasMany(TemuanLog::class)->latest('id');
    }

    public function notifikasi()
    {
        return $this->hasMany(NotifikasiLog::class)->latest('id');
    }

    public function scopeVisibleTo(Builder $q, User $u): Builder
    {
        return match ($u->role) {
            // Mandor hanya melihat temuan di areanya sendiri (tanpa area = tidak melihat apa pun)
            'mandor' => $u->area_id ? $q->where('area_id', $u->area_id) : $q->whereRaw('1 = 0'),
            'kabag' => $q->whereHas('area', fn ($a) => $a->where('kabag_id', $u->id)),
            default => $q, // admin
        };
    }

    /** "Mixer - Kijung" (lokasi boleh kosong pada data lama) */
    public function areaLabel(): string
    {
        return $this->area->nama.($this->lokasi ? ' - '.$this->lokasi->nama : '');
    }

    public function statusLabel(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function statusClass(): string
    {
        return match ($this->status) {
            'open' => 'bg-slate-100 text-slate-700',
            'dikirim_ke_pic' => 'bg-sky-50 text-sky-700',
            'eskalasi_kabag' => 'bg-red-50 text-red-700',
            'menunggu_verifikasi' => 'bg-accent-50 text-accent-ink',
            'revisi' => 'bg-orange-50 text-orange-700',
            'closed' => 'bg-brand-50 text-brand',
            default => 'bg-slate-100 text-slate-700',
        };
    }

    public function severityClass(): string
    {
        return match ($this->severity) {
            'berat' => 'bg-red-50 text-red-700',
            'sedang' => 'bg-accent-50 text-accent-ink',
            default => 'bg-brand-50 text-brand',
        };
    }

    public function severityLabel(): string
    {
        return self::SEVERITY[$this->severity] ?? $this->severity;
    }

    public function isOverdue(): bool
    {
        return $this->status !== 'closed' && now()->gt($this->deadline_terbaru);
    }

    public function menungguPic(): bool
    {
        return in_array($this->status, self::MENUNGGU_PIC, true);
    }

    public function picUrl(): string
    {
        return route('pic.show', $this->token);
    }

    public function log(string $aksi, ?string $catatan = null, ?int $userId = null): void
    {
        $this->logs()->create(['aksi' => $aksi, 'catatan' => $catatan, 'user_id' => $userId]);
    }

    public static function buatNomorTiket(): string
    {
        $tahun = now()->year;
        $last = static::where('no_tiket', 'like', "5R-{$tahun}-%")->max('no_tiket');
        $n = $last ? ((int) substr($last, -4)) + 1 : 1;

        return sprintf('5R-%d-%04d', $tahun, $n);
    }
}
