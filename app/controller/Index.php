<?php
namespace app\controller;

use think\facade\Db;
use think\facade\View;

class Index
{
    public function index()
    {
        $totalProducts = (int) Db::name('products')->count();
        $categoryCount = (int) Db::name('categories')->count();
        $onSaleProducts = (int) Db::name('products')->where('status', 'on_sale')->count();
        $lowStockCount = (int) Db::name('products')
            ->whereRaw('stock_quantity <= warning_threshold')
            ->count();

        $platformName = (string) Db::name('settings')
            ->where('setting_key', 'platform_name')
            ->value('setting_value');
        if ($platformName === '') {
            $platformName = '云仓商品库存管理平台';
        }

        return View::fetch('index.html', [
            'platformName' => $platformName,
            'stats' => [
                'total_products' => $totalProducts,
                'category_count' => $categoryCount,
                'on_sale_products' => $onSaleProducts,
                'low_stock_count' => $lowStockCount,
            ],
        ]);
    }

    public function help()
    {
        return View::fetch('help.html');
    }

    public function contact()
    {
        return View::fetch('contact.html');
    }
}
