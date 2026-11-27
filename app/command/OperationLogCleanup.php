<?php
namespace app\command;

use app\service\SettingsService;
use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\facade\Db;

class OperationLogCleanup extends Command
{
    protected function configure(): void
    {
        $this->setName('operation-log:cleanup')->setDescription('清理过期操作日志');
    }

    protected function execute(Input $input, Output $output): int
    {
        $days = SettingsService::getInt('operation_log_retention_days', 90);
        if ($days < 1) {
            $days = 90;
        }
        $cutoff = date('Y-m-d H:i:s', time() - $days * 86400);
        $deleted = Db::name('operation_logs')->where('created_at', '<', $cutoff)->delete();
        $output->writeln('已清理操作日志：' . (int) $deleted . ' 条');
        return 0;
    }
}
