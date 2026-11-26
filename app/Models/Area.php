<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Area extends Model
{
    protected $table = 'areas';
    protected $guarded = [];

    public function kabag() { return $this->belongsTo(User::class, 'kabag_id'); }
    public function pics() { return $this->belongsToMany(Pic::class, 'area_pic'); }
    public function lokasi() { return $this->hasMany(Lokasi::class)->orderBy('id'); }

    public function getPicIdsAttribute(): array { return $this->pics->pluck('id')->all(); }
    public function getPicsListAttribute(): string { return $this->pics->pluck('nama')->join(', '); }
    public function getLokasiListAttribute(): string { return $this->lokasi->pluck('nama')->join(', '); }
}
