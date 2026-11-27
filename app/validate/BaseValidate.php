<?php
declare(strict_types=1);

namespace app\validate;

use app\exception\ApiException;

/**
 * 校验器基类。
 *
 * 约定：
 *   1. 校验失败统一抛 ApiException（HTTP 422 + body.code 422），
 *      与 S2 之前控制器直接 `json(['code'=>422,...], 422)` 的契约一致
 *   2. 文案由各校验器写死，不许在校验器里拼业务上下文（保持文案唯一来源）
 *   3. 校验器可以查库（唯一性、引用存在性），但只读、不写
 */
abstract class BaseValidate
{
    /** 校验失败：HTTP 422 + code 422（历史约定，前端按 res.status 判错） */
    protected function fail(string $message): void
    {
        throw new ApiException(422, $message, 422);
    }

    /** 取字符串并去首尾空白 */
    protected function text($value): string
    {
        if (is_array($value) || is_object($value)) {
            return '';
        }

        return trim((string) $value);
    }

    /** 取整数（非数字按 0 处理，与 (int) 强转一致） */
    protected function intValue($value): int
    {
        if (is_array($value) || is_object($value)) {
            return 0;
        }

        return (int) $value;
    }

    /** 取浮点数 */
    protected function floatValue($value): float
    {
        if (is_array($value) || is_object($value)) {
            return 0.0;
        }

        return (float) $value;
    }

    /** 必填文本：去空白后为空即失败 */
    protected function requireText($value, string $message): string
    {
        $text = $this->text($value);
        if ($text === '') {
            $this->fail($message);
        }

        return $text;
    }

    /** 枚举值校验 */
    protected function requireInList(string $value, array $allowed, string $message): string
    {
        if (!in_array($value, $allowed, true)) {
            $this->fail($message);
        }

        return $value;
    }

    /** 非负整数 */
    protected function requireNonNegativeInt($value, string $message): int
    {
        $int = $this->intValue($value);
        if ($int < 0) {
            $this->fail($message);
        }

        return $int;
    }

    /** 非负浮点数 */
    protected function requireNonNegativeFloat($value, string $message): float
    {
        $float = $this->floatValue($value);
        if ($float < 0) {
            $this->fail($message);
        }

        return $float;
    }
}
