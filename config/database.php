<?php
// 数据库配置。prefix 固定为 yc_（表结构规约见 ARCHITECTURE-PLAN 4.4）：
// 查询侧不要手写前缀，Db::name('products') 与 leftJoin('categories c') 都会自动补。
return [
    'default' => 'mysql',
    'connections' => [
        'mysql' => [
            'type' => env('DB_TYPE', 'mysql'),
            'hostname' => env('DB_HOST', '127.0.0.1'),
            'database' => env('DB_NAME', 'yun_cang'),
            'username' => env('DB_USER', 'yun_cang_app'),
            'password' => env('DB_PASSWORD', ''),
            'hostport' => env('DB_PORT', '3306'),
            'charset' => env('DB_CHARSET', 'utf8mb4'),
            'prefix' => 'yc_',
            'debug' => env('APP_DEBUG', false),
        ],
    ],
];
