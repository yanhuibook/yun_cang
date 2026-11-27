<?php
namespace app\command;

use app\service\PermissionService;
use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\facade\Db;

class AdminBootstrap extends Command
{
    protected function configure(): void
    {
        $this->setName('admin:bootstrap')->setDescription('一次性创建首个管理员（仅当无管理员时）');
    }

    protected function execute(Input $input, Output $output): int
    {
        try {
            if ((int) Db::name('admins')->count() > 0) {
                $output->writeln('<error>已存在管理员，禁止再次引导。</error>');
                return 1;
            }
        } catch (\Throwable $e) {
            $output->writeln('<error>无法读取 admins 表：' . $e->getMessage() . '</error>');
            return 1;
        }

        // 交互输入统一走 Output 实例（$output->ask / askHidden），
        // think\console\Command 本身没有 ask 方法。
        $username = trim((string) $output->ask($input, '管理员用户名'));
        if ($username === '' || mb_strlen($username) > 64) {
            $output->writeln('<error>用户名无效（1-64 字符）。</error>');
            return 1;
        }

        $password = (string) $output->askHidden($input, '管理员密码（输入不回显，至少 10 位）');
        if (strlen($password) < 10) {
            $output->writeln('<error>密码至少 10 位。</error>');
            return 1;
        }

        $confirm = (string) $output->askHidden($input, '再次输入密码');
        if ($password !== $confirm) {
            $output->writeln('<error>两次密码不一致。</error>');
            return 1;
        }

        try {
            $adminId = (int) Db::name('admins')->insertGetId([
                'username'      => $username,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'created_at'    => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            $output->writeln('<error>写入管理员失败：' . $e->getMessage() . '</error>');
            return 1;
        }

        // 必须绑定 super 角色：S2 上权限后，没有角色的管理员会被 403 锁死
        // （schema.sql 只种了角色，没绑管理员；迁移 001 只绑了升级前已存在的管理员）
        $permission = new PermissionService();
        $roleId     = $permission->roleIdByCode(PermissionService::SUPER_ROLE);
        if ($roleId <= 0) {
            $output->writeln('<error>未找到 super 角色，管理员已创建（id=' . $adminId . '）但没有角色，请先执行：php think migrate</error>');
            return 1;
        }
        $permission->bindRole($adminId, $roleId);

        $output->writeln('<info>管理员已创建并绑定超级管理员角色。请妥善保管密码，系统不会再次显示。</info>');
        return 0;
    }
}
