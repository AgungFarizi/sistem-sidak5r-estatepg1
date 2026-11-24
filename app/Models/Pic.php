<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pic extends Model
{
    protected $table = 'pics';
    protected $guarded = [];
    protected $casts = ['aktif' => 'boolean'];

    public function areas() { return $this->belongsToMany(Area::class, 'area_pic'); }

    public function getAreaIdsAttribute(): array { return $this->areas->pluck('id')->all(); }
    public function getAreasListAttribute(): string { return $this->areas->pluck('nama')->join(', '); }
}
