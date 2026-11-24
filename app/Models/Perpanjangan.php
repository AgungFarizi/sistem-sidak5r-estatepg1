<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Perpanjangan extends Model
{
    protected $table = 'perpanjangan_deadline';
    protected $guarded = [];
    protected $casts = ['diputuskan_at' => 'datetime'];

    public function temuan() { return $this->belongsTo(Temuan::class); }
    public function pengaju() { return $this->belongsTo(User::class, 'diajukan_oleh'); }
    public function pemutus() { return $this->belongsTo(User::class, 'diputuskan_oleh'); }
}
