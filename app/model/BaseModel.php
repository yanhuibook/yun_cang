<?php
declare(strict_types=1);

namespace app\model;

use think\db\BaseQuery as Query;
use think\Model;
use think\model\concern\SoftDelete;

/**
 * 所有数据模型的基类。
 *
 * 职责：
 *   1. 审计字段自动写入：created_at / updated_at（本项目不用 TP 默认的 create_time/update_time）
 *   2. 软删除：deleted_at（NULL 表示未删除）
 *   3. 类型转换：子类用 $type 声明，读出来就是正确的 PHP 类型
 *   4. 统一 scopeActive()：显式表达「只看未删除的数据」
 *
 * 注意（S2 风险点）：软删除只对**走模型**的查询生效。
 * 现有 `Db::name(...)` 查询不感知 deleted_at，S6 改造时逐个接口换成模型，
 * 登录/鉴权链必须显式排除已软删除的管理员。
 */
abstract class BaseModel extends Model
{
    use SoftDelete;

    /** 自动写入时间戳 */
    protected $autoWriteTimestamp = true;

    /** 创建时间字段名 */
    protected $createTime = 'created_at';

    /** 更新时间字段名 */
    protected $updateTime = 'updated_at';

    /** 软删除字段名 */
    protected $deleteTime = 'deleted_at';

    /** 软删除「未删除」的标记值；null 表示 deleted_at IS NULL 即未删除 */
    protected $defaultSoftDelete = null;

    /** 默认主键；yc_settings 用 setting_key，在子类覆盖 */
    protected $pk = 'id';

    /**
     * 只看未删除的数据。
     *
     * 走模型的查询已由 SoftDelete 自动过滤，这里是显式写法，
     * 供 join/原生查询等无法自动生效的场景复用：
     *   Product::active()->paginate(...)
     */
    public function scopeActive(Query $query): void
    {
        $query->whereNull($this->getDeleteTimeField(true));
    }

    /** 按主键判断记录是否存在且未删除 */
    public static function existsById(int | string $id): bool
    {
        /** @var BaseModel $model */
        $model = new static();

        return static::where($model->getPk(), $id)->count() > 0;
    }
}
