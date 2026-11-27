<?php
namespace app\controller;

use think\Response;

class AdminEntry
{
    public function index(): Response
    {
        $dist = public_path() . 'admin/dist/index.html';
        if (!is_file($dist)) {
            return response('管理后台尚未构建，请先在 public/admin 执行 npm install && npm run build。', 503);
        }
        return response(file_get_contents($dist), 200, ['Content-Type' => 'text/html; charset=utf-8']);
    }
}
