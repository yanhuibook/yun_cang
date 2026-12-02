<?php
// PHP 内置服务器（php think run）路由脚本：
// 已存在的静态文件直接返回；缺失的静态资源返回 404（不交给框架产生 500）；
// 其余请求交给 ThinkPHP 入口 index.php。
$path = $_SERVER['DOCUMENT_ROOT'] . $_SERVER['SCRIPT_NAME'];
if (is_file($path)) {
    return false;
}
// 带扩展名的请求视为静态资源，文件不存在就 404，避免落到路由层被当控制器解析。
if (preg_match('/\.[a-zA-Z0-9]+$/', $_SERVER['SCRIPT_NAME'])) {
    http_response_code(404);
    return true;
}

require __DIR__ . '/index.php';
