<?php
// 日志配置：缺失时 Log 抛 Channel [file] not found 或 NULL driver
// File 驱动 path 留空时默认写入 runtime/log
return [
    'default'  => 'file',
    'channels' => [
        'file' => [
            'type'  => 'File',
            'path'  => '',
            'level' => [],
        ],
    ],
];
