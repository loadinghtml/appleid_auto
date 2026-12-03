# SSPanel-Metron 首次接入 AppleAuto

本说明适用于已安装 SSPanel-Metron、首次接入 AppleAuto 的站点。共享账号页使用 Metron 原版卡片，打开或手动刷新页面时获取最新密码，保留会员等级、隐藏密码和点击复制方式。

## 1. 准备 AppleAuto 分享 API

先部署并配置好 AppleAuto，确认需要分享的账号已启用、检查状态正常，再创建分享页面。

- 启用分享页面，确认未过期。
- 将面板来源地址加入分享 API 白名单，例如 `https://panel.example.com`。来源包含协议、域名及非默认端口，不含路径。
- 记录完整的分享 API 地址，例如 `https://apple.example.com/shareapi/分享码`。
- 如设置了分享密码，将密码 URL 编码后追加到地址末尾：`https://apple.example.com/shareapi/分享码/分享密码`。

这里填写分享 API 地址，不是 `/share/` 页面地址，也不使用任务容器的全局 `API_KEY`。

## 2. 安装适配文件

以本目录为起点，将以下 8 个文件按相对路径复制到 Metron 面板根目录：

| 文件 | 用途 |
| --- | --- |
| `src/Services/AppleAuto.php` | 统一请求分享 API |
| `src/Controllers/UserController.php` | 获取账号、渲染共享页面及处理首页空列表 |
| `src/Controllers/MetronController.php` | 校验账号检测权限并获取当前密码 |
| `src/Services/AppleAccountCheck.php` | 执行 Apple 账号检测，验证 TLS 并处理异常 |
| `app/routes.php` | 注册共享账号页面路由 |
| `resources/views/metron/user/shared_account.tpl` | 原版共享账号页面 |
| `resources/views/metron/user/tutorial/iOS/Shadowrocket.tpl` | iOS 教程模板 |
| `resources/views/metron/user/tutorial/iOS/Quantumult.tpl` | Quantumult 教程模板 |

覆盖前备份面板对应文件。控制器和路由均为完整文件；如果面板已经有其他定制，请合并 AppleAuto 相关方法、赋值和路由，保留站点自身功能。

共享页面路由已经包含在提供的 `app/routes.php` 中，无需再次添加。手动合并时，在原有 `/user` 登录路由组内，将 `/shared_account` 原路由替换为：

```php
$this->get('/shared_account', App\Controllers\UserController::class . ':sharedAccounts');
```

同一路径只注册一次，保持原有登录中间件。

## 3. 配置分享 API

在面板实际使用的 `config/.metron_setting.php` 中添加以下两项，并替换为自己的地址。注意文件名开头有点；文件已处于 PHP 模式时不要再次添加 `<?php`。

```php
$_MT['appleauto_share_url'] = 'https://apple.example.com/shareapi/分享码';
$_MT['appleauto_share_origin'] = 'https://panel.example.com';
```

`appleauto_share_origin` 必须与第 1 步的白名单一致。分享地址和 Origin 统一在这里配置，`AppleAuto.php` 中无需填写。

`config/.metron_setting.example.php` 是配置示例，不会自动替代实际配置文件；只合并所需配置，不要用示例整份覆盖站点配置。

## 4. 配置共享账号

在同一配置文件的 `shared_account` 中配置 AppleID。下面是一个示例；已有其他共享账号时，保留其他分组，只调整 AppleID 部分。

```php
$_MT['shared_account_enable'] = true;
$_MT['shared_account'] = [
    'AppleID' => [
        'show' => true,
        [
            'name' => 'iOS 共享账号',
            'account' => 'apple@example.com',
            'passwd' => '暂时无法获取密码，请稍后刷新',
            'class' => 1,
            'check' => false,
            'hidepawd' => true,
        ],
    ],
];
```

