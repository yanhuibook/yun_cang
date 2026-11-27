<?php
/**
 * 容器绑定（ThinkPHP 8 的 provider.php，App::__construct 会 include 本文件）。
 *
 * 注意：TP8 不读取 config/app.php 的 exception_handle（那是 TP5 的约定），
 * 要替换全局异常处理必须在这里绑定 think\exception\Handle。
 */
return [
    'think\exception\Handle' => \app\exception\Handler::class,
];
