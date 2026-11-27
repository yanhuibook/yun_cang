<?php
declare(strict_types=1);

namespace app\controller\api;

use app\BaseController;
use app\model\Category as CategoryModel;
use app\model\Product as ProductModel;
use think\Response;

/**
 * 仪表盘统计接口。
 *
 * S2 改造点：响应走 BaseController；统计走模型（自动排除已软删除的数据）。
 */
class Dashboard extends BaseController
{
    public function index(): Response
    {
        return $this->success([
            'total_products'    => (int) ProductModel::count(),
            'category_count'    => (int) CategoryModel::count(),
            'on_sale_products'  => (int) ProductModel::where('status', ProductModel::STATUS_ON_SALE)->count(),
            'low_stock_count'   => (int) ProductModel::whereRaw('stock_quantity <= warning_threshold')->count(),
        ]);
    }
}
