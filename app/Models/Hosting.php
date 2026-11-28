<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Hosting
{
    public static function find(int $id): ?array
    {
        return Database::first('SELECT * FROM `sky_hostings` WHERE `id` = ?', [$id]);
    }

    public static function findDetail(int $id): ?array
    {
        return Database::first(
            'SELECT h.*, s.`name` AS server_name, s.`host` AS server_host, s.`port` AS server_port,
                    s.`secure` AS server_secure, s.`code` AS server_code, s.`site_root`, s.`ftp_host`,
                    c.`username` AS client_username, c.`name` AS client_name, c.`email` AS client_email,
                    p.`name` AS plan_name
             FROM `sky_hostings` h
             LEFT JOIN `sky_servers` s ON s.`id` = h.`server_id`
             LEFT JOIN `sky_clients` c ON c.`id` = h.`client_id`
             LEFT JOIN `sky_plans` p ON p.`id` = h.`plan_id`
             WHERE h.`id` = ?',
            [$id]
        );
    }

    public static function findByUsername(string $username): ?array
    {
        return Database::first('SELECT * FROM `sky_hostings` WHERE `username` = ? LIMIT 1', [$username]);
    }

    public static function findBySiteName(string $siteName): ?array
    {
        return Database::first('SELECT * FROM `sky_hostings` WHERE `site_name` = ? LIMIT 1', [$siteName]);
    }

    public static function create(array $data): int
    {
        $data['created_at'] = $data['updated_at'] = now();
        return Database::insert('sky_hostings', $data);
    }

    public static function update(int $id, array $data): void
    {
        $data['updated_at'] = now();
        Database::update('sky_hostings', $data, '`id` = ?', [$id]);
    }

    public static function delete(int $id): void
    {
        Database::delete('sky_hostings', '`id` = ?', [$id]);
    }

    public static function paginate(array $filters, int $page, int $perPage = 20): array
    {
        $where = ["h.`status` <> 'terminated'"];
        $params = [];
        if (!empty($filters['q'])) {
            $where[] = '(h.`username` LIKE ? OR h.`site_name` LIKE ? OR h.`primary_domain` LIKE ?)';
            $like = '%' . $filters['q'] . '%';
            $params = array_merge($params, [$like, $like, $like]);
        }
        if (!empty($filters['status'])) {
            $where[] = 'h.`status` = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['server_id'])) {
            $where[] = 'h.`server_id` = ?';
            $params[] = (int) $filters['server_id'];
        }
        if (!empty($filters['client_id'])) {
            $where[] = 'h.`client_id` = ?';
            $params[] = (int) $filters['client_id'];
        }
        if (!empty($filters['expiring'])) {
            $where[] = 'h.`expiry_date` IS NOT NULL AND h.`expiry_date` >= ? AND h.`expiry_date` <= ?';
            $params[] = date('Y-m-d');
            $params[] = date('Y-m-d', strtotime('+' . (int) $filters['expiring'] . ' days'));
        }
        $whereSql = implode(' AND ', $where);
        $total = (int) Database::value("SELECT COUNT(*) FROM `sky_hostings` h WHERE {$whereSql}", $params);
        $pagination = paginate($total, $page, $perPage);
        $rows = Database::all(
            "SELECT h.*, s.`name` AS server_name, c.`username` AS client_username, c.`name` AS client_name
             FROM `sky_hostings` h
             LEFT JOIN `sky_servers` s ON s.`id` = h.`server_id`
             LEFT JOIN `sky_clients` c ON c.`id` = h.`client_id`
             WHERE {$whereSql}
             ORDER BY h.`id` DESC
             LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}",
            $params
        );
        return ['rows' => $rows, 'pagination' => $pagination];
    }

    public static function forClient(int $clientId): array
    {
        return Database::all(
            "SELECT h.*, s.`name` AS server_name, s.`host` AS server_host, s.`ftp_host`,
                    p.`name` AS plan_name
             FROM `sky_hostings` h
             LEFT JOIN `sky_servers` s ON s.`id` = h.`server_id`
             LEFT JOIN `sky_plans` p ON p.`id` = h.`plan_id`
             WHERE h.`client_id` = ? AND h.`status` <> 'terminated'
             ORDER BY h.`id` ASC",
            [$clientId]
        );
    }

    public static function firstForClient(int $clientId): ?array
    {
        return Database::first(
            "SELECT h.*, s.`name` AS server_name, s.`host` AS server_host, s.`ftp_host`
             FROM `sky_hostings` h
             LEFT JOIN `sky_servers` s ON s.`id` = h.`server_id`
             WHERE h.`client_id` = ? AND h.`status` <> 'terminated'
             ORDER BY h.`id` ASC LIMIT 1",
            [$clientId]
        );
    }

    public static function ownership(int $hostingId, int $clientId): ?array
    {
        return Database::first(
            "SELECT h.*, s.`name` AS server_name, s.`host` AS server_host, s.`ftp_host`, s.`secure` AS server_secure, s.`port` AS server_port
             FROM `sky_hostings` h
             LEFT JOIN `sky_servers` s ON s.`id` = h.`server_id`
             WHERE h.`id` = ? AND h.`client_id` = ? AND h.`status` <> 'terminated'",
            [$hostingId, $clientId]
        );
    }

    public static function counts(): array
    {
        $rows = Database::all(
            "SELECT `status`, COUNT(*) AS total FROM `sky_hostings` WHERE `status` <> 'terminated' GROUP BY `status`"
        );
        $counts = ['active' => 0, 'suspended' => 0, 'expired' => 0, 'pending' => 0, 'terminated' => 0];
        foreach ($rows as $row) {
            $counts[$row['status']] = (int) $row['total'];
        }
        $counts['all'] = array_sum($counts);
        return $counts;
    }

    public static function expiringSoon(int $days = 7, int $limit = 8): array
    {
        return Database::all(
            "SELECT h.*, s.`name` AS server_name, c.`username` AS client_username
             FROM `sky_hostings` h
             LEFT JOIN `sky_servers` s ON s.`id` = h.`server_id`
             LEFT JOIN `sky_clients` c ON c.`id` = h.`client_id`
             WHERE h.`status` IN ('active', 'suspended') AND h.`expiry_date` IS NOT NULL
               AND h.`expiry_date` >= ? AND h.`expiry_date` <= ?
             ORDER BY h.`expiry_date` ASC LIMIT {$limit}",
            [date('Y-m-d'), date('Y-m-d', strtotime('+' . $days . ' days'))]
        );
    }
}
