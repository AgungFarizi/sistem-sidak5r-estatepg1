<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lokasi extends Model
{
    /** Lokasi standar di setiap area (bagian) */
    public const STANDAR = ['Kijung', 'Lakop', 'Divisi 2'];

    protected $table = 'lokasi';
    protected $guarded = [];
    public $timestamps = false;

    public function area() { return $this->belongsTo(Area::class); }
    public function penilaian() { return $this->hasMany(Penilaian::class); }
}
