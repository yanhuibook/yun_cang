<?php
namespace app\service;

use think\facade\Db;

class SettingsService
{
    public const DEFAULTS = [
        'platform_name' => '云仓商品库存管理平台',
        'default_warning_threshold' => 10,
        'notification_enabled' => false,
        'default_category_id' => null,
        'operation_log_retention_days' => 90,
        'low_stock_email_enabled' => false,
        'low_stock_email_recipients' => '',
        'low_stock_email_send_time' => '09:00',
    ];

    public static function allWithDefaults(): array
    {
        $rows = Db::name('settings')->select()->toArray();
        $map = [];
        foreach ($rows as $row) {
            $map[$row['setting_key']] = $row['setting_value'];
        }
        $defaultCategoryId = self::defaultCategoryId();
        $defaults = self::DEFAULTS;
        $defaults['default_category_id'] = $defaultCategoryId;

        $result = [];
        foreach ($defaults as $key => $default) {
            $raw = $map[$key] ?? null;
            $result[$key] = [
                'value' => self::castValue($key, $raw, $default),
                'default' => $default,
            ];
        }
        return $result;
    }

    public static function get(string $key, $fallback = null)
    {
        $raw = Db::name('settings')->where('setting_key', $key)->value('setting_value');
        $default = self::DEFAULTS[$key] ?? $fallback;
        return self::castValue($key, $raw, $default);
    }

    public static function getInt(string $key, int $fallback): int
    {
        $value = self::get($key, $fallback);
        return is_numeric($value) ? (int) $value : $fallback;
    }

    public static function getBool(string $key): bool
    {
        return (bool) self::get($key, false);
    }

    // 校验逻辑已迁到 app\validate\SettingsValidate（S2 / P6c），此处不再保留副本：
    // 需要校验请用 (new SettingsValidate())->errors($input) / ->validateOrFail($input)。

    public static function save(array $input): void
    {
        $allowed = array_keys(self::DEFAULTS);
        foreach ($allowed as $key) {
            if (!array_key_exists($key, $input)) {
                continue;
            }
            $value = $input[$key];
            if (in_array($key, ['notification_enabled', 'low_stock_email_enabled'], true)) {
                $value = $value ? '1' : '0';
            } elseif (is_bool($value)) {
                $value = $value ? '1' : '0';
            } else {
                $value = (string) $value;
            }
            $exists = Db::name('settings')->where('setting_key', $key)->find();
            if ($exists) {
                Db::name('settings')->where('setting_key', $key)->update(['setting_value' => $value]);
            } else {
                Db::name('settings')->insert(['setting_key' => $key, 'setting_value' => $value]);
            }
        }
    }

    public static function restoreDefaults(): void
    {
        $defaults = self::DEFAULTS;
        $defaults['default_category_id'] = self::defaultCategoryId();
        foreach ($defaults as $key => $value) {
            if (is_bool($value)) {
                $value = $value ? '1' : '0';
            }
            $exists = Db::name('settings')->where('setting_key', $key)->find();
            if ($exists) {
                Db::name('settings')->where('setting_key', $key)->update(['setting_value' => (string) $value]);
            } else {
                Db::name('settings')->insert(['setting_key' => $key, 'setting_value' => (string) $value]);
            }
        }
    }

    public static function defaultCategoryId(): int
    {
        $id = (int) Db::name('categories')->where('name', '数码配件')->value('id');
        if ($id > 0) {
            return $id;
        }
        $first = Db::name('categories')->order('id', 'asc')->value('id');
        return (int) $first;
    }

    private static function castValue(string $key, $raw, $default)
    {
        if ($raw === null) {
            return $default;
        }
        if (in_array($key, ['notification_enabled', 'low_stock_email_enabled'], true)) {
            return $raw === '1' || $raw === 1 || $raw === true;
        }
        if (in_array($key, ['default_warning_threshold', 'default_category_id', 'operation_log_retention_days'], true)) {
            return (int) $raw;
        }
        return (string) $raw;
    }
}
