<?php
namespace app\command;

use app\service\MailService;
use app\service\SettingsService;
use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\facade\Db;
use think\facade\Log;

class LowStockEmail extends Command
{
    protected function configure(): void
    {
        $this->setName('low-stock:email')->setDescription('发送每日低库存汇总邮件');
    }

    protected function execute(Input $input, Output $output): int
    {
        if (!SettingsService::getBool('notification_enabled') || !SettingsService::getBool('low_stock_email_enabled')) {
            $output->writeln('通知开关未开启，跳过。');
            return 0;
        }
        $recipientsRaw = trim((string) SettingsService::get('low_stock_email_recipients', ''));
        if ($recipientsRaw === '') {
            $output->writeln('无收件人，跳过。');
            return 0;
        }
        $recipients = array_values(array_filter(array_map('trim', explode(',', $recipientsRaw)), function ($e) {
            return filter_var($e, FILTER_VALIDATE_EMAIL) !== false;
        }));
        if (!$recipients) {
            $output->writeln('收件人无效，跳过。');
            return 0;
        }

        $rows = Db::name('products')->alias('p')
            ->leftJoin('categories c', 'c.id = p.category_id')
            ->field('p.name, p.stock_quantity, c.name AS category_name')
            ->whereRaw('p.stock_quantity <= p.warning_threshold')
            ->order('p.stock_quantity', 'asc')
            ->select()->toArray();

        if (!$rows) {
            $output->writeln('无低库存商品，跳过。');
            return 0;
        }

        $lines = ['低库存商品汇总：', ''];
        foreach ($rows as $row) {
            $lines[] = sprintf('- %s | 分类：%s | 当前库存：%d', $row['name'], $row['category_name'] ?? '-', (int) $row['stock_quantity']);
        }
        $body = implode("\n", $lines);

        $sent = false;
        foreach ($recipients as $to) {
            if (MailService::send($to, '低库存商品汇总', $body)) {
                $sent = true;
            }
        }

        if (!$sent) {
            Log::warning('低库存邮件未发送（SMTP 未配置或发送失败）');
            $output->writeln('邮件未发送，请检查 SMTP 配置。');
            return 0;
        }

        $output->writeln('低库存邮件已发送。');
        return 0;
    }
}
