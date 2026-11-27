<?php
namespace app\controller\api;

use think\facade\Db;
use think\Response;

class Dashboard
{
    public function index(): Response
    {
        return json([
            'code' => 0,
            'data' => [
                'total_products' => (int) Db::name('products')->count(),
                'category_count' => (int) Db::name('categories')->count(),
                'on_sale_products' => (int) Db::name('products')->where('status', 'on_sale')->count(),
                'low_stock_count' => (int) Db::name('products')->whereRaw('stock_quantity <= warning_threshold')->count(),
            ],
        ]);
    }
}
