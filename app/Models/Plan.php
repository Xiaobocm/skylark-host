<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Plan
{
    public static function all(): array
    {
        return Database::all('SELECT p.*, s.`name` AS server_name FROM `sky_plans` p LEFT JOIN `sky_servers` s ON s.`id` = p.`server_id` ORDER BY p.`sort` ASC, p.`id` ASC');
    }

    public static function active(): array
    {
        return Database::all('SELECT p.*, s.`name` AS server_name FROM `sky_plans` p LEFT JOIN `sky_servers` s ON s.`id` = p.`server_id` WHERE p.`status` = 1 ORDER BY p.`sort` ASC, p.`id` ASC');
    }

    public static function find(int $id): ?array
    {
        return Database::first('SELECT * FROM `sky_plans` WHERE `id` = ?', [$id]);
    }

    public static function create(array $data): int
    {
        $data['created_at'] = $data['updated_at'] = now();
        return Database::insert('sky_plans', $data);
    }

    public static function update(int $id, array $data): void
    {
        $data['updated_at'] = now();
        Database::update('sky_plans', $data, '`id` = ?', [$id]);
    }

    public static function delete(int $id): void
    {
        Database::delete('sky_plans', '`id` = ?', [$id]);
    }

    public static function hostingCount(int $id): int
    {
        return (int) Database::value(
            "SELECT COUNT(*) FROM `sky_hostings` WHERE `plan_id` = ? AND `status` <> 'terminated'",
            [$id]
        );
    }
}
