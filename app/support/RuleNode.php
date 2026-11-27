<?php
declare(strict_types=1);

namespace app\support;

use ReflectionClass;
use ReflectionMethod;
use think\helper\Str;

/**
 * 权限节点命名与注解解析（扫描命令与运行时中间件共用同一套规则）。
 *
 * 节点格式：<控制器> / <方法>，都转成 snake_case，例如
 *   app\controller\api\Product::index   → product/index
 *   app\controller\api\Settings::restoreDefaults → settings/restore_defaults
 *
 * 注解（写在方法或类的 docblock 里）：
 *   @auth false    —— 不校验权限节点（仍要求已登录，由中间件保证）
 *   @title 商品列表 —— 节点标题（菜单展示用，缺省用节点名）
 */
final class RuleNode
{
    /** 控制器目录（相对 app/） */
    public const API_DIR = 'api';

    /**
     * 请求里的控制器标识（如 'api/Product'）→ 控制器类名
     */
    public static function controllerClass(string $controller): string
    {
        if ($controller === '') {
            return '';
        }

        return 'app\\controller\\' . str_replace('/', '\\', trim($controller, '/'));
    }

    /**
     * 请求里的控制器标识 → 节点前缀（'api/Product' → 'product'）
     */
    public static function controllerKey(string $controller): string
    {
        $class = self::controllerClass($controller);
        if ($class === '') {
            return '';
        }

        return Str::snake(class_basename($class));
    }

    /**
     * 控制器标识 + 方法名 → 权限节点
     */
    public static function node(string $controller, string $action): string
    {
        $key = self::controllerKey($controller);
        if ($key === '' || $action === '') {
            return '';
        }

        return $key . '/' . Str::snake($action);
    }

    /**
     * 该控制器方法是否声明了 @auth false（不校验权限节点）。
     */
    public static function isExempt(string $controller, string $action): bool
    {
        $class = self::controllerClass($controller);
        if ($class === '' || !class_exists($class)) {
            return false;
        }

        try {
            $refClass = new ReflectionClass($class);
        } catch (\ReflectionException) {
            return false;
        }

        if (self::hasNoAuth($refClass->getDocComment() ?: '')) {
            return true;
        }

        if (!method_exists($class, $action)) {
            return false;
        }

        return self::hasNoAuth((string) (new ReflectionMethod($class, $action))->getDocComment());
    }

    /**
     * 从反射方法上取节点标题（@title），没有则回落到节点名。
     */
    public static function title(ReflectionMethod $method, string $fallback): string
    {
        $doc = $method->getDocComment() ?: '';
        if (preg_match('/@title\s+([^\r\n*]+)/u', $doc, $m) === 1) {
            $title = trim($m[1]);
            if ($title !== '') {
                return $title;
            }
        }

        return $fallback;
    }

    /**
     * 节点类型：index 视为菜单入口（menu），其余为操作（action）。
     */
    public static function type(string $action): string
    {
        return $action === 'index' ? 'menu' : 'action';
    }

    private static function hasNoAuth(string $doc): bool
    {
        return preg_match('/@auth\s+false/i', $doc) === 1;
    }
}
