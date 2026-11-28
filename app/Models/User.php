<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    use Notifiable;

    public const ROLES = [
        'admin' => 'Admin / K3',
        'mandor' => 'Mandor',
        'kabag' => 'Kabag',
        'manajemen' => 'Manajemen',
    ];

    protected $guarded = [];

    protected $hidden = ['password', 'remember_token', 'wa_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'wa_token' => 'encrypted',
            'is_active' => 'boolean',
            'email_verified_at' => 'datetime',
        ];
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'area_id');
    }

    public function profilePhotoUrl(): ?string
    {
        if (! $this->profile_photo_path) {
            return null;
        }

        return Storage::disk('public')->url($this->profile_photo_path);
    }

    public function isRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function getRoleLabelAttribute(): string
    {
        $label = self::ROLES[$this->role] ?? $this->role;

        return ($this->role === 'mandor' && $this->area) ? $label.' · '.$this->area->nama : $label;
    }
}
