<?php
declare(strict_types=1);

namespace app\command;

use app\support\RuleNode;
use ReflectionClass;
use ReflectionMethod;
use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\facade\Db;

/**
 * 权限节点扫描（S2 / P8）。
 *
 * 扫 app/controller/api/*.php 的 public 方法，按 RuleNode 的命名规则写入 yc_rule：
 *   - 方法或类上标了 @auth false 的跳过（不需要权限节点）
 *   - 节点标题取 @title，缺省用节点名
 *   - index 记为 menu，其余记为 action
 *   - 已存在的节点只更新标题/类型，保留 status 与已有授权
 *
 * 用法：php think rule:scan
 * 说明：库里存在但代码里已没有的节点只报告、不自动删除（可能仍被角色引用）。
 */
class RuleScan extends Command
{
    protected function configure(): void
    {
        $this->setName('rule:scan')
            ->setDescription('扫描控制器方法，把权限节点写入 yc_rule');
    }

    protected function execute(Input $input, Output $output): int
    {
        $dir = $this->app->getRootPath() . 'app' . DIRECTORY_SEPARATOR . 'controller' . DIRECTORY_SEPARATOR . 'api';
        if (!is_dir($dir)) {
            $output->writeln('<error>未找到控制器目录：' . $dir . '</error>');

            return 1;
        }

        $files = glob($dir . DIRECTORY_SEPARATOR . '*.php') ?: [];
        sort($files);

        $inserted = 0;
        $updated  = 0;
        $exempt   = 0;
        $seen     = [];
        $sort     = 0;

        foreach ($files as $file) {
            $base  = basename($file, '.php');
            $class = 'app\\controller\\api\\' . $base;

            if (!class_exists($class)) {
                $output->writeln('<comment>跳过 ' . $base . '（类未加载）</comment>');
                continue;
            }

            $reflection = new ReflectionClass($class);
            foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->class !== $class || $method->isStatic() || $method->isConstructor()) {
                    continue;
                }
                $action = $method->getName();
                if (str_starts_with($action, '__')) {
                    continue;
                }

                $controller = RuleNode::API_DIR . '/' . $base;
                if (RuleNode::isExempt($controller, $action)) {
                    $exempt++;
                    continue;
                }

                $node  = RuleNode::node($controller, $action);
                $title = RuleNode::title($method, $node);
                $type  = RuleNode::type($action);
                $sort += 10;
                $seen[] = $node;

                $exists = Db::name('rule')->where('node', $node)->find();
                if ($exists) {
                    if ((string) $exists['title'] !== $title || (string) $exists['type'] !== $type) {
                        Db::name('rule')->where('node', $node)->update([
                            'title' => $title,
                            'type'  => $type,
                        ]);
                        $updated++;
                    }
                    continue;
                }

                Db::name('rule')->insert([
                    'parent_id' => 0,
                    'title'     => $title,
                    'node'      => $node,
                    'type'      => $type,
                    'sort'      => $sort,
                    'status'    => 'enabled',
                ]);
                $inserted++;
            }
        }

        $total = (int) Db::name('rule')->whereNull('deleted_at')->count();
        $stale = [];
        if ($seen !== []) {
            $stale = Db::name('rule')
                ->whereNotIn('node', $seen)
                ->whereNull('deleted_at')
                ->column('node');
        }

        $output->writeln(sprintf(
            '扫描完成：新增 %d，更新 %d，跳过(@auth false) %d，当前节点总数 %d',
            $inserted,
            $updated,
            $exempt,
            $total
        ));

        if ($stale) {
            $output->writeln('<comment>以下节点在代码中已不存在（未自动删除）：' . implode(', ', $stale) . '</comment>');
        }

        return 0;
    }
}
