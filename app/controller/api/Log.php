<?php
namespace app\controller\api;

use think\facade\Db;
use think\Request;
use think\Response;

class Log
{
    public function index(Request $request): Response
    {
        $page = max(1, (int) $request->get('page', 1));
        $pageSize = 20;
        $query = Db::name('operation_logs')->alias('l')
            ->leftJoin('admins a', 'a.id = l.admin_id')
            ->field('l.*, a.username AS admin_username');
        $total = (clone $query)->count();
        $rows = $query->order('l.id', 'desc')->page($page, $pageSize)->select()->toArray();

        return json([
            'code' => 0,
            'data' => ['list' => $rows, 'total' => (int) $total, 'page' => $page, 'page_size' => $pageSize],
        ]);
    }
}
