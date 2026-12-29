<?php

namespace App\Services\Tuition;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Writes to the existing `audit_logs` table (action, table, record, ip, details).
 */
class AuditLogger
{
    public function log(string $action, string $table, ?int $recordId = null, array $details = [], ?int $userId = null): void
    {
        try {
            AuditLog::query()->create([
                'user_id' => $userId ?? (int) (auth()->id() ?? 0),
                'action' => mb_substr($action, 0, 255),
                'table_name' => mb_substr($table, 0, 100),
                'record_id' => $recordId ?? 0,
                'ip_address' => request()?->ip(),
                'details' => $details === [] ? null : json_encode($details, JSON_UNESCAPED_UNICODE),
                'timestamp' => now(),
            ]);
        } catch (Throwable $e) {
            // Audit logging must never break a payment flow.
            Log::error('Audit log failed', ['action' => $action, 'error' => $e->getMessage()]);
        }
    }
}
