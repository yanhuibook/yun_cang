<?php
// 全局中间件。
// 会话初始化必须在这里注册：Http 会在路由前加载本文件，
// 缺少 SessionInit 时 $request->session / think\Session 都拿不到 Store 实例。
return [
    \think\middleware\SessionInit::class,
];
