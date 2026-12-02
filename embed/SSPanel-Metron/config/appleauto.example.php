<?php

// 将以下配置合并到已有 config/.metron_setting.php，不要覆盖原有配置。
// 如有分享密码，URL 编码后追加到完整分享 API 地址末尾。
$_MT['appleauto_share_url'] = 'https://apple.example.com/shareapi/分享码';
// 必须与 AppleAuto 分享 API 白名单一致（来源不含路径）。
$_MT['appleauto_share_origin'] = 'https://panel.example.com';
