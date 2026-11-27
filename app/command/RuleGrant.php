<?php
declare(strict_types=1);

namespace app\command;

use app\service\PermissionService;
use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\facade\Db;

/**
 * 给角色授权权限节点（S2 / P8）。
 *
 * 用法：
 *   php think rule:grant admin product/index,category/index
 *   php think rule:grant admin all          # 授权全部已登记节点
 *
 * 参数 1 是角色 code（yc_role.code），例如 super / admin / viewer。
 */
class RuleGrant extends Command
{
    protected function configure(): void
    {
        $this->setName('rule:grant')
            ->addArgument('role', null, '角色 code（yc_role.code）')
            ->addArgument('nodes', null, '节点列表（逗号分隔）或 all')
            ->setDescription('给角色授权权限节点');
    }

    protected function execute(Input $input, Output $output): int
    {
        $roleCode = trim((string) $input->getArgument('role'));
        $nodesArg = trim((string) $input->getArgument('nodes'));

        if ($roleCode === '' || $nodesArg === '') {
            $output->writeln('<error>用法：php think rule:grant <role-code> <node[,node...]|all></error>');

            return 1;
        }

        $permission = new PermissionService();
        $roleId     = $permission->roleIdByCode($roleCode);
        if ($roleId <= 0) {
            $output->writeln('<error>角色不存在：' . $roleCode . '</error>');

            return 1;
        }

        if (strtolower($nodesArg) === 'all') {
            $nodes = Db::name('rule')->where('status', 'enabled')->whereNull('deleted_at')->column('node') ?: [];
        } else {
            $nodes = array_values(array_filter(array_map('trim', explode(',', $nodesArg)), static fn ($n): bool => $n !== ''));
        }

        if ($nodes === []) {
            $output->writeln('<error>没有可授权的节点（先执行 php think rule:scan 扫描节点）</error>');

            return 1;
        }

        $inserted = $permission->grant($roleId, array_map('strval', $nodes));

        $output->writeln(sprintf(
            '角色 %s（id=%d）授权完成：新增 %d 条，目标节点 %d 个',
            $roleCode,
            $roleId,
            $inserted,
            count($nodes)
        ));

        return 0;
    }
}
