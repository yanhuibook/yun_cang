<?php
declare(strict_types=1);

namespace app\model;

/**
 * 商品分类（yc_categories）
 */
class Category extends BaseModel
{
    protected $name = 'categories';

    protected $type = [
        'id' => 'integer',
    ];
}
