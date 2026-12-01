<?php
declare(strict_types=1);

namespace app\model;

/**
 * 角色（yc_role）
 *
 * 用户管理页要用角色名展示 admin 的角色；本模型只负责读取，
 * 角色授权仍由 PermissionService 统一处理。
 */
class Role extends BaseModel
{
    protected $name = 'role';

    protected $type = [
        'id'   => 'integer',
        'sort' => 'integer',
    ];
}
