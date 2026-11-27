<?php
return [
    'commands' => [
        'admin:bootstrap' => app\command\AdminBootstrap::class,
        'low-stock:email' => app\command\LowStockEmail::class,
        'operation-log:cleanup' => app\command\OperationLogCleanup::class,
        'migrate' => app\command\Migrate::class,
        'rule:scan' => app\command\RuleScan::class,
        'rule:grant' => app\command\RuleGrant::class,
    ],
];
