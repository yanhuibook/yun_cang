<?php
// 缓存配置：缺失时 ThinkPHP 抛 Unable to resolve NULL driver for [think\Cache]
// File 驱动 path 留空时默认写入 runtime/cache
return [
    'default' => 'file',
    'stores'  => [
        'file' => [
            'type'   => 'File',
            'prefix' => '',
            'expire' => 0,
        ],
    ],
];
