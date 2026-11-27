<?php
declare(strict_types=1);

namespace app\model;

/**
 * 管理员（yc_admins）
 *
 * 登录查库时必须走本模型：已软删除的管理员不能被查到，否则等于允许已注销账号登录。
 */
class Admin extends BaseModel
{
    /** 表名（不含 yc_ 前缀，前缀由 config/database.php 的 prefix 自动补） */
    protected $name = 'admins';

    protected $type = [
        'id' => 'integer',
    ];

    /** 密码哈希不进 JSON 输出 */
    protected $hidden = ['password_hash'];

    /** 按用户名查未删除的管理员 */
    public static function findByUsername(string $username): ?self
    {
        /** @var self|null $admin */
        $admin = self::where('username', $username)->find();

        return $admin;
    }
}
