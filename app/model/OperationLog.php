<?php
declare(strict_types=1);

namespace app\model;

/**
 * 操作日志（yc_operation_logs）
 *
 * 审计表：只追加，不修改历史行。因此不写 updated_at（库里有 DB 默认值兜底）。
 */
class OperationLog extends BaseModel
{
    protected $name = 'operation_logs';

    /** 审计表：不自动写 updated_at */
    protected $updateTime = false;

    protected $type = [
        'id'        => 'integer',
        'admin_id'  => 'integer',
        'target_id' => 'integer',
    ];
}
