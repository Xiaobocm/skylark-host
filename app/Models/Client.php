<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Client
{
    public static function find(int $id): ?array
    {
        return Database::first('SELECT * FROM `sky_clients` WHERE `id` = ?', [$id]);
    }

    public static function findByUsername(string $username): ?array
    {
        return Database::first('SELECT * FROM `sky_clients` WHERE `username` = ? LIMIT 1', [$username]);
    }

    public static function create(array $data): int
    {
        $data['created_at'] = $data['updated_at'] = now();
        return Database::insert('sky_clients', $data);
    }

    public static function update(int $id, array $data): void
    {
        $data['updated_at'] = now();
        Database::update('sky_clients', $data, '`id` = ?', [$id]);
    }

    public static function delete(int $id): void
    {
        Database::delete('sky_clients', '`id` = ?', [$id]);
    }

    public static function paginate(string $query, string $status, int $page, int $perPage = 20): array
    {
        $where = [];
        $params = [];
        if ($query !== '') {
            $where[] = '(`username` LIKE ? OR `name` LIKE ? OR `email` LIKE ?)';
            $like = '%' . $query . '%';
            $params = array_merge($params, [$like, $like, $like]);
        }
        if ($status !== '') {
            $where[] = '`status` = ?';
            $params[] = $status === 'active' ? 1 : 0;
        }
        $whereSql = $where === [] ? '1' : implode(' AND ', $where);
        $total = (int) Database::value("SELECT COUNT(*) FROM `sky_clients` WHERE {$whereSql}", $params);
        $pagination = paginate($total, $page, $perPage);
        $rows = Database::all(
            "SELECT c.*,
                (SELECT COUNT(*) FROM `sky_hostings` h WHERE h.`client_id` = c.`id` AND h.`status` <> 'terminated') AS hosting_count
             FROM `sky_clients` c
             WHERE {$whereSql}
             ORDER BY c.`id` DESC
             LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}",
            $params
        );
        return ['rows' => $rows, 'pagination' => $pagination];
    }

    public static function hostingCount(int $id): int
    {
        return (int) Database::value(
            "SELECT COUNT(*) FROM `sky_hostings` WHERE `client_id` = ? AND `status` <> 'terminated'",
            [$id]
        );
    }
}
