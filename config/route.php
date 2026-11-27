<?php
// 路由配置：必须返回数组（Route 构造里 array_merge 收到 null 会抛 TypeError）
// 其余默认值来自 think\Route 内部默认配置
return [
    'url_html_suffix'  => 'html',
    'url_common_param' => true,
    'url_lazy_route'   => false,
    'url_route_must'   => false,
];
