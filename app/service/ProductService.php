<?php
declare(strict_types=1);

namespace app\service;

use app\model\Product;
use think\db\Query;
use think\facade\Db;

/**
 * 商品域服务：只声明「怎么筛、怎么排、怎么连表」，执行细节在 BaseService。
 *
 * 列表筛选条件与 S2 改造前逐项等价：
 *   keyword     —— 商品名模糊匹配（去首尾空白，空串忽略）
 *   category_id —— 分类等于（<=0 忽略）
 *   status      —— draft/on_sale/off_sale 三值之一（其它值忽略）
 */
class ProductService extends BaseService
{
    protected array $filterRules = [
        'keyword'     => ['field' => 'p.name', 'type' => 'like'],
        'category_id' => ['field' => 'p.category_id', 'type' => 'eq-int', 'min' => 1],
        'status'      => [
            'field'  => 'p.status',
            'type'   => 'enum',
            'values' => Product::STATUSES,
        ],
    ];

    protected array $sortRules = [
        'id'    => 'p.id',
        'stock' => 'p.stock_quantity',
        'price' => 'p.price',
    ];

    protected string $defaultSort = 'p.id desc';

    /**
     * 带分类名称的商品列表查询器（含分类名，供列表/告警复用）。
     *
     * 这里暂时用 Db::name 而不是 Product 模型：本补丁的验收要求「结果与改造前逐字段一致」，
     * Db 查询器的输出与改造前完全相同。换成模型要等 P6 逐个接口验证软删除过滤后再做
     * （模型查询会自动附加 deleted_at IS NULL 条件，且 p.* 走别名时软删除字段的
     * __TABLE__.deleted_at 写法需要实测确认）。
     */
    public function baseQuery(): Query
    {
        return Db::name('products')->alias('p')
            ->leftJoin('categories c', 'c.id = p.category_id')
            ->field('p.*, c.name AS category_name');
    }

    /**
     * 商品列表（含分页）
     *
     * @return array{list: array<int, mixed>, total: int, page: int, page_size: int}
     */
    public function paginate(array $input, int $pageSize = 10): array
    {
        return $this->list($this->baseQuery(), $input, $pageSize);
    }
}
