<?php
declare(strict_types=1);

namespace app\service;

use app\exception\ApiException;
use app\support\ApiCode;
use Closure;
use think\db\Query;
use think\facade\Db;
use think\facade\Log;
use Throwable;

/**
 * 业务服务基类：列表查询 DSL + 事务模板。
 *
 * 子类只用声明式配置描述「能按什么筛、能按什么排」，具体 SQL 拼装与分页由基类负责：
 *
 *   protected array $filterRules = [
 *       'keyword'     => ['field' => 'p.name',        'type' => 'like'],
 *       'category_id' => ['field' => 'p.category_id', 'type' => 'eq-int', 'min' => 1],
 *       'status'      => ['field' => 'p.status',      'type' => 'enum', 'values' => ['draft']],
 *   ];
 *   protected array $sortRules = ['id' => 'p.id', 'stock' => 'p.stock_quantity'];
 *   protected string $defaultSort = 'p.id desc';
 *
 * 筛选规则语义（与 S2 之前的控制器手写逻辑保持一致：空值/非法值一律忽略，不报错）：
 *   like    —— 去首尾空白后非空：whereLike(field, '%kw%')
 *   eq-int  —— 取整后 >= min（默认 1）：where(field, int)
 *   eq      —— 去空白后非空：where(field, value)
 *   enum    —— 命中 values：where(field, value)
 *
 * 排序规则：请求参数 sort=键名、order=asc/desc；未命中的键名回落到 $defaultSort。
 */
abstract class BaseService
{
    /** @var array<string, array{field: string, type: string, min?: int, values?: list<string>}> */
    protected array $filterRules = [];

    /** @var array<string, string> 排序键 => 真实字段 */
    protected array $sortRules = [];

    /** 默认排序，形如 'p.id desc'；为空表示不排序 */
    protected string $defaultSort = '';

    /** 默认每页条数 */
    protected int $defaultPageSize = 10;

    /** 每页条数上限 */
    protected int $maxPageSize = 100;

    /**
     * 按规则把请求参数翻译成 where 条件。空值与非法值静默忽略（与改造前一致）。
     */
    public function applyFilters(Query $query, array $input): Query
    {
        foreach ($this->filterRules as $key => $rule) {
            $value = $input[$key] ?? null;
            $field = $rule['field'];

            switch ($rule['type']) {
                case 'like':
                    $keyword = is_scalar($value) ? trim((string) $value) : '';
                    if ($keyword !== '') {
                        $query->whereLike($field, '%' . $keyword . '%');
                    }
                    break;

                case 'eq-int':
                    $int = is_scalar($value) ? (int) $value : 0;
                    if ($int >= ($rule['min'] ?? 1)) {
                        $query->where($field, $int);
                    }
                    break;

                case 'eq':
                    $text = is_scalar($value) ? trim((string) $value) : '';
                    if ($text !== '') {
                        $query->where($field, $text);
                    }
                    break;

                case 'enum':
                    $text = is_scalar($value) ? (string) $value : '';
                    if (in_array($text, $rule['values'] ?? [], true)) {
                        $query->where($field, $text);
                    }
                    break;

                default:
                    // 未登记的类型不生效，避免静默生成意外条件
                    break;
            }
        }

        return $query;
    }

    /**
     * 按规则应用排序；不排序时返回原查询。
     */
    public function applySort(Query $query, array $input): Query
    {
        $key     = is_scalar($input['sort'] ?? null) ? (string) $input['sort'] : '';
        $order   = strtolower(is_scalar($input['order'] ?? null) ? (string) $input['order'] : '');
        $field   = $this->sortRules[$key] ?? null;

        if ($field !== null) {
            $direction = $order === 'asc' ? 'asc' : 'desc';

            return $query->order($field, $direction);
        }

        if ($this->defaultSort !== '') {
            [$defaultField, $defaultDirection] = array_pad(explode(' ', $this->defaultSort, 2), 2, 'desc');
            $query->order($defaultField, strtolower($defaultDirection) === 'asc' ? 'asc' : 'desc');
        }

        return $query;
    }

    /**
     * 列表查询：筛选 → 排序 → 分页，返回 list/total/page/page_size。
     *
     * @return array{list: array<int, mixed>, total: int, page: int, page_size: int}
     */
    public function list(Query $query, array $input, ?int $pageSize = null): array
    {
        $pageSize = $this->resolvePageSize($input, $pageSize);
        $page     = $this->resolvePage($input);

        $this->applyFilters($query, $input);
        $this->applySort($query, $input);

        $total = (int) (clone $query)->count();
        $rows  = $query->page($page, $pageSize)->select()->toArray();

        return [
            'list'      => $rows,
            'total'     => $total,
            'page'      => $page,
            'page_size' => $pageSize,
        ];
    }

    /**
     * 事务模板：Db::transaction 包装 + 异常归一。
     *
     * 业务异常原样抛出；其它异常记日志后转成 ApiException（HTTP 500），
     * 避免把 SQL 细节泄露给前端，同时保留排查线索。
     *
     * @template T
     * @param Closure():T $callback
     * @return T
     */
    public function transaction(Closure $callback)
    {
        try {
            return Db::transaction($callback);
        } catch (ApiException $e) {
            throw $e;
        } catch (Throwable $e) {
            Log::error(sprintf(
                '[service] 事务失败: %s @ %s:%d',
                $e->getMessage(),
                $e->getFile(),
                $e->getLine()
            ));

            throw new ApiException(ApiCode::BUSINESS_INVALID, '操作失败，请稍后重试', 500, $e);
        }
    }

    /** 请求页码，最小 1 */
    protected function resolvePage(array $input): int
    {
        $page = is_scalar($input['page'] ?? null) ? (int) $input['page'] : 1;

        return max(1, $page);
    }

    /** 每页条数：显式参数优先，其次请求 page_size，最后默认值，上限 maxPageSize */
    protected function resolvePageSize(array $input, ?int $pageSize = null): int
    {
        $size = $pageSize;
        if ($size === null) {
            $size = is_scalar($input['page_size'] ?? null) ? (int) $input['page_size'] : $this->defaultPageSize;
        }

        return max(1, min($this->maxPageSize, $size));
    }
}
