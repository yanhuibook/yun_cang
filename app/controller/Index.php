<?php
namespace app\controller;

use app\model\Category;
use app\model\Product;
use app\model\Setting;
use think\facade\View;

class Index
{
    public function index()
    {
        $totalProducts = (int) Product::count();
        $categoryCount = (int) Category::count();
        $onSaleProducts = (int) Product::where('status', Product::STATUS_ON_SALE)->count();
        $lowStockCount = (int) Product::whereRaw('stock_quantity <= warning_threshold')
            ->count();

        $platformName = (string) Setting::value('platform_name');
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
