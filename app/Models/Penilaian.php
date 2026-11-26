<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Penilaian 5R manual oleh mandor: nilai 1 sampai 5 untuk satu lokasi */
class Penilaian extends Model
{
    public const LABEL = [1 => 'Sangat kurang', 2 => 'Kurang', 3 => 'Cukup', 4 => 'Baik', 5 => 'Sangat baik'];

    protected $table = 'penilaian';
    protected $guarded = [];
    protected $casts = ['dinilai_at' => 'datetime', 'nilai' => 'integer'];

    public function area() { return $this->belongsTo(Area::class); }
    public function lokasi() { return $this->belongsTo(Lokasi::class); }
    public function mandor() { return $this->belongsTo(User::class, 'mandor_id'); }

    /** Mandor hanya melihat areanya; Kabag areanya; Admin dan Manajemen semuanya (hanya lihat) */
    public function scopeVisibleTo(Builder $q, User $u): Builder
    {
        return match ($u->role) {
            'mandor' => $u->area_id ? $q->where('area_id', $u->area_id) : $q->whereRaw('1 = 0'),
            'kabag'  => $q->whereHas('area', fn ($a) => $a->where('kabag_id', $u->id)),
            default  => $q,
        };
    }

    /** [kelas batang, kelas teks, kelas chip] menurut nilai */
    public static function warna(?int $nilai): array
    {
        return match (true) {
            $nilai === null => ['bg-line', 'text-muted', 'bg-slate-100 text-slate-500'],
            $nilai >= 4     => ['bg-brand', 'text-brand', 'bg-brand-50 text-brand'],
            $nilai === 3    => ['bg-accent', 'text-accent-ink', 'bg-accent-50 text-accent-ink'],
            default         => ['bg-red-500', 'text-red-700', 'bg-red-50 text-red-700'],
        };
    }
}
