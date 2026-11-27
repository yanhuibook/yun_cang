<?php
namespace app\middleware;

use Closure;
use think\facade\Session;
use think\Request;
use think\Response;

class AdminAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $adminId = (int) Session::get('admin_id', 0);
        if ($adminId <= 0) {
            return json(['code' => 401, 'message' => '未登录或会话已过期'], 401);
        }

        // 写操作 CSRF 校验
        if (in_array($request->method(), ['POST', 'PUT', 'DELETE', 'PATCH'], true)) {
            $token = (string) $request->header('X-CSRF-Token', '');
            $sessionToken = (string) Session::get('csrf_token', '');
            if ($token === '' || $sessionToken === '' || !hash_equals($sessionToken, $token)) {
                return json(['code' => 419, 'message' => 'CSRF 校验失败'], 419);
            }
        }

        return $next($request);
    }
}