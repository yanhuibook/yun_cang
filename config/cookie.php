<?php
// Cookie 配置：缺失时 Cookie::__make 收到 null 触发 TypeError
return [
    'expire'   => 0,
    'path'     => '/',
    'domain'   => '',
    'secure'   => false,
    'httponly' => true,
    'samesite' => 'lax',
];
