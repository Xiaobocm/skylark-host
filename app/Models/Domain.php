<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Domain
{
    public static function forHosting(int $hostingId): array
    {
        return Database::all('SELECT * FROM `sky_domains` WHERE `hosting_id` = ? ORDER BY `is_primary` DESC, `id` ASC', [$hostingId]);
    }

    public static function findByDomain(string $domain): ?array
    {
        return Database::first('SELECT * FROM `sky_domains` WHERE `domain` = ?', [$domain]);
    }

    public static function add(int $hostingId, string $domain, bool $primary = false): int
    {
        return Database::insert('sky_domains', [
            'hosting_id' => $hostingId,
            'domain' => $domain,
            'is_primary' => $primary ? 1 : 0,
            'created_at' => now(),
        ]);
    }

    public static function remove(int $hostingId, string $domain): void
    {
        Database::delete('sky_domains', '`hosting_id` = ? AND `domain` = ?', [$hostingId, $domain]);
    }

    public static function countForHosting(int $hostingId): int
    {
        return (int) Database::value('SELECT COUNT(*) FROM `sky_domains` WHERE `hosting_id` = ?', [$hostingId]);
    }
}
