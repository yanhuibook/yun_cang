<?php
declare(strict_types=1);

namespace app\exception;

use app\support\ApiCode;
use RuntimeException;
use Throwable;

/**
 * 业务异常：携带业务码 + HTTP 状态码 + 文案，由 Handler 统一渲染成 JSON。
 *
 * 用法：throw new ApiException(ApiCode::PARAM_REQUIRED, '商品名称必填');
 *      throw new ApiException(ApiCode::AUTH_FORBIDDEN);
 *      throw ApiException::notFound('商品不存在');
 */
class ApiException extends RuntimeException
{
    private int $apiCode;

    private int $httpStatus;

    public function __construct(int $code, string $message = '', ?int $httpStatus = null, ?Throwable $previous = null)
    {
        $this->apiCode   = $code;
        $this->httpStatus = $httpStatus ?? ApiCode::httpStatus($code);

        parent::__construct(ApiCode::message($code, $message), $code, $previous);
    }

    /** 业务码（响应体的 code 字段） */
    public function getApiCode(): int
    {
        return $this->apiCode;
    }

    /** HTTP 状态码（响应头） */
    public function getHttpStatus(): int
    {
        return $this->httpStatus;
    }

    /** 参数错误（HTTP 422） */
    public static function param(string $message = '', int $code = ApiCode::PARAM_INVALID): self
    {
        return new self($code, $message);
    }

    /** 未登录（HTTP 401） */
    public static function unauthorized(string $message = ''): self
    {
        return new self(ApiCode::AUTH_REQUIRED, $message);
    }

    /** 无权限（HTTP 403） */
    public static function forbidden(string $message = ''): self
    {
        return new self(ApiCode::AUTH_FORBIDDEN, $message);
    }

    /** 资源不存在（HTTP 404） */
    public static function notFound(string $message = ''): self
    {
        return new self(ApiCode::RESOURCE_MISSING, $message);
    }

    /** 业务规则不满足（HTTP 400） */
    public static function business(string $message = '', int $code = ApiCode::BUSINESS_INVALID): self
    {
        return new self($code, $message);
    }
}
