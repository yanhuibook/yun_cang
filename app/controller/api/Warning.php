<?php
namespace app\controller\api;

use think\facade\Db;
use think\Request;
use think\Response;

class Warning
{
    public function index(Request $request): Response
    {
        $page = max(1, (int) $request->get('page', 1));
        $pageSize = 10;
        $query = Db::name('products')->alias('p')
            ->leftJoin('categories c', 'c.id = p.category_id')
            ->field('p.id, p.sku, p.name, p.stock_quantity, p.warning_threshold, p.status, c.name AS category_name')
            ->whereRaw('p.stock_quantity <= p.warning_threshold');

        $total = (clone $query)->count();
        $rows = $query->order('p.stock_quantity', 'asc')->page($page, $pageSize)->select()->toArray();

        return json([
            'code' => 0,
            'data' => ['list' => $rows, 'total' => (int) $total, 'page' => $page, 'page_size' => $pageSize],
        ]);
    }
}
