<?php
declare(strict_types=1);

namespace app\controller\api;

use app\BaseController;
use think\facade\Db;
use think\Request;
use think\Response;

/**
 * 操作日志列表接口。
 *
 * S2 改造点：响应走 BaseController，分页走 BaseController::paginate()（每页 20 条，与改造前一致）。
 */
class Log extends BaseController
{
    public function index(Request $request): Response
    {
        $query = Db::name('operation_logs')->alias('l')
            ->leftJoin('admins a', 'a.id = l.admin_id')
            ->field('l.*, a.username AS admin_username')
            ->order('l.id', 'desc');

        return $this->success($this->paginate($query, 20, $request));
    }
}
