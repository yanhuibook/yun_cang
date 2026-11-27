<?php
declare(strict_types=1);

namespace app\middleware;

use app\service\PermissionService;
use app\support\RuleNode;
use Closure;
use think\facade\Session;
use think\Request;
use think\Response;

/**
 * 后台接口鉴权中间件。
 *
 * 顺序：未登录(401) → 写操作 CSRF(419) → 权限节点(403)
 *
 * 权限判定见 app\service\PermissionService：
 *   超管（角色 code=super）直接放行；其它角色必须在 yc_role_rule 里被授权到该节点。
 * 不需要权限的接口在控制器方法上用 @auth false 标注（例如「当前登录信息」）。
 *
 * 注意：中间件返回的是协议响应（401/419/403），这类响应保持裸 json()，
 * 不用 BaseController::fail()（中间件没有控制器上下文）。
 */
class AdminAuth
{
    public function __construct(private PermissionService $permission)
    {
    }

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

        // 权限节点校验
        $controller = (string) $request->controller();
        $action     = (string) $request->action();

        if ($controller !== '' && $action !== '' && !RuleNode::isExempt($controller, $action)) {
            $node = RuleNode::node($controller, $action);
            if (!$this->permission->can($adminId, $node)) {
                return json(['code' => 403, 'message' => '没有操作权限'], 403);
            }
        }

        return $next($request);
    }
}
