<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TindakLanjut extends Model
{
    protected $table = 'tindak_lanjut';
    protected $guarded = [];
    protected $casts = ['verified_at' => 'datetime'];

    public function pic() { return $this->belongsTo(Pic::class); }
    public function user() { return $this->belongsTo(User::class); }
}
