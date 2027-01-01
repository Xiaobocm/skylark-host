<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;

final class AuthController
{
    public function showLogin(Request $request): void
    {
        if (Auth::admin() !== null) {
            Response::redirect('/admin');
        }
        if (Auth::client() !== null) {
            Response::redirect('/user');
        }
        $role = $request->query('role', 'client') === 'admin' ? 'admin' : 'client';
        $captcha = null;
        if (setting_bool('login_captcha', false)) {
            $a = random_int(2, 9);
            $b = random_int(1, 9);
            Session::set('_captcha_answer', $a + $b);
            $captcha = $a . ' + ' . $b;
        }
        View::render('auth/login', [
            'pageTitle' => t('common.login'),
            'role' => $role,
            'captcha' => $captcha,
            'bodyClass' => 'auth-body',
        ], 'layouts/blank');
    }

    public function login(Request $request): void
    {
        Csrf::require();
        $role = $request->input('role') === 'admin' ? 'admin' : 'client';
        $username = trim((string) $request->input('username', ''));
        $password = (string) $request->input('password', '');

        $errors = Validator::validate(['username' => $username, 'password' => $password], [
            'username' => 'required|max:128',
            'password' => 'required|min:6|max:128',
        ]);
        if ($errors !== []) {
            Validator::fail($errors, '/login?role=' . $role);
        }

        if (Auth::tooManyAttempts($role, $username)) {
            Session::flash('error', '登录失败次数过多，请 15 分钟后再试');
            Response::redirect('/login?role=' . $role);
        }

        if (setting_bool('login_captcha', false)) {
            $answer = $request->integer('captcha', -999);
            if ($answer !== (int) Session::get('_captcha_answer', -1)) {
                Session::flash('error', '验证码答案不正确');
                Response::redirect('/login?role=' . $role);
            }
            Session::forget('_captcha_answer');
        }

        $result = $role === 'admin'
            ? Auth::attemptAdmin($username, $password)
            : Auth::attemptClient($username, $password);

        if ($result !== true) {
            Session::flash('error', (string) $result);
            Response::redirect('/login?role=' . $role);
        }

        $intendedKey = $role === 'admin' ? '_intended_admin' : '_intended_client';
        $intended = (string) Session::get($intendedKey, '');
        Session::forget($intendedKey);
        if ($intended !== '' && str_starts_with($intended, '/') && !str_starts_with($intended, '//')
            && !str_contains($intended, '\\') && !preg_match('/[\x00-\x1F]/', $intended)) {
            Response::redirect($intended);
        }
        Response::redirect($role === 'admin' ? '/admin' : '/user');
    }

    public function logout(Request $request): void
    {
        Csrf::require();
        Auth::logoutAdmin();
        Auth::logoutClient();
        Session::regenerate();
        Session::flash('success', '已安全退出登录');
        Response::redirect('/login');
    }
}
