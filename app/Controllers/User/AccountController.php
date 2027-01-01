<?php
declare(strict_types=1);

namespace App\Controllers\User;

use App\Core\Audit;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\Client;
use Throwable;

final class AccountController extends BaseController
{
    public function index(Request $request): void
    {
        $this->boot($request, false);
        $this->render('user/account', [
            'pageTitle' => '账户设置',
            'activeNav' => 'account',
        ], $request);
    }

    public function profile(Request $request): void
    {
        Csrf::require();
        $client = auth_client();
        $name = trim((string) $request->input('name', ''));
        $email = trim((string) $request->input('email', ''));
        $phone = trim((string) $request->input('phone', ''));
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            flash_message('error', '邮箱格式不正确');
            Response::redirect('/user/account');
        }
        try {
            Client::update((int) $client['id'], [
                'name' => mb_substr($name, 0, 64),
                'email' => mb_substr($email, 0, 128),
                'phone' => mb_substr($phone, 0, 32),
            ]);
            Audit::log('account.profile', '更新个人资料');
            flash_message('success', '个人资料已更新');
        } catch (Throwable $e) {
            flash_message('error', '更新失败：' . $e->getMessage());
        }
        Response::redirect('/user/account');
    }

    public function password(Request $request): void
    {
        Csrf::require();
        $client = auth_client();
        $current = (string) $request->input('current_password', '');
        $new = (string) $request->input('new_password', '');
        $confirm = (string) $request->input('confirm_password', '');
        if (!password_verify($current, $client['password_hash'])) {
            flash_message('error', '当前密码不正确');
            Response::redirect('/user/account');
        }
        if (mb_strlen($new) < 6 || mb_strlen($new) > 128) {
            flash_message('error', '新密码长度需为 6-128 位');
            Response::redirect('/user/account');
        }
        if ($new !== $confirm) {
            flash_message('error', '两次输入的新密码不一致');
            Response::redirect('/user/account');
        }
        Client::update((int) $client['id'], ['password_hash' => password_hash($new, PASSWORD_DEFAULT)]);
        Audit::log('account.password', '修改登录密码');
        Session::regenerate();
        flash_message('success', '登录密码已更新');
        Response::redirect('/user/account');
    }
}
