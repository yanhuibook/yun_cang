<?php

return [
    'tools' => [
        'app_info' => true,
        'routes' => true,
        'schema' => true,
        'db_connections' => true,
        'commands' => true,
        'logs' => true,
        'last_error' => true,
        'config' => true,
        'execute_sql' => true,
        'run_php' => true,
        'format_code' => true,
        'get_absolute_url' => true,
        'log_summary'      => true,
        'probe_http'       => true,
        'explain_url'      => true,
        'inspect_addon'    => true,
        'db_backup'        => true,
        'inspect_template' => true,
    ],

    // 宿主项目自定义 MCP 工具类（须实现 ToolInterface）
    'custom_tools' => [],

    // HTTP 探测配置（probe_http 工具）：回环地址始终放行
    'probe' => [
        'allowed_hosts' => [],
        'timeout'       => 5,
        'max_body'      => 3000,
    ],

    'logs' => [
        'path'      => runtime_path('log'),
        'max_lines' => 500,
    ],

    'commands' => [
        'forbidden' => ['serve', 'clear', 'optimize', 'build', 'mcp:serve'],
    ],

    // 高危工具开关：生产环境建议关闭
    'security' => [
        'allow_execute_sql' => true,
        'allow_run_php'     => true,
    ],
];