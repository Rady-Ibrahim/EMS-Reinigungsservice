<?php

namespace App\Models;

use App\Traits\HasAuditLog;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * A subcontractor company whose own employees (users.company_id) carry out
 * Fixobjekte and Extra-Aufträge. Used to group the workforce and to record the
 * amount a company earns per operation (fix_objects/extra_auftraege.company_payout).
 */
class Company extends Authenticatable
{
    use HasAuditLog, HasFactory, SoftDeletes;

    protected array $auditExclude = ['password', 'remember_token', 'last_login_at'];

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'contact_person',
        'notes',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    // ── Relationships ──────────────────────────────────────────────────────

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function employees(): HasMany
    {
        return $this->hasMany(User::class)
            ->whereIn('role', ['vorarbeiter', 'mitarbeiter']);
    }

    public function fixObjects(): HasMany
    {
        return $this->hasMany(FixObject::class);
    }

    public function extraOrders(): HasMany
    {
        return $this->hasMany(ExtraAuftrag::class);
    }
}
