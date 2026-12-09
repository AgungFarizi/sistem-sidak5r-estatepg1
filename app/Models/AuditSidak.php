<?php

namespace App\Models;

use Database\Factories\AuditSidakFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditSidak extends Model
{
    /** @use HasFactory<AuditSidakFactory> */
    use HasFactory;

    protected $table = 'audit_sidak';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'nilai' => 'array',
            'hasil_total' => 'decimal:2',
            'persentase' => 'decimal:2',
        ];
    }

    public function mandor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mandor_id');
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function lokasi(): BelongsTo
    {
        return $this->belongsTo(Lokasi::class);
    }
}
