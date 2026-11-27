<?php
declare(strict_types=1);

namespace app\controller\api;

use app\BaseController;
use app\model\Admin;
use think\facade\Session;
use think\Request;
use think\Response;

/**
 * 认证接口（登录 / 退出 / 当前身份 / CSRF 令牌）。
 *
 * 注意：登录与会话生命周期本身就是本控制器的职责，所以这里保留 Session 读写；
 * 其余控制器只通过 BaseController::currentAdminId() 读上下文。
 */
class Auth extends BaseController
{
    public function login(Request $request): Response
    {
        $username = trim((string) $request->post('username', ''));
        $password = (string) $request->post('password', '');

        if ($username === '' || $password === '') {
            return $this->fail(422, '用户名或密码错误');
        }

        // 基础登录节流：同一会话 5 分钟内最多 5 次失败
        $attempts = (int) Session::get('login_attempts', 0);
        $firstAt = (int) Session::get('login_first_at', 0);
        if ($attempts >= 5 && (time() - $firstAt) < 300) {
            return $this->fail(429, '尝试过于频繁，请稍后再试');
        }
        if ($firstAt > 0 && (time() - $firstAt) >= 300) {
            Session::set('login_attempts', 0);
            Session::set('login_first_at', time());
            $attempts = 0;
        }

        // 走模型查询：已软删除的管理员查不到，等价于不能登录
        $admin = Admin::findByUsername($username);
        if (!$admin || !password_verify($password, (string) $admin->getAttr('password_hash'))) {
            if ($attempts === 0) {
                Session::set('login_first_at', time());
            }
            Session::set('login_attempts', $attempts + 1);

            return $this->fail(401, '用户名或密码错误');
        }

        // 登录成功：轮换会话 ID，重新写入身份与 CSRF 令牌
        Session::regenerate();
        Session::set('admin_id', (int) $admin->getAttr('id'));
        Session::set('admin_username', (string) $admin->getAttr('username'));
        Session::set('login_attempts', 0);
        Session::set('login_first_at', 0);
        $csrf = bin2hex(random_bytes(32));
        Session::set('csrf_token', $csrf);

        return $this->success([
            'admin'      => [
                'id'       => (int) $admin->getAttr('id'),
                'username' => (string) $admin->getAttr('username'),
            ],
            'csrf_token' => $csrf,
        ]);
    }

    public function logout(Request $request): Response
    {
        Session::clear();
        Session::destroy();

        return $this->success(null, '已退出登录');
    }

    /**
     * 当前登录身份。
     *
     * @auth false 已登录即可读取自己的信息，不要求权限节点
     *             （否则新账号连自己的用户名都拿不到，前端无法初始化）
     */
    public function me(Request $request): Response
    {
        $adminId = $this->currentAdminId();
        if ($adminId <= 0) {
            return $this->fail(401, '未登录');
        }

        return $this->success([
            'admin'      => [
                'id'       => $adminId,
                'username' => $this->currentAdminName(),
            ],
            'csrf_token' => Session::get('csrf_token'),
        ]);
    }

    public function csrf(Request $request): Response
    {
        $token = (string) Session::get('csrf_token', '');
        if ($token === '') {
            $token = bin2hex(random_bytes(32));
            Session::set('csrf_token', $token);
        }

        return $this->success(['csrf_token' => $token]);
    }
}
