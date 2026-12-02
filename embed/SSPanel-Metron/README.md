# SSPanel-Metron AppleAuto 适配

共享账号页保留 Metron 原版卡片、会员等级、隐藏密码与点击复制方式。每次打开或手动刷新页面时，服务器请求 AppleAuto 分享 API，按邮箱更新密码。不使用 JS、定时刷新或新的浏览器 API。首页与教程页共用同一请求服务，首页已处理空账号列表。

## 安装 / 升级

1. 备份面板，将本目录下 `src`、`resources`、`app` 中的文件按相对路径复制到面板目录。控制器是完整适配文件；面板已有定制时，只合并 `apple()`、`sharedAccounts()`、首页账号赋值及教程页 `apple_accounts` 相关改动，保留原有其他功能。
2. 将 `config/appleauto.example.php` 中的两项配置合并到面板已有的 `config/.metron_setting.php`。文件已处于 PHP 模式时，不要再加 `<?php`。旧版在控制器中设置的分享 URL、Origin 已迁移至配置文件，不再在控制器中填写。
3. AppleAuto 分享页面须启用且未过期，API 白名单须允许所填 Origin。分享密码有特殊字符时须 URL 编码。这里使用分享 API，不使用任务容器的全局 API_KEY。
4. 在面板 `app/routes.php` 的原有 `/user` 登录路由组中，将原来指向 `MetronController::SharedAccount` 的 `/shared_account` 路由替换为：

   ```php
   $this->get('/shared_account', App\Controllers\UserController::class . ':sharedAccounts');
   ```

   也可以用 `require __DIR__ . '/appleauto_routes.php';` 替换原路由行，二选一，不要同时使用或重复注册，不要放在登录路由组外。
5. 保留 `shared_account` 下的 AppleID 配置，`show`、`shared_account_enable` 应为 `true`。每个账号的 `account` 应与 API 返回的 `username` 一致；名称、会员门槛、`hidepawd` 等设置保持原值。若之前曾在配置文件中追加 AppleAuto 网络请求的立即执行函数，移除该段旧请求代码，其他配置保留。
6. 清除 Smarty 编译缓存；如 PHP OPcache 不自动检查文件变化，重载 PHP。登录符合原有会员等级的用户，打开 `/user/shared_account` 验证。

无需新增依赖、数据库迁移或重建 AppleAuto 镜像。PHP 需开启 `allow_url_fopen` 并能够验证 HTTPS 证书。若面板自身通过镜像部署，需要将适配文件放入面板镜像或持久化目录。

## 行为与限制

- 分享 API 请求验证 TLS、携带 Origin、超时 5 秒、不跟随重定向，校验 HTTP 状态和 JSON，只取正常且账号密码有效的记录。
- 共享页按邮箱匹配（忽略大小写和首尾空格），不使用第一条密码替换所有账号；不改变其他共享账号类型。
- API 失败、账号异常或未匹配时显示获取失败提示，不沿用配置中的旧密码；共享页面响应禁止缓存。
- 首页 `display_ios_class`、`display_ios_topup` 保持原来含义；动态账号放入 `ios_account`、`ios_password`，空列表返回空字符串。
- 教程页仍使用原有 `ios_class` 权限控制，账号密码输出作 HTML 转义。
- 不会触发 Apple 登录、解锁或改密。原面板“检测账号”仍属于独立逻辑，不在此次适配范围内；动态密码账号建议将 `check` 设置为 `false`，避免检测配置中的旧密码。
- 之前的 60 秒刷新 JS 和 `/user/appleauto/accounts` 路由均不再使用，应移除其引用。

该目录只包含 AppleAuto 适配，不引入客户端登录 API、ClientTokenSecurity 或专用 Clash/Mihomo 订阅方案。测试在本地独立运行，不需要复制测试文件到面板。
