<?php
namespace app\controller\api;

use app\service\OperationLogger;
use app\service\SettingsService;
use think\facade\Db;
use think\facade\Session;
use think\Request;
use think\Response;

class Product
{
    public function index(Request $request): Response
    {
        $page = max(1, (int) $request->get('page', 1));
        $pageSize = 10;
        $query = Db::name('products')->alias('p')
            ->leftJoin('categories c', 'c.id = p.category_id')
            ->field('p.*, c.name AS category_name');

        $keyword = trim((string) $request->get('keyword', ''));
        if ($keyword !== '') {
            $query->whereLike('p.name', '%' . $keyword . '%');
        }
        $categoryId = (int) $request->get('category_id', 0);
        if ($categoryId > 0) {
            $query->where('p.category_id', $categoryId);
        }
        $status = (string) $request->get('status', '');
        if (in_array($status, ['draft', 'on_sale', 'off_sale'], true)) {
            $query->where('p.status', $status);
        }

        $total = (clone $query)->count();
        $rows = $query->order('p.id', 'desc')->page($page, $pageSize)->select()->toArray();

        return json([
            'code' => 0,
            'data' => [
                'list' => $rows,
                'total' => (int) $total,
                'page' => $page,
                'page_size' => $pageSize,
            ],
        ]);
    }

    public function show(Request $request, int $id): Response
    {
        $row = Db::name('products')->where('id', $id)->find();
        if (!$row) {
            return json(['code' => 404, 'message' => '商品不存在'], 404);
        }
        return json(['code' => 0, 'data' => $row]);
    }

    public function store(Request $request): Response
    {
        $data = $this->validateInput($request, true);
        if (isset($data['error'])) {
            return json(['code' => 422, 'message' => $data['error']], 422);
        }

        if (Db::name('products')->where('sku', $data['sku'])->find()) {
            return json(['code' => 422, 'message' => 'SKU 已存在'], 422);
        }

        $id = Db::name('products')->insertGetId($data);
        OperationLogger::log($request, 'product.create', 'product', $id, ['name' => $data['name'], 'sku' => $data['sku']]);

        return json(['code' => 0, 'data' => ['id' => $id]]);
    }

    public function update(Request $request, int $id): Response
    {
        $existing = Db::name('products')->where('id', $id)->find();
        if (!$existing) {
            return json(['code' => 404, 'message' => '商品不存在'], 404);
        }
        $data = $this->validateInput($request, false);
        if (isset($data['error'])) {
            return json(['code' => 422, 'message' => $data['error']], 422);
        }
        if (isset($data['sku']) && $data['sku'] !== $existing['sku']) {
            if (Db::name('products')->where('sku', $data['sku'])->where('id', '<>', $id)->find()) {
                return json(['code' => 422, 'message' => 'SKU 已存在'], 422);
            }
        }
        Db::name('products')->where('id', $id)->update($data);
        OperationLogger::log($request, 'product.update', 'product', $id, ['name' => $data['name'] ?? $existing['name']]);

        return json(['code' => 0, 'message' => '已更新']);
    }

    public function delete(Request $request, int $id): Response
    {
        $existing = Db::name('products')->where('id', $id)->find();
        if (!$existing) {
            return json(['code' => 404, 'message' => '商品不存在'], 404);
        }
        Db::name('products')->where('id', $id)->delete();
        OperationLogger::log($request, 'product.delete', 'product', $id, ['name' => $existing['name']]);

        return json(['code' => 0, 'message' => '已删除']);
    }

    public function adjustStock(Request $request, int $id): Response
    {
        $product = Db::name('products')->where('id', $id)->find();
        if (!$product) {
            return json(['code' => 404, 'message' => '商品不存在'], 404);
        }
        $change = (int) $request->post('change_quantity', 0);
        $reason = trim((string) $request->post('reason', ''));
        if ($change === 0) {
            return json(['code' => 422, 'message' => '调整数量不能为 0'], 422);
        }
        if ($reason === '') {
            return json(['code' => 422, 'message' => '请填写调整原因'], 422);
        }
        $before = (int) $product['stock_quantity'];
        $after = $before + $change;
        if ($after < 0) {
            return json(['code' => 422, 'message' => '库存不能为负数'], 422);
        }

        Db::transaction(function () use ($id, $request, $before, $after, $change, $reason) {
            Db::name('products')->where('id', $id)->update(['stock_quantity' => $after]);
            Db::name('stock_movements')->insert([
                'product_id' => $id,
                'admin_id' => (int) Session::get('admin_id', 0),
                'change_quantity' => $change,
                'before_quantity' => $before,
                'after_quantity' => $after,
                'reason' => $reason,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        });

        OperationLogger::log($request, 'stock.adjust', 'product', $id, ['change' => $change, 'after' => $after]);

        return json(['code' => 0, 'data' => ['stock_quantity' => $after]]);
    }

    public function movements(Request $request, int $id): Response
    {
        $rows = Db::name('stock_movements')->where('product_id', $id)->order('id', 'desc')->limit(100)->select()->toArray();
        return json(['code' => 0, 'data' => $rows]);
    }

    private function validateInput(Request $request, bool $isCreate): array
    {
        $name = trim((string) $request->post('name', ''));
        if ($name === '') {
            return ['error' => '商品名称必填'];
        }
        $categoryId = (int) $request->post('category_id', 0);
        if ($categoryId <= 0 || !Db::name('categories')->where('id', $categoryId)->find()) {
            return ['error' => '请选择有效分类'];
        }
        $status = (string) $request->post('status', 'draft');
        if (!in_array($status, ['draft', 'on_sale', 'off_sale'], true)) {
            return ['error' => '状态无效'];
        }
        $price = (float) $request->post('price', 0);
        if ($price < 0) {
            return ['error' => '价格不能为负'];
        }
        $stock = (int) $request->post('stock_quantity', 0);
        if ($stock < 0) {
            return ['error' => '库存不能为负'];
        }
        $threshold = (int) $request->post('warning_threshold', SettingsService::getInt('default_warning_threshold', 10));
        if ($threshold < 0) {
            return ['error' => '预警阈值不能为负'];
        }

        $data = [
            'name' => $name,
            'category_id' => $categoryId,
            'description' => (string) $request->post('description', ''),
            'price' => $price,
            'stock_quantity' => $stock,
            'warning_threshold' => $threshold,
            'status' => $status,
        ];

        $sku = trim((string) $request->post('sku', ''));
        if ($isCreate && $sku === '') {
            return ['error' => 'SKU 必填'];
        }
        if ($sku !== '') {
            $data['sku'] = $sku;
        }

        return $data;
    }
}
