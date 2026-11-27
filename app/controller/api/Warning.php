<?php
declare(strict_types=1);

namespace app\controller\api;

use app\BaseController;
use think\facade\Db;
use think\Request;
use think\Response;

/**
 * 库存预警列表接口。
 *
 * S2 改造点：响应走 BaseController，分页走 BaseController::paginate()。
 * 查询仍用 Db + 别名（leftJoin 别名在模型查询下软删除字段的 __TABLE__ 写法需要单独验证，
 * 本接口无筛选条件，用 Db 更稳；soft-delete 过滤留待 P6 之后统一处理）。
 */
class Warning extends BaseController
{
    public function index(Request $request): Response
    {
        $query = Db::name('products')->alias('p')
            ->leftJoin('categories c', 'c.id = p.category_id')
            ->field('p.id, p.sku, p.name, p.stock_quantity, p.warning_threshold, p.status, c.name AS category_name')
            ->whereRaw('p.stock_quantity <= p.warning_threshold')
            ->order('p.stock_quantity', 'asc');

        return $this->success($this->paginate($query, 10, $request));
    }
}
