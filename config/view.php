<?php
// 视图配置：ThinkPHP 8 只内置 Php 驱动（think\view\driver\Php）
// ThinkPHP 8 已不再附带 Think 模板驱动，模板请使用 PHP 原生语法
return [
    'type'          => 'php',
    'view_dir_name' => 'view',
    'view_path'     => app()->getRootPath() . 'view' . DIRECTORY_SEPARATOR,
    'view_suffix'   => 'html',
    'view_depr'     => DIRECTORY_SEPARATOR,
];
