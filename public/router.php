<?php
// PHP 内置服务器（php think run）路由脚本。
// 已存在的静态文件直接返回，其余请求交给 ThinkPHP 入口 index.php。
if (is_file($_SERVER['DOCUMENT_ROOT'] . $_SERVER['SCRIPT_NAME'])) {
    return false;
}

require __DIR__ . '/index.php';
