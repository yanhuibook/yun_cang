<?php
declare(strict_types=1);

namespace app\exception;

use app\support\ApiCode;
use Error;
use think\exception\Handle;
use think\exception\HttpException;
use think\exception\HttpResponseException;
use think\exception\ValidateException;
use think\Request;
use think\Response;
use Throwable;

/**
 * 全局异常处理器。
 *
 * 职责：
 *   1. ApiException / ValidateException → 统一 JSON {code, message}
 *   2. 以 api/ 开头的请求（或显式要求 JSON 的请求）发生任何异常一律返回 JSON，
 *      不再落到 HTML 错误页（前端 api.js 对每个响应都直接 res.json()）
 *   3. 未匹配的 API 路径（url_route_must=false 时会落到默认控制器解析并抛
 *      Class not found）统一成 404 JSON，而不是 500 HTML
 *   4. 非 API 请求（站点页、后台入口）仍交给父类渲染 HTML
 *
 * 注册位置：config/app.php 的 exception_handle（该文件由模型生成，S5 并入骨架）。
 */
class Handler extends Handle
{
    /** HTTP 状态码 → 标准中文文案（HttpException 无自有文案时使用） */
    private const STATUS_MESSAGES = [
        400 => '请求不合法',
        401 => '未登录或会话已过期',
        403 => '没有操作权限',
        404 => '接口不存在',
        405 => '请求方法不被允许',
        419 => 'CSRF 校验失败',
        429 => '尝试过于频繁，请稍后再试',
    ];

    public function render(Request $request, Throwable $e): Response
    {
        // 控制器里手动抛出的 HttpResponseException 直接原样返回
        if ($e instanceof HttpResponseException) {
            return $e->getResponse();
        }

        if ($e instanceof ApiException) {
            return $this->jsonResponse($e->getHttpStatus(), $e->getApiCode(), $e->getMessage());
        }

        if ($this->isApiRequest($request)) {
            return $this->renderApiException($e);
        }

        return parent::render($request, $e);
    }

    /**
     * API 请求的异常 → JSON。顺序很重要：先认验证异常，再认 HTTP 异常，
     * 最后才把「类/方法不存在」归为 404，其余一律 500。
     */
    private function renderApiException(Throwable $e): Response
    {
        if ($e instanceof ValidateException) {
            $error   = $e->getError();
            $message = is_array($error) ? (string) reset($error) : (string) $error;

            // 沿用历史约定：校验失败 body.code = 422，HTTP 也是 422
            return $this->jsonResponse(422, 422, $message !== '' ? $message : '参数校验失败');
        }

        if ($e instanceof HttpException) {
            $status = $e->getStatusCode();

            return $this->jsonResponse($status, $status, $this->httpExceptionMessage($e, $status));
        }

        if ($this->isMissingHandler($e)) {
            return $this->jsonResponse(404, 404, self::STATUS_MESSAGES[404]);
        }

        return $this->jsonResponse(500, 500, $this->serverErrorMessage($e));
    }

    /** 请求是否走 API 契约（必须拿到 JSON） */
    private function isApiRequest(Request $request): bool
    {
        $pathinfo = ltrim($request->pathinfo(), '/');
        if ($pathinfo === 'api' || str_starts_with($pathinfo, 'api/')) {
            return true;
        }
        if ($request->isJson()) {
            return true;
        }

        return str_contains(strtolower((string) $request->header('accept', '')), 'application/json');
    }

    /**
     * 是否属于「路由/控制器/方法不存在」。
     *
     * api/admin 分组开启了 completeMatch，未匹配的路径不会抛 RouteNotFoundException，
     * 而是回落到默认控制器解析，PHP 抛 Class "app\controller\..." not found（500 HTML）。
     */
    private function isMissingHandler(Throwable $e): bool
    {
        if ($e instanceof Error || $e instanceof \ReflectionException) {
            if (preg_match('/Class .*(not found|does not exist)/i', $e->getMessage()) === 1) {
                return true;
            }
        }

        return preg_match('/(controller|action)\s+not\s+exist/i', $e->getMessage()) === 1;
    }

    private function httpExceptionMessage(HttpException $e, int $status): string
    {
        // 标准状态码一律用我们自己的文案，不把框架内部提示（controller not exists:...）透给前端
        if (isset(self::STATUS_MESSAGES[$status])) {
            return self::STATUS_MESSAGES[$status];
        }

        $message = trim($e->getMessage());

        return $message !== '' && $message !== 'Route Not Found' ? $message : '请求失败';
    }

    /** 5xx 文案：调试模式回显真实异常，生产环境只给通用文案（避免泄露堆栈与 SQL） */
    private function serverErrorMessage(Throwable $e): string
    {
        if ($this->app->isDebug()) {
            return $e->getMessage() !== '' ? $e->getMessage() : '服务器内部错误';
        }

        $configured = (string) $this->app->config->get('app.error_message', '');

        return $configured !== '' ? $configured : '服务器内部错误';
    }

    private function jsonResponse(int $httpStatus, int $code, string $message): Response
    {
        // think\Response 的 Json 驱动默认就是 JSON_UNESCAPED_UNICODE，无需再传 encode flags
        return json(['code' => $code, 'message' => ApiCode::message($code, $message)], $httpStatus);
    }
}
