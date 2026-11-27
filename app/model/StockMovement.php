<?php
declare(strict_types=1);

namespace app\model;

/**
 * 库存流水（yc_stock_movements）
 *
 * 审计表：只追加，不修改历史行。因此不写 updated_at（库里有 DB 默认值兜底）。
 */
class StockMovement extends BaseModel
{
    protected $name = 'stock_movements';

    /** 审计表：不自动写 updated_at */
    protected $updateTime = false;

    protected $type = [
        'id'              => 'integer',
        'product_id'      => 'integer',
        'admin_id'        => 'integer',
        'change_quantity' => 'integer',
        'before_quantity' => 'integer',
        'after_quantity'  => 'integer',
    ];
}
