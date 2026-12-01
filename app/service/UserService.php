<?php
declare(strict_types=1);

namespace app\service;

use think\db\Query;
use think\facade\Db;

/**
 * 用户（管理员）域服务。
 *
 * 列表查询用 Db::name + 子查询聚合角色名：
 *   - 不把 password_hash 选进结果（模型虽有 hidden，但 Db 查询更直接）
 *   - 用 GROUP_CONCAT 聚合角色，避免一行管理员多行角色导致分页总数错乱
 *   - 软删除显式 whereNull，与模型口径一致
 *
 * 筛选：username 模糊、roles 对聚合列做 HAVING LIKE（BaseService 的 DSL 不支持 HAVING，
 * 故在本类里单独处理）。
 */
class UserService extends BaseService
{
    protected array $filterRules = [
        'username' => ['field' => 'a.username', 'type' => 'like'],
    ];

    protected array $sortRules = [
        'id'         => 'a.id',
        'username'   => 'a.username',
        'created_at' => 'a.created_at',
    ];

    protected string $defaultSort = 'a.id desc';

    /**
     * 管理员 + 角色名聚合的查询器（不含 password_hash）。
     */
    public function baseQuery(): Query
    {
        // 子查询片段不会经过 Db::name 的前缀替换，这里显式取真实表名，避免写死 yc_
        $adminRoleTable = Db::name('admin_role')->getTable();
        $roleTable      = Db::name('role')->getTable();

        /** @var Query $query */
        $query = Db::name('admins')->alias('a')
            ->field([
                'a.id',
                'a.username',
                'a.created_at',
                'a.updated_at',
                '(SELECT GROUP_CONCAT(r.name ORDER BY r.sort ASC SEPARATOR ",")
                    FROM ' . $adminRoleTable . ' ar
                    JOIN ' . $roleTable . ' r ON r.id = ar.role_id AND r.deleted_at IS NULL
                    WHERE ar.admin_id = a.id) AS roles',
            ])
            ->whereNull('a.deleted_at');

        return $query;
    }

    /**
     * 用户列表（含分页与 roles 筛选）。
     *
     * @return array{list: array<int, mixed>, total: int, page: int, page_size: int}
     */
    public function paginate(array $input, int $pageSize = 10): array
    {
        $query = $this->baseQuery();
        $this->applyFilters($query, $input);

        // roles 来自关联表，不能对聚合列做参数化 HAVING（ThinkPHP having() 仅 1 参）。
        // 改为两阶段：先按角色名查出 admin_id 集合，再用 whereIn 收窄主查询。
        $roles = is_scalar($input['roles'] ?? null) ? trim((string) $input['roles']) : '';
        if ($roles !== '') {
            // 两步：先按名称查角色 id，再查关联表取 admin_id（全用 Query 链，避免原生 SQL 的类型问题）
            $roleIds = Db::name('role')
                ->whereNull('deleted_at')
                ->where('name', 'like', '%' . $roles . '%')
                ->column('id');
            $matchedIds = $roleIds
                ? Db::name('admin_role')->whereIn('role_id', $roleIds)->column('admin_id')
                : [];

            $query->whereIn('a.id', array_values(array_map('intval', $matchedIds)) ?: [0]);
        }

        $this->applySort($query, $input);

        $size   = $this->resolvePageSize($input, $pageSize);
        $page   = $this->resolvePage($input);
        $total  = (int) (clone $query)->count();
        $rows   = $query->page($page, $size)->select()->toArray();

        return [
            'list'      => $rows,
            'total'     => $total,
            'page'      => $page,
            'page_size' => $size,
        ];
    }

    /**
     * 取管理员的角色 id 列表（写操作用）。
     *
     * @return array<int, int>
     */
    public function roleIdsOf(int $adminId): array
    {
        $rows = Db::name('admin_role')
            ->where('admin_id', $adminId)
            ->column('role_id');

        return array_values(array_map('intval', $rows));
    }

    /**
     * 重设管理员角色（先删后插，调用方须包在事务里）。
     *
     * @param array<int, int> $roleIds
     */
    public function replaceRoles(int $adminId, array $roleIds): void
    {
        Db::name('admin_role')->where('admin_id', $adminId)->delete();

        foreach (array_values(array_unique($roleIds)) as $roleId) {
            if ($roleId <= 0) {
                continue;
            }
            Db::name('admin_role')->insert([
                'admin_id'  => $adminId,
                'role_id'   => $roleId,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }

    /** 未删除的管理员数（用于禁止删除最后一个） */
    public function activeCount(): int
    {
        return (int) Db::name('admins')->whereNull('deleted_at')->count();
    }
}
