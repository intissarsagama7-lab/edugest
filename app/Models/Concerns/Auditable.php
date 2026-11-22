<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * Journalisation des opérations CRUD (exigence du cahier des charges) :
 * utilisateur, date, anciennes et nouvelles valeurs.
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(fn ($m) => $m->writeAudit('created', null, $m->getAttributes()));

        static::updated(function ($m) {
            $changes = $m->getChanges();
            unset($changes['updated_at']);
            if (empty($changes)) {
                return;
            }
            $old = array_intersect_key($m->getOriginal(), $changes);
            $m->writeAudit('updated', $old, $changes);
        });

        static::deleted(fn ($m) => $m->writeAudit('deleted', $m->getOriginal(), null));
    }

    protected function writeAudit(string $action, ?array $old, ?array $new): void
    {
        $hidden = ['password', 'remember_token'];

        AuditLog::create([
            'ecole_id'   => $this->ecole_id ?? (Auth::user()->ecole_id ?? null),
            'user_id'    => Auth::id(),
            'table_name' => $this->getTable(),
            'record_id'  => $this->getKey(),
            'action'     => $action,
            'old_values' => $old ? array_diff_key($old, array_flip($hidden)) : null,
            'new_values' => $new ? array_diff_key($new, array_flip($hidden)) : null,
            'ip_address' => Request::ip(),
        ]);
    }
}
