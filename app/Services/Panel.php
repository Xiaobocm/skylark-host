<?php
declare(strict_types=1);

namespace App\Services;

final class Panel
{
    public static function make(array $server): BtPanel
    {
        return new BtPanel($server);
    }

    public static function forHosting(array $hosting): BtPanel
    {
        $server = \App\Models\Server::find((int) $hosting['server_id']);
        if ($server === null) {
            throw new ServiceException('主机所属的宝塔节点不存在');
        }
        return new BtPanel($server);
    }
}
