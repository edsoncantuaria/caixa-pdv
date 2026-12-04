<?php

namespace App\Domain\Audit;

use App\Models\AuditLog;
use App\Models\Store;
use App\Models\User;

class AuditService
{
    public function log(
        Store|int $store,
        ?User $user,
        string $action,
        ?string $subjectType = null,
        ?int $subjectId = null,
        array $metadata = [],
        ?string $ipAddress = null,
    ): AuditLog {
        $storeId = $store instanceof Store ? $store->id : $store;

        return AuditLog::create([
            'store_id' => $storeId,
            'user_id' => $user?->id,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'metadata' => $metadata ?: null,
            'ip_address' => $ipAddress,
            'created_at' => now(),
        ]);
    }
}
