<?php
declare(strict_types=1);

namespace app;

use app\support\ApiCode;
use think\db\Query;
use think\Request;
use think\Response;
use think\facade\Session;

/**
 * 所有业务控制器的基类。
 *
 * 约定（S2 起强制）：
 *   1. 响应统一走 success()/fail()，控制器里不再写裸 `return json([...])`
 *   2. 列表统一走 paginate()，返回 list/total/page/page_size 四件套
 *   3. 控制器只「读上下文」（currentAdminId()），不直接操作 Session 的写入与销毁
 *
 * 前端契约（resources/admin/src/api.js）：只判断 `res.ok`、读 `data`，失败时读 `message`。
 * 所以成功响应可以不带 message，失败响应必须有 message；code 取值保持与 S2 之前一致
 * （历史用法里它等于 HTTP 状态码，如 422/401/404/419）。
 */
abstract class BaseController
{
    /**
     * 成功响应：{code:0, message?, data?}
     *
     * @param mixed  $data    响应数据；为 null 时不下发 data 字段（与改造前一致）
     * @param string $message 提示文案；为空时不下发 message 字段
     */
    protected function success($data = null, string $message = ''): Response
    {
        $payload = ['code' => ApiCode::SUCCESS];

        if ($message !== '') {
            $payload['message'] = $message;
        }
        if ($data !== null) {
            $payload['data'] = $data;
        }

        return json($payload);
    }

    /**
     * 失败响应：{code, message}
     *
     * @param int         $code      业务码（历史用法即 HTTP 状态码：401/404/419/422）
     * @param string      $message   文案；为空时取 ApiCode 登记的默认文案
     * @param int|null    $httpStatus 不给时按 HttpStatus 映射（4xx 原样使用）
     */
    protected function fail(int $code, string $message = '', ?int $httpStatus = null): Response
    {
        $status = $httpStatus ?? ApiCode::httpStatus($code);

        return json(['code' => $code, 'message' => ApiCode::message($code, $message)], $status);
    }

    /**
     * 分页查询 → ['list' => [...], 'total' => n, 'page' => n, 'page_size' => n]
     *
     * 调用方负责先拼好 where/field/order，再交给本方法执行 count + page。
     * 页码由请求的 page 参数决定（最小 1），与改造前的各列表接口一致。
     *
     * @param Query        $query    已拼好条件的查询器
     * @param int          $pageSize 每页条数
     * @param Request|null $request  不给时取当前请求
     *
     * @return array{list: array<int, mixed>, total: int, page: int, page_size: int}
     */
    protected function paginate(Query $query, int $pageSize = 10, ?Request $request = null): array
    {
        $request ??= request();
        $pageSize = max(1, $pageSize);
        $page     = $this->pageNumber($request);

        $total = (int) (clone $query)->count();
        $rows  = $query->page($page, $pageSize)->select()->toArray();

        return [
            'list'      => $rows,
            'total'     => $total,
            'page'      => $page,
            'page_size' => $pageSize,
        ];
    }

    /** 请求的页码，最小 1 */
    protected function pageNumber(?Request $request = null): int
    {
        $request ??= request();

        return max(1, (int) $request->get('page', 1));
    }

    /** 当前登录管理员 id；未登录返回 0 */
    protected function currentAdminId(): int
    {
        return (int) Session::get('admin_id', 0);
    }

    /** 当前登录管理员用户名；未登录返回空串 */
    protected function currentAdminName(): string
    {
        return (string) Session::get('admin_username', '');
    }
}
