<?php
declare(strict_types=1);

namespace app\validate;

use app\model\Admin;

/**
 * 用户（管理员）入参校验。
 *
 * 用户管理页约定：
 *   - username 必填、1–64 字符、全局唯一（排除自身）
 *   - password 新增必填且至少 10 位（与 admin:bootstrap 口径一致）；修改时留空表示不改
 *   - role_ids 可空数组，元素必须是存在的角色 id
 */
class UserValidate extends BaseValidate
{
    /** @return array{username: string, password: string, role_ids: array<int, int>} */
    public function forCreate(array $input): array
    {
        $username = $this->requireUsername($input['username'] ?? '');
        $this->assertUsernameUnique($username);

        $password = $this->requireText($input['password'] ?? '', '密码必填');
        if (strlen($password) < 10) {
            $this->fail('密码至少 10 位');
        }

        return [
            'username' => $username,
            'password' => $password,
            'role_ids' => $this->normalizeRoleIds($input['role_ids'] ?? []),
        ];
    }

    /** @return array{username: string, password: string, role_ids?: array<int, int>} */
    public function forUpdate(array $input, int $excludeId): array
    {
        $username = $this->requireUsername($input['username'] ?? '');
        $this->assertUsernameUnique($username, $excludeId);

        // 修改时 password 留空表示不改密码
        $password = $this->text($input['password'] ?? '');
        if ($password !== '' && strlen($password) < 10) {
            $this->fail('密码至少 10 位');
        }

        $result = [
            'username' => $username,
            'password' => $password,
        ];
        if (array_key_exists('role_ids', $input)) {
            $result['role_ids'] = $this->normalizeRoleIds($input['role_ids']);
        }

        return $result;
    }

    private function requireUsername($value): string
    {
        $username = $this->requireText($value, '用户名必填');
        if (mb_strlen($username) > 64) {
            $this->fail('用户名不能超过 64 字符');
        }

        return $username;
    }

    private function assertUsernameUnique(string $username, int $excludeId = 0): void
    {
        $query = Admin::where('username', $username);
        if ($excludeId > 0) {
            $query->where('id', '<>', $excludeId);
        }
        if ($query->count() > 0) {
            $this->fail('用户名已存在');
        }
    }

    /** @return array<int, int> */
    private function normalizeRoleIds($value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $ids = [];
        foreach ($value as $item) {
            $id = (int) $item;
            if ($id > 0 && !in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }

        return $ids;
    }
}
