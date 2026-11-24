<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    public const ROLES = [
        'admin'     => 'Admin / K3',
        'mandor'    => 'Mandor',
        'kabag'     => 'Kabag',
        'manajemen' => 'Manajemen',
    ];

    protected $guarded = [];

    protected $hidden = ['password', 'remember_token', 'wa_token'];

    protected function casts(): array
    {
        return [
            'password'          => 'hashed',
            'wa_token'          => 'encrypted',
            'is_active'         => 'boolean',
            'email_verified_at' => 'datetime',
        ];
    }

    public function area() { return $this->belongsTo(Area::class, 'area_id'); }

    public function isRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function getRoleLabelAttribute(): string
    {
        $label = self::ROLES[$this->role] ?? $this->role;

        return ($this->role === 'mandor' && $this->area) ? $label . ' · ' . $this->area->nama : $label;
    }
}
