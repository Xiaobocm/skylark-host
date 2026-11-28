<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Server
{
    public static function all(): array
    {
        return Database::all('SELECT * FROM `sky_servers` ORDER BY `id` ASC');
    }

    public static function active(): array
    {
        return Database::all("SELECT * FROM `sky_servers` WHERE `status` = 'active' ORDER BY `id` ASC");
    }

    public static function find(int $id): ?array
    {
        return Database::first('SELECT * FROM `sky_servers` WHERE `id` = ?', [$id]);
    }

    public static function findByCode(string $code): ?array
    {
        return Database::first('SELECT * FROM `sky_servers` WHERE `code` = ? LIMIT 1', [$code]);
    }

    public static function create(array $data): int
    {
        $data['created_at'] = $data['updated_at'] = now();
        return Database::insert('sky_servers', $data);
    }

    public static function update(int $id, array $data): void
    {
        $data['updated_at'] = now();
        Database::update('sky_servers', $data, '`id` = ?', [$id]);
    }

    public static function delete(int $id): void
    {
        Database::delete('sky_servers', '`id` = ?', [$id]);
    }

    public static function baseUrl(array $server): string
    {
        $scheme = ((int) $server['secure'] === 1) ? 'https' : 'http';
        return $scheme . '://' . $server['host'] . ':' . $server['port'];
    }

    public static function withStats(): array
    {
        return Database::all(
            "SELECT s.*,
                (SELECT COUNT(*) FROM `sky_hostings` h WHERE h.`server_id` = s.`id` AND h.`status` <> 'terminated') AS hosting_count,
                (SELECT COUNT(*) FROM `sky_hostings` h WHERE h.`server_id` = s.`id` AND h.`status` = 'active') AS active_count
             FROM `sky_servers` s ORDER BY s.`id` ASC"
        );
    }

    public static function hostingCount(int $id): int
    {
        return (int) Database::value(
            "SELECT COUNT(*) FROM `sky_hostings` WHERE `server_id` = ? AND `status` <> 'terminated'",
            [$id]
        );
    }
}
