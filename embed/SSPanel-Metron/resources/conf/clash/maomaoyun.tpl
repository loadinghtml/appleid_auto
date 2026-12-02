# 猫猫云：本文件是 rules 下的列表，不要再添加 rules: 或 payload:。
# 自上而下匹配；服务专用规则必须放在通用规则和中国 IP 分流之前。

  # 本机与局域网
  - DOMAIN,localhost,DIRECT
  - DOMAIN-SUFFIX,local,DIRECT
  - DOMAIN-SUFFIX,lan,DIRECT
  - DOMAIN-SUFFIX,home.arpa,DIRECT
  - IP-CIDR,0.0.0.0/8,DIRECT,no-resolve
  - IP-CIDR,10.0.0.0/8,DIRECT,no-resolve
  - IP-CIDR,100.64.0.0/10,DIRECT,no-resolve
  - IP-CIDR,127.0.0.0/8,DIRECT,no-resolve
  - IP-CIDR,169.254.0.0/16,DIRECT,no-resolve
  - IP-CIDR,172.16.0.0/12,DIRECT,no-resolve
  - IP-CIDR,192.168.0.0/16,DIRECT,no-resolve
  - IP-CIDR,224.0.0.0/4,DIRECT,no-resolve
  - IP-CIDR,240.0.0.0/4,DIRECT,no-resolve
  - IP-CIDR6,::1/128,DIRECT,no-resolve
  - IP-CIDR6,fc00::/7,DIRECT,no-resolve
  - IP-CIDR6,fe80::/10,DIRECT,no-resolve

  # AI：先于 Google / Microsoft 等通用规则
  - DOMAIN-SUFFIX,openai.com,AI 服务
  - DOMAIN-SUFFIX,chatgpt.com,AI 服务
  - DOMAIN-SUFFIX,oaistatic.com,AI 服务
  - DOMAIN-SUFFIX,oaiusercontent.com,AI 服务
  - DOMAIN-SUFFIX,anthropic.com,AI 服务
  - DOMAIN-SUFFIX,claude.ai,AI 服务
  - DOMAIN-SUFFIX,claudeusercontent.com,AI 服务
  - DOMAIN,gemini.google.com,AI 服务
  - DOMAIN,aistudio.google.com,AI 服务
  - DOMAIN,ai.google.dev,AI 服务
  - DOMAIN,generativelanguage.googleapis.com,AI 服务
  - DOMAIN,copilot.microsoft.com,AI 服务
  - DOMAIN,sydney.bing.com,AI 服务
  - DOMAIN,edgeservices.bing.com,AI 服务
  - DOMAIN-SUFFIX,perplexity.ai,AI 服务
  - DOMAIN-SUFFIX,x.ai,AI 服务
  - DOMAIN-SUFFIX,grok.com,AI 服务

  # Telegram
  - DOMAIN-SUFFIX,t.me,Telegram
  - DOMAIN-SUFFIX,telegram.org,Telegram
  - DOMAIN-SUFFIX,telegram.me,Telegram
  - DOMAIN-SUFFIX,telegra.ph,Telegram
  - DOMAIN-SUFFIX,telesco.pe,Telegram
  - DOMAIN-SUFFIX,tdesktop.com,Telegram
  - IP-CIDR,91.108.4.0/22,Telegram,no-resolve
  - IP-CIDR,91.108.8.0/21,Telegram,no-resolve
  - IP-CIDR,91.108.16.0/21,Telegram,no-resolve
  - IP-CIDR,91.108.56.0/22,Telegram,no-resolve
  - IP-CIDR,149.154.160.0/20,Telegram,no-resolve
  - IP-CIDR6,2001:b28:f23c::/48,Telegram,no-resolve
  - IP-CIDR6,2001:b28:f23d::/48,Telegram,no-resolve
  - IP-CIDR6,2001:b28:f23f::/48,Telegram,no-resolve
  - IP-CIDR6,2001:67c:4e8::/48,Telegram,no-resolve

  # 视频与媒体
  - DOMAIN-SUFFIX,youtube.com,YouTube
  - DOMAIN-SUFFIX,youtube-nocookie.com,YouTube
  - DOMAIN-SUFFIX,youtu.be,YouTube
  - DOMAIN-SUFFIX,googlevideo.com,YouTube
  - DOMAIN-SUFFIX,ytimg.com,YouTube
  - DOMAIN,youtubei.googleapis.com,YouTube
  - DOMAIN,youtube.googleapis.com,YouTube
  - DOMAIN-SUFFIX,netflix.com,Netflix
  - DOMAIN-SUFFIX,netflix.net,Netflix
  - DOMAIN-SUFFIX,nflxext.com,Netflix
  - DOMAIN-SUFFIX,nflximg.com,Netflix
  - DOMAIN-SUFFIX,nflximg.net,Netflix
  - DOMAIN-SUFFIX,nflxso.net,Netflix
  - DOMAIN-SUFFIX,nflxvideo.net,Netflix
  - DOMAIN-SUFFIX,fast.com,Netflix
  - DOMAIN-SUFFIX,disneyplus.com,国外媒体
  - DOMAIN-SUFFIX,disney-plus.net,国外媒体
  - DOMAIN-SUFFIX,dssott.com,国外媒体
  - DOMAIN-SUFFIX,bamgrid.com,国外媒体
  - DOMAIN-SUFFIX,hulu.com,国外媒体
  - DOMAIN-SUFFIX,huluim.com,国外媒体
  - DOMAIN-SUFFIX,hbomax.com,国外媒体
  - DOMAIN-SUFFIX,max.com,国外媒体
  - DOMAIN-SUFFIX,spotify.com,国外媒体
  - DOMAIN-SUFFIX,scdn.co,国外媒体
  - DOMAIN-SUFFIX,twitch.tv,国外媒体
  - DOMAIN-SUFFIX,ttvnw.net,国外媒体
  - DOMAIN-SUFFIX,tiktok.com,国外媒体
  - DOMAIN-SUFFIX,tiktokv.com,国外媒体
  - DOMAIN-SUFFIX,tiktokcdn.com,国外媒体
  - DOMAIN-SUFFIX,bilibili.com,哔哩哔哩
  - DOMAIN-SUFFIX,bilibili.tv,国外媒体
  - DOMAIN-SUFFIX,bilivideo.com,哔哩哔哩
  - DOMAIN-SUFFIX,biliapi.com,哔哩哔哩
  - DOMAIN-SUFFIX,biliapi.net,哔哩哔哩
  - DOMAIN-SUFFIX,hdslb.com,哔哩哔哩

  # 苹果与微软：默认直连，可在客户端切换
  - DOMAIN-SUFFIX,apple.com,苹果服务
  - DOMAIN-SUFFIX,icloud.com,苹果服务
  - DOMAIN-SUFFIX,icloud-content.com,苹果服务
  - DOMAIN-SUFFIX,mzstatic.com,苹果服务
  - DOMAIN-SUFFIX,aaplimg.com,苹果服务
  - DOMAIN-SUFFIX,apple-cloudkit.com,苹果服务
  - DOMAIN-SUFFIX,microsoft.com,微软服务
  - DOMAIN-SUFFIX,microsoftonline.com,微软服务
  - DOMAIN-SUFFIX,live.com,微软服务
  - DOMAIN-SUFFIX,outlook.com,微软服务
  - DOMAIN-SUFFIX,office.com,微软服务
  - DOMAIN-SUFFIX,office.net,微软服务
  - DOMAIN-SUFFIX,office365.com,微软服务
  - DOMAIN-SUFFIX,onedrive.com,微软服务
  - DOMAIN-SUFFIX,sharepoint.com,微软服务
  - DOMAIN-SUFFIX,windowsupdate.com,微软服务
  - DOMAIN-SUFFIX,windows.com,微软服务
  - DOMAIN-SUFFIX,msftconnecttest.com,微软服务
  - DOMAIN-SUFFIX,msftncsi.com,微软服务
  - DOMAIN-SUFFIX,xbox.com,微软服务
  - DOMAIN-SUFFIX,xboxlive.com,微软服务

  # 常用国外服务显式代理，避免共享 CDN / IP 归属造成误分流
  - DOMAIN-SUFFIX,google.com,节点选择
  - DOMAIN-SUFFIX,googleapis.com,节点选择
  - DOMAIN-SUFFIX,gstatic.com,节点选择
  - DOMAIN-SUFFIX,googleusercontent.com,节点选择
  - DOMAIN-SUFFIX,gvt1.com,节点选择
  - DOMAIN-SUFFIX,github.com,节点选择
  - DOMAIN-SUFFIX,githubusercontent.com,节点选择
  - DOMAIN-SUFFIX,githubassets.com,节点选择
  - DOMAIN-SUFFIX,facebook.com,节点选择
  - DOMAIN-SUFFIX,fbcdn.net,节点选择
  - DOMAIN-SUFFIX,instagram.com,节点选择
  - DOMAIN-SUFFIX,cdninstagram.com,节点选择
  - DOMAIN-SUFFIX,whatsapp.com,节点选择
  - DOMAIN-SUFFIX,whatsapp.net,节点选择
  - DOMAIN-SUFFIX,x.com,节点选择
  - DOMAIN-SUFFIX,twitter.com,节点选择
  - DOMAIN-SUFFIX,twimg.com,节点选择
  - DOMAIN-SUFFIX,discord.com,节点选择
  - DOMAIN-SUFFIX,discord.gg,节点选择
  - DOMAIN-SUFFIX,discordapp.com,节点选择
  - DOMAIN-SUFFIX,discordapp.net,节点选择
  - DOMAIN-SUFFIX,reddit.com,节点选择
  - DOMAIN-SUFFIX,redd.it,节点选择
  - DOMAIN-SUFFIX,redditmedia.com,节点选择

  # 常用国内域名：先判断域名，减少不必要的 GeoIP 查询
  - DOMAIN-SUFFIX,cn,国内流量
  - DOMAIN-SUFFIX,qq.com,国内流量
  - DOMAIN-SUFFIX,weixin.com,国内流量
  - DOMAIN-SUFFIX,wechat.com,国内流量
  - DOMAIN-SUFFIX,baidu.com,国内流量
  - DOMAIN-SUFFIX,bdstatic.com,国内流量
  - DOMAIN-SUFFIX,taobao.com,国内流量
  - DOMAIN-SUFFIX,tmall.com,国内流量
  - DOMAIN-SUFFIX,alicdn.com,国内流量
  - DOMAIN-SUFFIX,alipay.com,国内流量
  - DOMAIN-SUFFIX,jd.com,国内流量
  - DOMAIN-SUFFIX,360buyimg.com,国内流量
  - DOMAIN-SUFFIX,163.com,国内流量
  - DOMAIN-SUFFIX,126.com,国内流量
  - DOMAIN-SUFFIX,music.126.net,国内流量
  - DOMAIN-SUFFIX,douyin.com,国内流量
  - DOMAIN-SUFFIX,douyincdn.com,国内流量
  - DOMAIN-SUFFIX,bytedance.com,国内流量
  - DOMAIN-SUFFIX,byteimg.com,国内流量
  - DOMAIN-SUFFIX,meituan.com,国内流量
  - DOMAIN-SUFFIX,dianping.com,国内流量
  - DOMAIN-SUFFIX,mi.com,国内流量
  - DOMAIN-SUFFIX,xiaomi.com,国内流量
  - DOMAIN-SUFFIX,zhihu.com,国内流量
  - DOMAIN-SUFFIX,zhimg.com,国内流量

  # GEOIP 需要客户端随附的 GeoIP / MMDB 数据；最后一条必须是 MATCH
  - GEOIP,CN,国内流量
  - MATCH,兜底流量
