# AppleAuto 共享账号

使用原版共享账号页面外观。打开或手动刷新页面时，服务器请求分享 API 并按邮箱更新密码；不使用 JS 或定时刷新。首页、教程页共用同一服务，首页已处理空账号列表。

在已有 `config/.metron_setting.php` 中添加：

```php
$_MT['appleauto_share_url'] = 'https://apple.example.com/shareapi/分享码';
$_MT['appleauto_share_origin'] = 'https://panel.example.com';
```

有分享密码时，URL 编码后追加到 URL 末尾。AppleAuto 的 API 白名单需要允许所填 Origin。保留原有 `shared_account`、账号名称、会员等级、`hidepawd` 等配置，AppleID 中的 `account` 应与 API 返回的邮箱一致。只取 API 中状态正常的记录；获取失败或匹配失败时显示获取失败提示，不沿用配置密码。

若之前在配置文件中加入了调用 AppleAuto 的立即执行函数，请移除该段请求代码，避免重复请求。其他配置保留。旧版定时刷新的 JS 和刷新路由均不再使用。

升级后清理 Smarty 编译缓存，必要时重载 PHP OPcache。无需新依赖或数据库迁移。生产环境的配置文件被 Git 忽略，拉取代码不会自动添加新配置项，需要手动添加上面两项。

安装时将代码文件按相对路径放入面板，已有定制请合并 AppleAuto 相关方法和赋值。`app/routes.php` 中共享账号路由应指向 `UserController::sharedAccounts`，保持位于原有 `/user` 登录路由组内，不要重复注册。配置示例只合并 AppleAuto 的两项配置，不要覆盖已有生产配置。

本目录仅提供 AppleAuto 适配，不包含客户端 API、令牌撤销或专用订阅方案。密码、两步验证等原有保存逻辑保持 Metron 原版，不依赖 ClientTokenSecurity。
