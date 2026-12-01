<?php
declare(strict_types=1);

namespace app\controller\api;

use app\BaseController;
use app\exception\ApiException;
use app\model\Admin;
use app\model\Role;
use app\service\OperationLogger;
use app\service\UserService;
use app\support\ApiCode;
use app\validate\UserValidate;
use think\facade\Db;
use think\Request;
use think\Response;

/**
 * 用户（管理员）管理接口。
 *
 * 安全约定：
 *   - 响应永不包含 password_hash（模型 hidden + 列表查询不 select 该列）
 *   - 禁止删除当前登录用户自己，禁止删除最后一个管理员
 *   - 写操作走事务：管理员表与角色关联表要么都成功，要么都回滚
 */
class User extends BaseController
{
    public function index(Request $request): Response
    {
        return $this->success((new UserService())->paginate($request->get(), 10));
    }

    public function show(Request $request, int $id): Response
    {
        $admin = Admin::where('id', $id)->find();
        if (!$admin) {
            return $this->fail(404, '用户不存在');
        }

        $service = new UserService();
        $data    = $admin->toArray();
        unset($data['password_hash']);
        $data['role_ids'] = $service->roleIdsOf($id);

        return $this->success($data);
    }

    public function store(Request $request): Response
    {
        $data      = (new UserValidate())->forCreate($request->post());
        $service   = new UserService();
        $roleIds   = $this->assertRolesExist($data['role_ids']);

        $adminId = (int) $service->transaction(function () use ($data, $roleIds) {
            $id = (int) Db::name('admins')->insertGetId([
                'username'      => $data['username'],
                'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
                'created_at'    => date('Y-m-d H:i:s'),
            ]);
            (new UserService())->replaceRoles($id, $roleIds);

            return $id;
        });

        OperationLogger::log($request, 'user.create', 'user', $adminId, [
            'username' => $data['username'],
            'roles'    => $roleIds,
        ]);

        return $this->success(['id' => $adminId]);
    }

    public function update(Request $request, int $id): Response
    {
        $admin = Admin::where('id', $id)->find();
        if (!$admin) {
            return $this->fail(404, '用户不存在');
        }

        $data    = (new UserValidate())->forUpdate($request->post(), $id);
        $service = new UserService();
        $roleIds = $this->assertRolesExist($data['role_ids'] ?? $service->roleIdsOf($id));

        $service->transaction(function () use ($id, $data, $roleIds, $service) {
            $update = ['username' => $data['username']];
            if ($data['password'] !== '') {
                $update['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
            }
            Db::name('admins')->where('id', $id)->update($update);

            // 只有显式传 role_ids 才重置角色
            if (array_key_exists('role_ids', $data)) {
                $service->replaceRoles($id, $roleIds);
            }
        });

        OperationLogger::log($request, 'user.update', 'user', $id, [
            'username' => $data['username'],
        ]);

        return $this->success(null, '已更新');
    }

    public function delete(Request $request, int $id): Response
    {
        $admin = Admin::where('id', $id)->find();
        if (!$admin) {
            return $this->fail(404, '用户不存在');
        }

        // 禁止删除自己
        if ($id === $this->currentAdminId()) {
            return $this->fail(422, '不能删除当前登录用户');
        }

        $service = new UserService();
        if ($service->activeCount() <= 1) {
            return $this->fail(422, '不能删除最后一个管理员');
        }

        $service->transaction(function () use ($id, $service) {
            // 软删除管理员（模型口径），同时清理角色关联
            Db::name('admins')->where('id', $id)->update([
                'deleted_at' => date('Y-m-d H:i:s'),
            ]);
            $service->replaceRoles($id, []);
        });

        OperationLogger::log($request, 'user.delete', 'user', $id, [
            'username' => $admin->getAttr('username'),
        ]);

        return $this->success(null, '已删除');
    }

    /**
     * @param array<int, int> $roleIds
     * @return array<int, int>
     */
    private function assertRolesExist(array $roleIds): array
    {
        foreach ($roleIds as $roleId) {
            if (!Role::existsById($roleId)) {
                throw new ApiException(ApiCode::PARAM_NOT_EXISTS, '角色不存在');
            }
        }

        return $roleIds;
    }
}
