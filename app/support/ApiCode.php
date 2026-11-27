<?php
declare(strict_types=1);

namespace app\support;

/**
 * 统一错误码与中文文案。
 *
 * 分段约定（新增错误码必须落在对应段内，不要复用旧号）：
 *   0      成功
 *   1xxx   参数错误：入参缺失、格式非法、重复、引用的数据不存在
 *   2xxx   认证与授权：未登录、密码错误、CSRF、无权限、频率限制
 *   3xxx   业务规则：状态不允许、库存不足、资源不存在
 *
 * 历史兼容：S2 之前的控制器把 HTTP 状态码直接当业务码用（401/404/419/422），
 * 为保持前端 `api.js` 的 `res.status` + `message` 契约不变，这些旧取值继续原样使用；
 * 新写代码优先用下列常量。
 */
final class ApiCode
{
    /** 成功 */
    public const SUCCESS = 0;

    // —— 1xxx 参数错误 ——
    public const PARAM_INVALID     = 1000;
    public const PARAM_REQUIRED    = 1001;
    public const PARAM_FORMAT      = 1002;
    public const PARAM_DUPLICATE   = 1003;
    public const PARAM_NOT_EXISTS  = 1004;

    // —— 2xxx 认证与授权 ——
    public const AUTH_REQUIRED     = 2000;
    public const AUTH_FAILED       = 2001;
    public const AUTH_CSRF_FAILED  = 2002;
    public const AUTH_TOO_MANY     = 2003;
    public const AUTH_FORBIDDEN    = 2004;

    // —— 3xxx 业务规则 ——
    public const BUSINESS_INVALID  = 3000;
    public const RESOURCE_MISSING  = 3001;

    /** 业务码 → 中文文案（fail()/ApiException 未显式给文案时取这里） */
    private const MESSAGES = [
        self::SUCCESS           => '成功',
        self::PARAM_INVALID     => '参数不合法',
        self::PARAM_REQUIRED    => '缺少必填参数',
        self::PARAM_FORMAT      => '参数格式不正确',
        self::PARAM_DUPLICATE   => '数据已存在',
        self::PARAM_NOT_EXISTS  => '引用的数据不存在',
        self::AUTH_REQUIRED     => '未登录或会话已过期',
        self::AUTH_FAILED       => '用户名或密码错误',
        self::AUTH_CSRF_FAILED  => 'CSRF 校验失败',
        self::AUTH_TOO_MANY     => '尝试过于频繁，请稍后再试',
        self::AUTH_FORBIDDEN    => '没有操作权限',
        self::BUSINESS_INVALID  => '业务规则不允许该操作',
        self::RESOURCE_MISSING  => '资源不存在',
    ];

    /** 分段默认 HTTP 状态码（个别码在 HTTP_STATUS_OVERRIDES 里覆盖） */
    private const HTTP_STATUS_OVERRIDES = [
        self::AUTH_REQUIRED    => 401,
        self::AUTH_FAILED      => 401,
        self::AUTH_CSRF_FAILED => 419,
        self::AUTH_TOO_MANY    => 429,
        self::AUTH_FORBIDDEN   => 403,
        self::RESOURCE_MISSING => 404,
    ];

    /**
     * 取错误码对应的中文文案；未登记的码返回 $fallback（为空时给通用文案）。
     */
    public static function message(int $code, string $fallback = ''): string
    {
        if ($fallback !== '') {
            return $fallback;
        }
        return self::MESSAGES[$code] ?? '请求失败';
    }

    /**
     * 取错误码对应的 HTTP 状态码。
     *
     * 兼容旧约定：4xx/5xx 直接视为 HTTP 状态码原样返回（S2 前的老响应形如 code=422）。
     */
    public static function httpStatus(int $code): int
    {
        if ($code === self::SUCCESS) {
            return 200;
        }
        if (isset(self::HTTP_STATUS_OVERRIDES[$code])) {
            return self::HTTP_STATUS_OVERRIDES[$code];
        }
        if ($code >= 400 && $code <= 599) {
            // 历史用法：业务码即 HTTP 状态码
            return $code;
        }
        if ($code >= 1000 && $code <= 1999) {
            return 422;
        }
        if ($code >= 2000 && $code <= 2999) {
            return 401;
        }
        if ($code >= 3000 && $code <= 3999) {
            return 400;
        }
        return 400;
    }

    /**
     * 是否为已登记的业务码（供测试与诊断使用）。
     */
    public static function isKnown(int $code): bool
    {
        return $code === self::SUCCESS || isset(self::MESSAGES[$code]);
    }
}
