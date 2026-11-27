<?php
declare(strict_types=1);

namespace app\controller\api;

use app\BaseController;
use app\service\OperationLogger;
use app\service\SettingsService;
use app\validate\SettingsValidate;
use think\Request;
use think\Response;

/**
 * 系统设置接口。
 *
 * S2 改造点：响应走 BaseController，入参校验交给 SettingsValidate
 * （多条错误仍用「；」拼接成一条 message，HTTP 422 / body.code 422 与改造前一致）。
 */
class Settings extends BaseController
{
    public function index(): Response
    {
        return $this->success(SettingsService::allWithDefaults());
    }

    public function save(Request $request): Response
    {
        $input = $request->post();

        (new SettingsValidate())->validateOrFail($input);
        SettingsService::save($input);
        OperationLogger::log($request, 'settings.save', 'settings', null, ['keys' => array_keys($input)]);

        return $this->success(null, '设置已保存');
    }

    public function restoreDefaults(Request $request): Response
    {
        SettingsService::restoreDefaults();
        OperationLogger::log($request, 'settings.restore_defaults', 'settings', null, ['restored' => true]);

        return $this->success(null, '已恢复默认设置');
    }
}