- `account`：填写 AppleAuto 分享 API 中对应的 `username`，按邮箱匹配，忽略大小写和首尾空格。
- `passwd`：不需要手动填写真实密码，渲染页面时由 AppleAuto 数据替换。
- `class`：允许查看该账号的最低会员等级，示例为 1 级。
- `hidepawd`：`true` 时显示原版“点击复制后在密码框粘贴”，`false` 时直接显示密码。
- `check`：`false` 时隐藏“检测账号”并禁止直接请求；设为 `true` 时，达到该账号等级的会员可主动检测。启用 AppleAuto 时，检测会按邮箱重新获取最新密码，不会提交配置中的旧密码。检测属于 Apple 登录请求，不会执行解锁或改密。

多个 AppleID 可在该分组内继续添加账号数组，每项分别设置邮箱、名称和权限。程序按邮箱匹配，不会将第一条密码应用到所有账号。

Shadowrocket 和 Quantumult 教程页保留原版布局、`ios_class` 和试用会员限制。配置分享 API 后使用返回的第一个正常账号；未配置分享 API 时保留原有静态教程账号功能。

## 5. 检查运行环境并验证

沿用面板现有 PHP 环境，无需安装新依赖、修改数据库或重新构建 AppleAuto 镜像。PHP 需要开启 `allow_url_fopen`，账号检测使用面板原有的 cURL 扩展；服务器需能访问 AppleAuto 和 Apple 并正常验证 HTTPS 证书。

安装后清除 Smarty 编译缓存；若 PHP OPcache 不自动检查文件变更，重载 PHP 服务。如果面板通过容器部署，将文件放入面板的持久化目录或更新面板镜像。

使用满足账号等级要求的会员登录，打开 `https://panel.example.com/user/shared_account`，确认账号卡片和复制密码功能正常。AppleAuto 更新密码后，手动刷新此页面即可重新获取。

需要排查连接时，可在面板服务器执行下面的请求，将地址换成自己的配置。返回数据含真实密码，请勿公开请求结果。

```bash
curl -i \
  -H 'Origin: https://panel.example.com' \
  'https://apple.example.com/shareapi/分享码'
```

- 返回 `403`：检查分享是否启用、是否过期、Origin 白名单和分享密码。
- 返回账号列表但页面未获取到密码：检查配置邮箱是否匹配，账号是否处于正常状态。
- 请求失败：检查网络、PHP `allow_url_fopen` 和 CA 证书。保持 HTTPS 证书验证开启。

分享 API 请求超时为 5 秒。获取失败、账号异常或未匹配时显示失败提示，不使用配置中的旧密码；首页空列表显示空账号密码。共享页面禁止缓存，不使用 JS 定时刷新。仅浏览页面不会触发 Apple 登录；主动点击检测时才调用 Apple 登录接口，检测请求最多等待 15 秒，未知响应或网络错误返回失败提示。

此目录只包含 AppleAuto 相关适配，不包含客户端登录、限流、令牌撤销、ClashMeta 或专用订阅改动。完整控制器如需与已有定制合并，请保留站点自身的其他逻辑。

## 账号检测与诊断提示

页面展示仍只使用 `status=true` 的正常账号。主动检测时，允许读取分享 API 中 `status=false` 的账号当前保存的密码，按邮箱匹配后再向 Apple 检测；这样账号异常或检查结果过期时也能执行检测。此标记不等于密码不存在，也不证明密码错误。接口失败、邮箱未匹配、密码为空或权限不满足时仍停止检测，不使用配置中的旧密码。

检测失败会区分网络/超时、CA 证书（cURL 错误号）、HTTP 403/429 拒绝、HTTP 服务异常、非 JSON 响应、未支持的 Apple 错误码及认证流程。返回的诊断不包含密码或完整上游响应。HTTP 拒绝和未知认证流程不直接判定为账号锁定、密码错误或 IP 被封；原有正常、锁定和密码错误三种明确结果保留。

已有部署更新 `src/Services/AppleAuto.php`、`src/Services/AppleAccountCheck.php`、`src/Controllers/MetronController.php`；有控制器定制时只合并账号检测相关方法。无需新增依赖或修改私人配置，页面样式与静态账号检测功能保持不变。必要时重载 PHP OPcache 后再测试。
