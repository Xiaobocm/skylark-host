<?php
declare(strict_types=1);

namespace App\Core;

final class Audit
{
    public static function log(
        string $action,
        string $summary,
        mixed $detail = null,
        ?string $actorType = null,
        ?string $actor = null,
        ?string $target = null
    ): void {
        try {
            if ($actorType === null) {
                if (Auth::admin() !== null) {
                    $actorType = 'admin';
                    $actor = Auth::admin()['username'];
                } elseif (Auth::client() !== null) {
                    $actorType = 'client';
                    $actor = Auth::client()['username'];
                } else {
                    $actorType = 'system';
                    $actor = 'system';
                }
            }
            Database::insert('sky_audit_logs', [
                'actor_type' => $actorType,
                'actor' => mb_substr(self::safeUtf8((string) $actor), 0, 64),
                'action' => $action,
                'target' => $target === null ? null : mb_substr($target, 0, 128),
                'summary' => mb_substr(self::safeUtf8($summary), 0, 255),
                'detail' => $detail === null ? null : self::safeUtf8(is_string($detail) ? $detail : json_encode($detail, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)),
                'ip' => client_ip(),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable) {
        }
    }

    private static function safeUtf8(string $value): string
    {
        if ($value === '' || mb_check_encoding($value, 'UTF-8')) {
            return $value;
        }
        $converted = @iconv('GBK', 'UTF-8', $value);
        return $converted !== false ? $converted : mb_scrub($value);
    }
}
