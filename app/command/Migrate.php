<?php
namespace app\command;

use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\facade\Db;

/**
 * 结构迁移执行器（S1 引入，替代手写 schema.sql 直接导入）。
 *
 * 为什么不接 phinx：这里只需要「按文件名顺序执行 SQL + 记录已执行」，
 * 完整迁移框架会带来目录与命令约定的额外成本，收益不成比例。
 *
 * 约定：
 * - 迁移文件放在 database/migrations/，命名 NNN_描述.sql，按文件名升序执行
 * - 已应用记录追加到 database/migrations/applied.log（每行：文件名 sha1 时间）
 * - 语句以分号分隔，整行以 -- 或 # 开头的是注释
 * - DDL 不能回滚：执行失败请先从备份还原，再重跑本命令
 */
class Migrate extends Command
{
    protected function configure(): void
    {
        $this->setName('migrate')
            ->setDescription('执行 database/migrations 下尚未应用的结构迁移');
    }

    protected function execute(Input $input, Output $output): int
    {
        $dir = $this->app->getRootPath() . 'database' . DIRECTORY_SEPARATOR . 'migrations';
        if (!is_dir($dir)) {
            $output->writeln('未找到迁移目录：' . $dir);
            return 1;
        }

        $logFile = $dir . DIRECTORY_SEPARATOR . 'applied.log';
        $applied = $this->readApplied($logFile);

        $files = glob($dir . DIRECTORY_SEPARATOR . '*.sql') ?: [];
        sort($files);

        $pending = array_values(array_filter($files, static function (string $file) use ($applied): bool {
            return !isset($applied[basename($file)]);
        }));

        if (!$pending) {
            $output->writeln('没有待执行的迁移');
            return 0;
        }

        foreach ($pending as $file) {
            $name = basename($file);
            $sql  = (string) file_get_contents($file);

            $applied[$name] = sha1($sql);
            $output->writeln(sprintf('执行迁移 %s（sha1 %s）', $name, $applied[$name]));

            $statements = $this->splitStatements($sql);
            foreach ($statements as $index => $statement) {
                try {
                    Db::execute($statement);
                } catch (\Throwable $e) {
                    $output->writeln(sprintf('失败：%s 第 %d 条语句 - %s', $name, $index + 1, $e->getMessage()));
                    $output->writeln('语句预览：' . $this->preview($statement));
                    $output->writeln('请从备份还原数据库后修正重跑，本迁移未写入 applied.log');
                    return 1;
                }
            }

            $this->appendApplied($logFile, $name, $applied[$name]);
            $output->writeln('完成：' . $name);
        }

        $output->writeln('全部迁移已应用');
        return 0;
    }

    /**
     * 读取已应用记录，返回「文件名 => sha1」。
     *
     * @return array<string, string>
     */
    private function readApplied(string $logFile): array
    {
        if (!is_file($logFile)) {
            return [];
        }

        $applied = [];
        foreach (file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $parts = preg_split('/\s+/', trim($line)) ?: [];
            if (count($parts) >= 2) {
                $applied[$parts[0]] = $parts[1];
            }
        }

        return $applied;
    }

    private function appendApplied(string $logFile, string $name, string $hash): void
    {
        $line = sprintf("%s\t%s\t%s\n", $name, $hash, date('Y-m-d H:i:s'));
        file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);
    }

    /**
     * 按分号切分语句：先丢掉整行注释，再逐条执行。
     * 迁移 SQL 里不要出现带分号的字符串字面量。
     *
     * @return list<string>
     */
    private function splitStatements(string $sql): array
    {
        $lines = [];
        foreach (preg_split('/\r\n|\r|\n/', $sql) ?: [] as $line) {
            $trimmed = ltrim($line);
            if (str_starts_with($trimmed, '--') || str_starts_with($trimmed, '#')) {
                continue;
            }
            $lines[] = $line;
        }

        $statements = [];
        foreach (explode(';', implode("\n", $lines)) as $chunk) {
            $chunk = trim($chunk);
            if ($chunk !== '') {
                $statements[] = $chunk;
            }
        }

        return $statements;
    }

    private function preview(string $statement): string
    {
        return mb_substr(preg_replace('/\s+/', ' ', $statement) ?? '', 0, 200);
    }
}
