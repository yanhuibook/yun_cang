<?php
namespace app\service;

use think\facade\Log;

class MailService
{
    /**
     * 发送纯文本邮件。
     * 说明：本脚手架未内置第三方 SMTP 库；请在此处按所选库（如 PHPMailer）实现。
     * 凭据仅从环境变量读取，绝不硬编码。
     */
    public static function send(string $to, string $subject, string $body): bool
    {
        $password = (string) env('MAIL_PASSWORD', '');
        if ($password === '') {
            Log::warning('MAIL_PASSWORD 未设置，跳过邮件发送');
            return false;
        }
        $host = (string) env('MAIL_HOST', '');
        $port = (int) env('MAIL_PORT', 0);
        $username = (string) env('MAIL_USERNAME', '');
        $from = (string) env('MAIL_FROM_ADDRESS', '');
        $fromName = (string) env('MAIL_FROM_NAME', '');
        $encryption = (string) env('MAIL_ENCRYPTION', '');

        if ($host === '' || $port <= 0 || $username === '' || $from === '') {
            Log::warning('邮件环境变量不完整，跳过邮件发送');
            return false;
        }

        // TODO: 使用所选 SMTP 库发送邮件。
        // 示例（伪代码）：
        // $mailer = new PHPMailer(true);
        // $mailer->isSMTP();
        // $mailer->Host = $host; $mailer->Port = $port;
        // $mailer->SMTPAuth = true; $mailer->Username = $username; $mailer->Password = $password;
        // $mailer->SMTPSecure = $encryption; $mailer->CharSet = 'UTF-8';
        // $mailer->setFrom($from, $fromName); $mailer->addAddress($to);
        // $mailer->Subject = $subject; $mailer->Body = $body;
        // return $mailer->send();

        Log::warning('MailService::send 尚未接入 SMTP 库，跳过发送');
        return false;
    }
}
