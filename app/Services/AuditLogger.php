<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;

/** Untuk kejadian yang tidak memicu event model: relasi, hapus massal, login. */
class AuditLogger
{
    public static function log(string $event, ?Model $subject, string $label, array $old = [], array $new = [], ?Model $causer = null, string $logName = 'default'): void
    {
        // tidak ada yang berubah, tidak perlu dicatat
        if (($old || $new) && $old == $new) {
            return;
        }

        $logger = activity($logName)
            ->event($event)
            ->withProperties(array_filter(['old' => $old, 'attributes' => $new, 'label' => $label, 'ip' => request()->ip()]));

        if ($subject) {
            $logger->performedOn($subject);
        }
        if ($causer) {
            $logger->causedBy($causer);
        }

        $logger->log($event);
    }
}
