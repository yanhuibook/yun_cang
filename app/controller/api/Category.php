<?php
declare(strict_types=1);

namespace app\controller\api;

use app\BaseController;
use app\model\Category as CategoryModel;
use think\Response;

/**
 * 商品分类接口。
 *
 * S2 改造点：响应走 BaseController；读分类走模型（自动排除已软删除的分类）。
 */
class Category extends BaseController
{
    public function index(): Response
    {
        $rows = CategoryModel::order('id', 'asc')->select()->toArray();

        return $this->success($rows);
    }
}
