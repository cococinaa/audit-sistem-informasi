<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'employee_code',
        'department',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // ── Primery check ───────────────────────────────────────────────
    public function hasRole(string|array $roles): bool
    {
        if (is_array($roles)) {
            return in_array($this->role, $roles) || $this->role === 'master_admin';
        }
        return $this->role === $roles || $this->role === 'master_admin';
    }

    // ── Role identity ────────────────────────────────────────────────
    public function isOwner(): bool      { return $this->role === 'owner'; }
    public function isMasterAdmin(): bool { return $this->role === 'master_admin'; }
    public function isAuditor(): bool    { return $this->role === 'auditor'; }

    // ── Operational access (owner & master_admin share full ops) ─────
    public function isSales(): bool
    {
        // Finance perlu akses ke Sales untuk konfirmasi pembayaran SO
        return in_array($this->role, ['sales', 'owner', 'master_admin', 'finance']);
    }

    public function isWarehouse(): bool
    {
        return in_array($this->role, ['warehouse', 'owner', 'master_admin']);
    }

    public function isProcurement(): bool
    {
        return in_array($this->role, ['procurement', 'owner', 'master_admin']);
    }

    public function isFinance(): bool
    {
        return in_array($this->role, ['finance', 'owner', 'master_admin']);
    }

    public function isCashier(): bool
    {
        return in_array($this->role, ['cashier', 'owner', 'master_admin']);
    }

    // ── Audit permissions ────────────────────────────────────────────
    /** Audit Log: aktivitas dasar (login, logout, akses halaman) */
    public function canViewAuditLog(): bool
    {
        return in_array($this->role, ['master_admin', 'auditor']);
    }

    /** Audit Trail: detail manipulasi data krusial (before/after) */
    public function canViewAuditTrail(): bool
    {
        return $this->role === 'auditor';
    }

    // ── Dashboard executive metrics (owner only) ─────────────────────
    public function seesExecutiveDashboard(): bool
    {
        return $this->role === 'owner';
    }
}
