<?php
declare(strict_types=1);

namespace app\model;

/**
 * 系统设置（yc_settings）
 *
 * 主键是 setting_key（字符串，非自增），一张 key/value 表。
 */
class Setting extends BaseModel
{
    protected $name = 'settings';

    /** 主键不是 id */
    protected $pk = 'setting_key';

    protected $type = [
        'setting_key' => 'string',
    ];

    /** 取单个设置的原始字符串值；不存在返回 null */
    public static function value(string $key): ?string
    {
        $value = self::where('setting_key', $key)->value('setting_value');

        return $value === null ? null : (string) $value;
    }

    /** 全部设置 → ['key' => 'value', ...] */
    public static function map(): array
    {
        $rows = self::field('setting_key, setting_value')->select()->toArray();
        $map  = [];
        foreach ($rows as $row) {
            $map[(string) $row['setting_key']] = (string) $row['setting_value'];
        }

        return $map;
    }
}
