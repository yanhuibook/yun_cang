<?php
namespace app\controller\api;

use think\facade\Db;
use think\facade\Session;
use think\Request;
use think\Response;

class Auth
{
    public function login(Request $request): Response
    {
        $username = trim((string) $request->post('username', ''));
        $password = (string) $request->post('password', '');

        if ($username === '' || $password === '') {
            return json(['code' => 422, 'message' => '用户名或密码错误'], 422);
        }

        // 基础登录节流：同一会话 5 分钟内最多 5 次失败
        $attempts = (int) Session::get('login_attempts', 0);
        $firstAt = (int) Session::get('login_first_at', 0);
        if ($attempts >= 5 && (time() - $firstAt) < 300) {
            return json(['code' => 429, 'message' => '尝试过于频繁，请稍后再试'], 429);
        }
        if ($firstAt > 0 && (time() - $firstAt) >= 300) {
            Session::set('login_attempts', 0);
            Session::set('login_first_at', time());
            $attempts = 0;
        }

        $admin = Db::name('admins')->where('username', $username)->find();
        if (!$admin || !password_verify($password, $admin['password_hash'])) {
            if ($attempts === 0) {
                Session::set('login_first_at', time());
            }
            Session::set('login_attempts', $attempts + 1);
            return json(['code' => 401, 'message' => '用户名或密码错误'], 401);
        }

        // 登录成功：轮换会话 ID，重新写入身份与 CSRF 令牌
        Session::regenerate();
        Session::set('admin_id', (int) $admin['id']);
        Session::set('admin_username', $admin['username']);
        Session::set('login_attempts', 0);
        Session::set('login_first_at', 0);
        $csrf = bin2hex(random_bytes(32));
        Session::set('csrf_token', $csrf);

        return json([
            'code' => 0,
            'data' => [
                'admin' => ['id' => (int) $admin['id'], 'username' => $admin['username']],
                'csrf_token' => $csrf,
            ],
        ]);
    }

    public function logout(Request $request): Response
    {
        Session::clear();
        Session::destroy();
        return json(['code' => 0, 'message' => '已退出登录']);
    }

    public function me(Request $request): Response
    {
        $adminId = (int) Session::get('admin_id', 0);
        if ($adminId <= 0) {
            return json(['code' => 401, 'message' => '未登录'], 401);
        }

        return json([
            'code' => 0,
            'data' => [
                'admin' => [
                    'id' => $adminId,
                    'username' => Session::get('admin_username'),
                ],
                'csrf_token' => Session::get('csrf_token'),
            ],
        ]);
    }

    public function csrf(Request $request): Response
    {
        $token = (string) Session::get('csrf_token', '');
        if ($token === '') {
            $token = bin2hex(random_bytes(32));
            Session::set('csrf_token', $token);
        }

        return json(['code' => 0, 'data' => ['csrf_token' => $token]]);
    }
}
