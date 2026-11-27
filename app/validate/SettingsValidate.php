<?php
declare(strict_types=1);

namespace app\validate;

use app\exception\ApiException;
use app\model\Category;
use app\service\SettingsService;

/**
 * 系统设置入参校验（迁移自 SettingsService::validate()，文案逐字保持一致）。
 *
 * 与商品校验不同，设置是「部分更新」语义：只有请求里出现的 key 才校验，
 * 而且一次请求可以报多个错（控制器用 implode('；') 拼成一条 message）。
 */
class SettingsValidate extends BaseValidate
{
    /**
     * 收集全部错误（顺序与改造前一致），空数组表示校验通过。
     *
     * @return list<string>
     */
    public function errors(array $input): array
    {
        $errors = [];

        if (isset($input['platform_name'])) {
            $name = $this->text($input['platform_name']);
            if ($name === '' || mb_strlen($name) > 100) {
                $errors[] = '平台名称长度需为 1-100 字符';
            }
        }

        if (isset($input['default_warning_threshold'])) {
            $v = $this->intValue($input['default_warning_threshold']);
            if ($v < 0 || $v > 100000) {
                $errors[] = '默认预警阈值需为 0-100000';
            }
        }

        if (isset($input['operation_log_retention_days'])) {
            $v = $this->intValue($input['operation_log_retention_days']);
            if ($v < 1 || $v > 3650) {
                $errors[] = '日志保留天数需为 1-3650';
            }
        }

        if (isset($input['default_category_id'])) {
            $v = $this->intValue($input['default_category_id']);
            if ($v <= 0 || !Category::existsById($v)) {
                $errors[] = '默认分类无效';
            }
        }

        if (isset($input['low_stock_email_recipients'])) {
            $raw = $this->text($input['low_stock_email_recipients']);
            if ($raw !== '') {
                foreach (explode(',', $raw) as $email) {
                    if (!filter_var(trim($email), FILTER_VALIDATE_EMAIL)) {
                        $errors[] = '收件人邮箱格式无效：' . trim($email);
                        break;
                    }
                }
            }
        }

        if (isset($input['low_stock_email_send_time'])) {
            $t = (string) $input['low_stock_email_send_time'];
            if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t) !== 1) {
                $errors[] = '发送时间需为 HH:mm 格式';
            }
        }

        return $errors;
    }

    /**
     * 有错即抛 ApiException：文案为多条错误用「；」拼接（与改造前一致，HTTP 422）。
     */
    public function validateOrFail(array $input): void
    {
        $errors = $this->errors($input);
        if ($errors !== []) {
            throw new ApiException(422, implode('；', $errors), 422);
        }
    }
}
