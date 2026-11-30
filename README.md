# 云仓商品与库存管理平台 (yun_cang)

ThinkPHP 8 + MySQL 8.4 + Vue 3 (Vite 5, Element Plus 2.13.2) 的商品与库存管理平台。

## 目录结构

```
app/                     ThinkPHP 应用代码
  BaseController.php     控制器基类，统一成功/失败响应与分页返回
  common.php             全局通用辅助函数（时间、字符串、数组）
  middleware.php         全局中间件注册（会话初始化）
  provider.php           容器绑定，注册全局异常处理
  command/               控制台命令（管理员引导、低库存邮件、日志清理、迁移、权限扫描与授权）
  controller/            公开站点与管理后台入口控制器
  exception/             业务异常类与全局异常处理器
  middleware/            管理员鉴权等应用中间件
  model/                 数据模型
  service/               业务服务（设置、日志、邮件、权限、商品）
  support/               支撑类（统一业务码、权限节点解析）
  validate/              请求校验
config/                  ThinkPHP 配置
route/                   路由定义
public/                  站点入口与前端构建产物目录
  admin/                 管理后台 SPA 构建产物（仅 dist/）
resources/admin/         管理后台 SPA 源码（Vue 3 + Vite 5）
database/schema.sql      MySQL 建表与分类种子数据
database/migrations/     增量迁移 SQL 与应用记录
view/                    公开站点模板（ThinkPHP 视图目录）
phpstan.neon             PHPStan 静态分析配置
.env.example             环境变量占位示例（仅占位，不含真实密钥）
```

> 说明：ThinkPHP 8 的目录约定以官方文档为准。本脚手架按常见约定组织，若与所用版本存在差异，请以官方文档调整。

## 环境要求

- PHP 8.0+（启用 pdo_mysql、mbstring、openssl）
- MySQL 8.4
- Node.js 18+（构建管理后台）
- Composer（安装 ThinkPHP 依赖）

## 初始化步骤

1. 复制环境变量示例并填写本地值（不要提交 `.env`）：

   ```bash
   cp .env.example .env
   ```

   在 `.env` 中填写数据库连接（应用专用账号 `yun_cang_app`，不要使用 root）与 SMTP 凭据。

2. 安装后端依赖：

   ```bash
   composer install
   ```

3. 创建数据库并导入结构（手动执行，不会自动迁移）：

   ```sql
   CREATE DATABASE yun_cang CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'yun_cang_app'@'127.0.0.1' IDENTIFIED BY '<本地强密码>';
   GRANT ALL PRIVILEGES ON yun_cang.* TO 'yun_cang_app'@'127.0.0.1';
   FLUSH PRIVILEGES;
   ```

   ```bash
   mysql -u yun_cang_app -p yun_cang < database/schema.sql
   ```

4. 一次性创建首个管理员（仅当 admins 表为空时允许）：

   ```bash
   php think admin:bootstrap
   ```

   命令会提示输入用户名与密码，密码输入不回显，使用 `password_hash(PASSWORD_DEFAULT)` 存储哈希，不打印、不记录明文。若终端不支持隐藏输入，请改用安全的手动方式：在本地 PHP 交互环境执行 `password_hash('你的强密码', PASSWORD_DEFAULT)`，将得到的哈希通过受控 SQL 客户端写入 `admins.password_hash`，并确保不把明文写入任何文件或日志。

5. 构建管理后台：

   ```bash
   cd public/admin
   npm install
   npm run build
   ```

   构建产物输出到 `public/admin/dist`，由 ThinkPHP 在 `/admin` 路径下提供静态资源。

6. 启动开发服务器：

   ```bash
   php think run
   ```

   公开站点：`http://127.0.0.1:8000/`，管理后台：`http://127.0.0.1:8000/admin/login`。

## 安全说明

- 管理后台无自助注册；仅通过一次性 CLI 引导创建首个管理员。
- 登录使用同源服务端会话，登录后轮换会话 ID，登出销毁会话；Cookie 设置 HttpOnly 与 SameSite=Lax。
- 所有已认证的写操作要求 CSRF 令牌（请求头 `X-CSRF-Token`）。
- 前端不在 localStorage 保存明文密码或会话密钥。
- 公开首页仅展示四个聚合计数（商品总数、分类数、在售商品、库存预警）。**库存预警计数为聚合信号，按需求公开，可能间接反映库存紧张程度，请知悉该信息暴露。** 公开页面不展示商品行、SKU、精确库存、管理员或用户级数据。
- `.env.example` 仅含占位值；不要提交真实 `.env`、数据库密码或 SMTP 密码。

## 定时任务

### 每日低库存邮件（09:00 本地时间）

```bash
php think low-stock:email
```

仅当 `notification_enabled` 与 `low_stock_email_enabled` 均为 true 且收件人非空时发送；无低库存商品或无收件人时跳过。若 `MAIL_PASSWORD` 为空或未设置，记录警告并跳过发送，不崩溃。

Linux crontab 示例（不自动创建）：

```cron
0 9 * * * cd /path/to/yun_cang && php think low-stock:email >> /path/to/yun_cang/runtime/low-stock-email.log 2>&1
```

Windows 计划任务示例（不自动创建）：

```
程序: C:\php\php.exe
参数: think low-stock:email
起始于: C:\path\to\yun_cang
触发器: 每天 09:00
```

### 操作日志清理（03:00 本地时间）

```bash
php think operation-log:cleanup
```

删除早于 `operation_log_retention_days`（默认 90 天）的 `operation_logs` 行。

Linux crontab 示例：

```cron
0 3 * * * cd /path/to/yun_cang && php think operation-log:cleanup >> /path/to/yun_cang/runtime/operation-log-cleanup.log 2>&1
```

Windows 计划任务示例：

```
程序: C:\php\php.exe
参数: think operation-log:cleanup
起始于: C:\path\to\yun_cang
触发器: 每天 03:00
```

## 邮件环境变量

`.env.example` 中提供以下占位项（仅占位，不含真实密钥）：

```
MAIL_HOST=smtp.example.com
MAIL_PORT=465
MAIL_USERNAME=replace-with-sender
MAIL_PASSWORD=replace-with-app-password
MAIL_FROM_ADDRESS=noreply@example.com
MAIL_FROM_NAME=云仓库存平台
MAIL_ENCRYPTION=ssl
```

邮件发送实现依赖所选 SMTP 库；本脚手架未内置第三方邮件库，请在 `app/service/MailService.php` 中按所选库（如 PHPMailer）实现发送逻辑，并从环境变量读取凭据。

## 未验证事项

- 本脚手架未执行任何命令、未连接数据库、未安装依赖、未运行测试。
- ThinkPHP 8 的具体目录/路由约定、Element Plus 2.13.2 的 API 细节请以官方文档为准。
