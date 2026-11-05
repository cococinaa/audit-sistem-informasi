<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $fillable = [
        'actor_name',
        'actor_role',
        'actor_user_id',
        'action',
        'document_type',
        'document_number',
        'details',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
