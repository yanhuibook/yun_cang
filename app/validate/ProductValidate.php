<?php
declare(strict_types=1);

namespace app\validate;

use app\model\Category;
use app\model\Product;
use app\service\SettingsService;

/**
 * 商品入参校验（迁移自 Product::validateInput()，文案逐字保持一致）。
 *
 * 用法：
 *   $data = (new ProductValidate())->forCreate($request->post());   // 失败抛 422
 *   $data = (new ProductValidate())->forUpdate($request->post());
 *
 * 返回值就是可直接写库的字段数组（不含 id / 时间戳）。
 */
class ProductValidate extends BaseValidate
{
    /**
     * 新增商品：name/category/status/price/stock/threshold 全量校验，sku 必填。
     *
     * @return array<string, mixed>
     */
    public function forCreate(array $input): array
    {
        return $this->normalize($input, true);
    }

    /**
     * 修改商品：同上，但 sku 允许缺省（缺省表示不改）。
     *
     * @return array<string, mixed>
     */
    public function forUpdate(array $input): array
    {
        return $this->normalize($input, false);
    }

    /**
     * SKU 唯一性：排除 $excludeId 自身（修改时传当前 id）。
     * 冲突文案与改造前一致：「SKU 已存在」
     */
    public function assertSkuUnique(string $sku, int $excludeId = 0): void
    {
        if ($sku === '') {
            return;
        }

        $query = Product::where('sku', $sku);
        if ($excludeId > 0) {
            $query->where('id', '<>', $excludeId);
        }

        if ($query->count() > 0) {
            $this->fail('SKU 已存在');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function normalize(array $input, bool $isCreate): array
    {
        // 校验顺序与改造前完全一致：名称 → 分类 → 状态 → 价格 → 库存 → 阈值 → SKU
        $name = $this->requireText($input['name'] ?? '', '商品名称必填');

        $categoryId = $this->intValue($input['category_id'] ?? 0);
        if ($categoryId <= 0 || !Category::existsById($categoryId)) {
            $this->fail('请选择有效分类');
        }

        $status = $this->requireInList(
            (string) ($input['status'] ?? Product::STATUS_DRAFT),
            Product::STATUSES,
            '状态无效'
        );

        $price = $this->requireNonNegativeFloat($input['price'] ?? 0, '价格不能为负');

        $stock = $this->requireNonNegativeInt($input['stock_quantity'] ?? 0, '库存不能为负');

        $thresholdRaw = $input['warning_threshold']
            ?? SettingsService::getInt('default_warning_threshold', 10);
        $threshold = $this->requireNonNegativeInt($thresholdRaw, '预警阈值不能为负');

        $data = [
            'name'              => $name,
            'category_id'       => $categoryId,
            'description'       => is_array($input['description'] ?? '') ? '' : (string) ($input['description'] ?? ''),
            'price'             => $price,
            'stock_quantity'    => $stock,
            'warning_threshold' => $threshold,
            'status'            => $status,
        ];

        $sku = $this->text($input['sku'] ?? '');
        if ($isCreate && $sku === '') {
            $this->fail('SKU 必填');
        }
        if ($sku !== '') {
            $data['sku'] = $sku;
        }

        return $data;
    }
}
