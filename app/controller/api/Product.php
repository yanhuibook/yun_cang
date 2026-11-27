<?php
declare(strict_types=1);

namespace app\controller\api;

use app\BaseController;
use app\model\Product as ProductModel;
use app\model\StockMovement;
use app\service\OperationLogger;
use app\service\ProductService;
use app\validate\ProductValidate;
use think\facade\Db;
use think\Request;
use think\Response;

/**
 * 商品接口。
 *
 * S2 改造点：
 *   - 响应统一走 BaseController::success()/fail()（前端契约：code / message / HTTP 状态码不变）
 *   - 列表筛选与分页由 ProductService（BaseService 的 DSL）负责
 *   - 入参校验交给 ProductValidate（文案与改造前逐字一致）
 *   - 读单条走模型（自动排除已软删除的行）；写操作仍用 Db 以保证写入行为不变
 */
class Product extends BaseController
{
    public function index(Request $request): Response
    {
        // 筛选（keyword/category_id/status）与分页交给 ProductService 的声明式规则，
        // 规则见 app/service/ProductService.php
        return $this->success((new ProductService())->paginate($request->get(), 10));
    }

    public function show(Request $request, int $id): Response
    {
        $product = ProductModel::where('id', $id)->find();
        if (!$product) {
            return $this->fail(404, '商品不存在');
        }

        return $this->success($product->toArray());
    }

    public function store(Request $request): Response
    {
        $validator = new ProductValidate();
        $data      = $validator->forCreate($request->post());
        $validator->assertSkuUnique($data['sku']);

        $id = (int) Db::name('products')->insertGetId($data);
        OperationLogger::log($request, 'product.create', 'product', $id, [
            'name' => $data['name'],
            'sku'  => $data['sku'],
        ]);

        return $this->success(['id' => $id]);
    }

    public function update(Request $request, int $id): Response
    {
        $existing = ProductModel::where('id', $id)->find();
        if (!$existing) {
            return $this->fail(404, '商品不存在');
        }

        $validator = new ProductValidate();
        $data      = $validator->forUpdate($request->post());

        $sku = $data['sku'] ?? null;
        if ($sku !== null && $sku !== (string) $existing->getAttr('sku')) {
            $validator->assertSkuUnique($sku, $id);
        }

        Db::name('products')->where('id', $id)->update($data);
        OperationLogger::log($request, 'product.update', 'product', $id, [
            'name' => $data['name'] ?? $existing->getAttr('name'),
        ]);

        return $this->success(null, '已更新');
    }

    public function delete(Request $request, int $id): Response
    {
        $existing = ProductModel::where('id', $id)->find();
        if (!$existing) {
            return $this->fail(404, '商品不存在');
        }

        // 保持物理删除：yc_products 的 uk_products_sku 是普通唯一索引，
        // 若改成软删除，被删商品会长期占住 SKU，删掉后无法用同一 SKU 重建。
        // 软删除要配合「唯一索引含 deleted_at」或改业务口径，属于独立补丁，不混在这次改造里。
        Db::name('products')->where('id', $id)->delete();
        OperationLogger::log($request, 'product.delete', 'product', $id, [
            'name' => $existing->getAttr('name'),
        ]);

        return $this->success(null, '已删除');
    }

    public function adjustStock(Request $request, int $id): Response
    {
        $product = ProductModel::where('id', $id)->find();
        if (!$product) {
            return $this->fail(404, '商品不存在');
        }

        $change = (int) $request->post('change_quantity', 0);
        $reason = trim((string) $request->post('reason', ''));
        if ($change === 0) {
            return $this->fail(422, '调整数量不能为 0');
        }
        if ($reason === '') {
            return $this->fail(422, '请填写调整原因');
        }

        $before = (int) $product->getAttr('stock_quantity');
        $after  = $before + $change;
        if ($after < 0) {
            return $this->fail(422, '库存不能为负数');
        }

        $adminId = $this->currentAdminId();
        (new ProductService())->transaction(function () use ($id, $adminId, $before, $after, $change, $reason) {
            Db::name('products')->where('id', $id)->update(['stock_quantity' => $after]);
            Db::name('stock_movements')->insert([
                'product_id'      => $id,
                'admin_id'        => $adminId,
                'change_quantity' => $change,
                'before_quantity' => $before,
                'after_quantity'  => $after,
                'reason'          => $reason,
                'created_at'      => date('Y-m-d H:i:s'),
            ]);
        });

        OperationLogger::log($request, 'stock.adjust', 'product', $id, [
            'change' => $change,
            'after'  => $after,
        ]);

        return $this->success(['stock_quantity' => $after]);
    }

    public function movements(Request $request, int $id): Response
    {
        $rows = StockMovement::where('product_id', $id)
            ->order('id', 'desc')
            ->limit(100)
            ->select()
            ->toArray();

        return $this->success($rows);
    }
}
