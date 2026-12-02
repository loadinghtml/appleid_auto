<?php

/**
 * 猫猫云 / Bettbox 的 Mihomo（Clash Meta）订阅方案，兼容 PHP 7.4。
 * 在 config/appprofile.php 最后追加：
 * $_ENV['Clash_Profiles']['maomaoyun'] = require __DIR__ . '/clash-maomaoyun.php';
 * 仅由客户端专用 API 明确选择；不要修改 Clash_DefaultProfiles。
 * 不要用本文件覆盖 appprofile.php。
 */
return (static function () {
    $testUrl = 'https://www.gstatic.com/generate_204';
    $localDns = [
        'https://dns.alidns.com/dns-query',
        'https://doh.pub/dns-query',
    ];

    $serviceGroup = static function ($name, $defaults) {
        return [
            'name' => $name,
            'type' => 'select',
            'content' => [
                'left-proxies' => $defaults,
                'regex' => '.*',
            ],
        ];
    };

    return [
        'HideManagedConfig' => true,
        'Checks' => [],
        'General' => [
            'mixed-port' => 7890,
            'allow-lan' => false,
            'bind-address' => '127.0.0.1',
            'mode' => 'rule',
            'log-level' => 'warning',
            'ipv6' => true,
            'unified-delay' => true,
            'tcp-concurrent' => true,
            'profile' => [
                'store-selected' => true,
                'store-fake-ip' => true,
            ],
            'dns' => [
                'enable' => true,
                'listen' => '127.0.0.1:1053',
                'ipv6' => true,
                'enhanced-mode' => 'fake-ip',
                'fake-ip-range' => '198.18.0.1/16',
                'fake-ip-filter' => [
                    '*.lan', '*.local', '*.home.arpa', 'localhost',
                    'time.*.com', 'time.*.gov', 'ntp.*.com',
                    'time.windows.com', 'time.apple.com',
                ],
                // 节点域名先由直连 DNS 解析，避免 DNS 与代理互相依赖。
                'default-nameserver' => ['223.5.5.5', '119.29.29.29'],
                'proxy-server-nameserver' => $localDns,
                'direct-nameserver' => $localDns,
                // 国外 DNS 请求按下方路由走代理；必须配合 proxy-server-nameserver。
                'respect-rules' => true,
                'nameserver' => [
                    'https://1.1.1.1/dns-query',
                    'https://8.8.8.8/dns-query',
                ],
                'nameserver-policy' => [
                    '+.cn' => $localDns,
                    '+.qq.com' => $localDns,
                    '+.weixin.com' => $localDns,
                    '+.baidu.com' => $localDns,
                    '+.taobao.com' => $localDns,
                    '+.tmall.com' => $localDns,
                    '+.alipay.com' => $localDns,
                    '+.alicdn.com' => $localDns,
                    '+.jd.com' => $localDns,
                    '+.163.com' => $localDns,
                    '+.126.com' => $localDns,
                    '+.bilibili.com' => $localDns,
                    '+.bilivideo.com' => $localDns,
                ],
            ],
        ],
        // Symfony YAML 4.4 会把空数组输出为 {}，Mihomo 的 proxies 要求列表。
        // 固定放一个本地拒绝策略作占位，真实节点仍全部由面板生成。
        // 此项不加入 AllProxys，因而不会混进自动测速或服务节点筛选。
        'Proxy' => [
            ['name' => '空订阅保护（拒绝连接）', 'type' => 'reject'],
        ],
        'ProxyGroup' => [
            [
                'name' => '节点选择',
                'type' => 'select',
                'content' => [
                    'left-proxies' => ['自动选择', '故障转移'],
                    'regex' => '.*',
                    'right-proxies' => ['REJECT'],
                ],
            ],
            [
                'name' => '自动选择',
                'type' => 'url-test',
                'url' => $testUrl,
                'interval' => 300,
                'content' => [
                    'regex' => '.*',
                    // 没有可用节点时组仍非空，拒绝连接而非自动改成直连。
                    'right-proxies' => ['REJECT'],
                ],
            ],
            [
                'name' => '故障转移',
                'type' => 'fallback',
                'url' => $testUrl,
                'interval' => 300,
                'content' => [
                    'regex' => '.*',
                    'right-proxies' => ['REJECT'],
                ],
            ],
            $serviceGroup('Telegram', ['节点选择']),
            $serviceGroup('YouTube', ['节点选择']),
            $serviceGroup('Netflix', ['节点选择']),
            $serviceGroup('AI 服务', ['节点选择']),
            $serviceGroup('国外媒体', ['节点选择']),
            $serviceGroup('哔哩哔哩', ['DIRECT', '节点选择']),
            $serviceGroup('苹果服务', ['DIRECT', '节点选择']),
            $serviceGroup('微软服务', ['DIRECT', '节点选择']),
            $serviceGroup('国内流量', ['DIRECT', '节点选择']),
            $serviceGroup('兜底流量', ['节点选择', 'DIRECT']),
        ],
        'Rule' => ['source' => 'clash/maomaoyun.tpl'],
    ];
})();
