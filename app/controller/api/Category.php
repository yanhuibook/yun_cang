<?php
namespace app\controller\api;

use think\facade\Db;
use think\Response;

class Category
{
    public function index(): Response
    {
        $rows = Db::name('categories')->order('id', 'asc')->select()->toArray();
        return json(['code' => 0, 'data' => $rows]);
    }
}
