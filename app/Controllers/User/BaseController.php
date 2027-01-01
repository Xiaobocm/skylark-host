<?php
declare(strict_types=1);

namespace App\Controllers\User;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\Hosting;

abstract class BaseController
{
    protected array $hostings = [];
    protected ?array $hosting = null;

    protected function boot(Request $request, bool $requireHosting = true): void
    {
        $client = auth_client();
        $this->hostings = Hosting::forClient((int) $client['id']);
        foreach ($this->hostings as $hosting) {
            $this->hosting = $hosting;
            break;
        }
        $requested = (int) $request->query('hosting', 0);
        if ($requested > 0) {
            $matched = null;
            foreach ($this->hostings as $hosting) {
                if ((int) $hosting['id'] === $requested) {
                    $matched = $hosting;
                    break;
                }
            }
            if ($matched === null) {
                // 请求了不属于当前客户的主机：拒绝而不是静默切换到其他主机
                flash_message('error', '无权访问该主机');
                Response::redirect('/user');
            }
            $this->hosting = $matched;
        }
        if ($this->hosting === null && $requireHosting) {
            flash_message('info', '您还没有可管理的主机，请联系服务商开通');
            Response::redirect('/user');
        }
    }

    protected function render(string $view, array $data, Request $request): void
    {
        $data['userHostings'] = $this->hostings;
        $data['currentHosting'] = $this->hosting;
        $data['activeHostingId'] = $this->hosting['id'] ?? 0;
        View::render($view, $data, 'layouts/user');
    }

    protected function hostingParam(): string
    {
        return $this->hosting ? '?hosting=' . $this->hosting['id'] : '';
    }

    protected function sitePath(): string
    {
        return rtrim((string) $this->server()['site_root'], '/') . '/' . $this->hosting['site_name'];
    }

    protected function server(): array
    {
        $server = \App\Models\Server::find((int) $this->hosting['server_id']);
        if ($server === null) {
            throw new \App\Services\ServiceException('主机所属节点不存在');
        }
        return $server;
    }
}
