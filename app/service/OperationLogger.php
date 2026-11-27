<?php
namespace app\service;

use think\facade\Db;
use think\facade\Session;
use think\Request;

class OperationLogger
{
    public static function log(Request $request, string $action, string $targetType, ?int $targetId, array $summary): void
    {
        $adminId = (int) Session::get('admin_id', 0);
        if ($adminId <= 0) {
            return;
        }
        Db::name('operation_logs')->insert([
            'admin_id' => $adminId,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'detail' => json_encode($summary, JSON_UNESCAPED_UNICODE),
            'ip' => $request->ip(),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }
}