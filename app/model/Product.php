<?php
declare(strict_types=1);

namespace app\model;

/**
 * 商品（yc_products）
 *
 * status 取值由应用层校验（draft/on_sale/off_sale），数据库是 VARCHAR(20) 不是 ENUM。
 */
class Product extends BaseModel
{
    /** 合法状态值（与 ProductValidate、前端enums 保持一致） */
    public const STATUS_DRAFT   = 'draft';
    public const STATUS_ON_SALE = 'on_sale';
    public const STATUS_OFF_SALE = 'off_sale';

    public const STATUSES = [self::STATUS_DRAFT, self::STATUS_ON_SALE, self::STATUS_OFF_SALE];

    protected $name = 'products';

    /**
     * 注意：price 是 DECIMAL(10,2)，这里**故意不转 float**。
     * 转成 float 会让接口输出从 "11.50" 变成 11.5，前端表格直接显示这个值（el-table-column prop="price"），
     * 属于可见的契约变化。整数列 PDO 本来就返回 int，转换不影响输出。
     */
    protected $type = [
        'id'                => 'integer',
        'category_id'       => 'integer',
        'stock_quantity'    => 'integer',
        'warning_threshold' => 'integer',
    ];

    /** 状态是否合法 */
    public static function isValidStatus(string $status): bool
    {
        return in_array($status, self::STATUSES, true);
    }

    /** 库存是否低于预警阈值 */
    public function isLowStock(): bool
    {
        return (int) $this->getAttr('stock_quantity') <= (int) $this->getAttr('warning_threshold');
    }
}
