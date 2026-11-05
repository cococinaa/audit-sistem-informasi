<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Audit Trail — Jejak rekam data krusial/finansial.
 * Menyimpan detail perubahan data dengan nilai before & after.
 * Hanya dapat diakses oleh role Auditor.
 */
class AuditTrail extends Model
{
    protected $fillable = [
        'actor_name',
        'actor_role',
        'actor_user_id',
        'action',
        'module',
        'record_type',
        'record_id',
        'field_changed',
        'before_value',
        'after_value',
        'details',
        'ip_address',
    ];

    protected $casts = [
        'before_value' => 'array',
        'after_value'  => 'array',
    ];

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
