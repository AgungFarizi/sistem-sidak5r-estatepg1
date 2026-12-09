<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotifikasiLog extends Model
{
    protected $table = 'notifikasi_log';

    protected $guarded = [];

    protected $casts = [
        'sent_at' => 'datetime',
        'media_sent_count' => 'integer',
    ];

    public function pengirim()
    {
        return $this->belongsTo(User::class, 'pengirim_user_id');
    }
}
