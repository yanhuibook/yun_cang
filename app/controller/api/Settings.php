<?php
namespace app\controller\api;

use app\service\OperationLogger;
use app\service\SettingsService;
use think\facade\Db;
use think\Request;
use think\Response;

class Settings
{
    public function index(): Response
    {
        return json(['code' => 0, 'data' => SettingsService::allWithDefaults()]);
    }

    public function save(Request $request): Response
    {
        $input = $request->post();
        $errors = SettingsService::validate($input);
        if ($errors) {
            return json(['code' => 422, 'message' => implode('；', $errors)], 422);
        }
        SettingsService::save($input);
        OperationLogger::log($request, 'settings.save', 'settings', null, ['keys' => array_keys($input)]);

        return json(['code' => 0, 'message' => '设置已保存']);
    }

    public function restoreDefaults(Request $request): Response
    {
        SettingsService::restoreDefaults();
        OperationLogger::log($request, 'settings.restore_defaults', 'settings', null, ['restored' => true]);

        return json(['code' => 0, 'message' => '已恢复默认设置']);
    }
}
