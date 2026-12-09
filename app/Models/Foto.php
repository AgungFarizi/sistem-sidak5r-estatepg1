<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Foto extends Model
{
    protected $table = 'foto';

    protected $guarded = [];

    protected $casts = ['hapus_pada' => 'datetime'];

    public function temuan(): BelongsTo
    {
        return $this->belongsTo(Temuan::class);
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }

    public function hapusBerkas(): void
    {
        Storage::disk('public')->delete($this->path);
    }

    public function tersedia(): bool
    {
        return Storage::disk('public')->exists($this->path);
    }
}
