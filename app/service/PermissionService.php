<?php
declare(strict_types=1);

namespace app\service;

use think\facade\Db;

/**
 * 权限判定服务（RBAC 接线，S2 / P8）。
 *
 * 判定链：admin_id → yc_admin_role → yc_role → yc_role_rule → yc_rule
 *   - 角色 code = 'super' 直接放行（超管不受限，避免把自己锁死）
 *   - 其它角色必须显式授权到对应节点
 *   - 角色或节点被禁用（status != enabled）一律视为无权限
 *
 * 注意：yc_role_rule 是 S2 / P8 用 migrations/002 补的关联表；
 * S1 的三表结构里没有「角色 → 节点」这一环，无法给非超管角色授权。
 */
class PermissionService
{
    /** 超管角色标识 */
    public const SUPER_ROLE = 'super';

    /**
     * 管理员是否拥有该节点权限。
     */
    public function can(int $adminId, string $node): bool
    {
        if ($adminId <= 0 || $node === '') {
            return false;
        }

        $roleIds = $this->roleIds($adminId);
        if ($roleIds === []) {
            return false;
        }

        if ($this->hasSuper($roleIds)) {
            return true;
        }

        $ruleId = Db::name('rule')
            ->where('node', $node)
            ->where('status', 'enabled')
            ->whereNull('deleted_at')
            ->value('id');

        if (!$ruleId) {
            // 未登记的节点：不存在任何人都无权（扫节点命令会把它登记进来）
            return false;
        }

        return Db::name('role_rule')
            ->where('role_id', 'in', $roleIds)
            ->where('rule_id', (int) $ruleId)
            ->count() > 0;
    }

    /**
     * 管理员的启用状态角色 id 列表。
     *
     * @return list<int>
     */
    public function roleIds(int $adminId): array
    {
        $ids = Db::name('admin_role')
            ->alias('ar')
            ->join('role r', 'r.id = ar.role_id')
            ->where('ar.admin_id', $adminId)
            ->where('r.status', 'enabled')
            ->whereNull('r.deleted_at')
            ->column('r.id');

        return array_map('intval', $ids ?: []);
    }

    /**
     * 是否拥有超管角色。
     *
     * @param list<int> $roleIds
     */
    public function hasSuper(array $roleIds): bool
    {
        if ($roleIds === []) {
            return false;
        }

        return Db::name('role')
            ->where('id', 'in', $roleIds)
            ->where('code', self::SUPER_ROLE)
            ->where('status', 'enabled')
            ->whereNull('deleted_at')
            ->count() > 0;
    }

    /** 便捷判断：该管理员是否超管 */
    public function isSuper(int $adminId): bool
    {
        return $this->hasSuper($this->roleIds($adminId));
    }

    /**
     * 给角色授权一批节点；返回实际新增的条数。
     *
     * @param list<string> $nodes
     */
    public function grant(int $roleId, array $nodes): int
    {
        if ($nodes === []) {
            return 0;
        }

        $ruleIds = Db::name('rule')
            ->where('node', 'in', $nodes)
            ->whereNull('deleted_at')
            ->column('id');

        $inserted = 0;
        foreach ($ruleIds ?: [] as $ruleId) {
            $exists = Db::name('role_rule')
                ->where('role_id', $roleId)
                ->where('rule_id', (int) $ruleId)
                ->count() > 0;
            if ($exists) {
                continue;
            }
            Db::name('role_rule')->insert([
                'role_id' => $roleId,
                'rule_id' => (int) $ruleId,
            ]);
            $inserted++;
        }

        return $inserted;
    }

    /**
     * 创建管理员与角色的绑定（重复绑定忽略）。
     */
    public function bindRole(int $adminId, int $roleId): bool
    {
        $exists = Db::name('admin_role')
            ->where('admin_id', $adminId)
            ->where('role_id', $roleId)
            ->count() > 0;
        if ($exists) {
            return false;
        }

        Db::name('admin_role')->insert([
            'admin_id' => $adminId,
            'role_id'  => $roleId,
        ]);

        return true;
    }

    /** 按角色 code 取 id；不存在返回 0 */
    public function roleIdByCode(string $code): int
    {
        return (int) Db::name('role')
            ->where('code', $code)
            ->whereNull('deleted_at')
            ->value('id');
    }
}
