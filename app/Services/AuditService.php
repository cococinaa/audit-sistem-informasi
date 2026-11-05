<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\AuditTrail;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditService
{
    /**
     * Log aktivitas dasar ke audit_logs.
     * Dapat dilihat oleh: Master Admin, Auditor.
     */
    public static function log(
        string  $action,
        string  $documentType,
        ?string $documentNumber = null,
        ?string $details = null,
        ?User   $actor = null
    ): AuditLog {
        $user = $actor ?? Auth::user();

        return AuditLog::create([
            'actor_name'    => $user ? $user->name  : 'System',
            'actor_role'    => $user ? $user->role  : 'System',
            'actor_user_id' => $user ? $user->id    : null,
            'action'        => $action,
            'document_type' => $documentType,
            'document_number' => $documentNumber,
            'details'       => $details,
        ]);
    }

    /**
     * Log perubahan data krusial ke audit_trails.
     * Hanya dapat dilihat oleh: Auditor.
     *
     * @param string      $action       e.g. PRICE_CHANGED, STOCK_ADJUSTED, RECORD_DELETED
     * @param string      $module       e.g. Products, SalesOrders
     * @param string      $recordType   e.g. Product, SalesOrder
     * @param string|null $recordId     Primary key nilai record yang berubah
     * @param string|null $fieldChanged Nama kolom/field yang berubah
     * @param mixed       $before       Nilai sebelum perubahan
     * @param mixed       $after        Nilai sesudah perubahan
     * @param string|null $details      Keterangan tambahan
     * @param User|null   $actor        User yang melakukan perubahan
     */
    public static function trail(
        string  $action,
        string  $module,
        string  $recordType,
        ?string $recordId    = null,
        ?string $fieldChanged = null,
        mixed   $before      = null,
        mixed   $after       = null,
        ?string $details     = null,
        ?User   $actor       = null
    ): AuditTrail {
        $user = $actor ?? Auth::user();

        return AuditTrail::create([
            'actor_name'    => $user ? $user->name  : 'System',
            'actor_role'    => $user ? $user->role  : 'System',
            'actor_user_id' => $user ? $user->id    : null,
            'action'        => $action,
            'module'        => $module,
            'record_type'   => $recordType,
            'record_id'     => $recordId,
            'field_changed' => $fieldChanged,
            'before_value'  => is_array($before) ? $before : ($before !== null ? ['value' => $before] : null),
            'after_value'   => is_array($after)  ? $after  : ($after  !== null ? ['value' => $after]  : null),
            'details'       => $details,
            'ip_address'    => Request::ip(),
        ]);
    }
}
