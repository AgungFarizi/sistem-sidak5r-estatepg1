<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TemuanLog extends Model
{
    protected $table = 'temuan_log';
    protected $guarded = [];

    public function user() { return $this->belongsTo(User::class); }
}
