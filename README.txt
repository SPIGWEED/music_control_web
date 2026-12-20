音乐遥控器（手机控制电脑播放器）
========================================

【一键使用】
1. 双击「一键启动.bat」
   —— 自动取局域网 IP、后台启动 PHP 服务、打开首页（带二维码）
2. 手机连同一个 Wi-Fi，扫首页上的二维码 → 手机遥控器页面，点按钮即可
3. 不用时双击「停止服务.bat」，或直接关掉任务栏里最小化的
   「音乐遥控器服务 - 关闭本窗口即停止」窗口

【为什么以前那么繁琐】
旧版要手动开 PHP 服务、手动查 IP、还要改 remote.html 里写死的地址。
现在：
- remote.html 改用相对路径请求 server.php，IP 变了也不用改
- index.php 自动识别局域网 IP 并生成二维码（二维码库已放在 vendor/ 本地，不联网也能用）
- 服务绑定 0.0.0.0，换网络后直接双击「一键启动.bat」就行

【第一次使用注意】
- 需要 PHP 8.1+ 且在 PATH 中（本机为 K:\php8.3\php.exe，找不到时脚本会回退用它）
- 第一次启动若弹出 Windows 防火墙提示，勾选「专用网络」并允许，
  否则手机访问不到电脑
- 端口固定 8090，被占用时启动脚本会提示

【按键方式（server.php 顶部 MODE 可切换）】
MODE = 'media'（默认）：发系统多媒体键，不挑前台窗口，PotPlayer 等播放器都能收到
  上一曲 0xB1 ｜ 下一曲 0xB0 ｜ 播放暂停 0xB3 ｜ 音量+ 0xAF ｜ 音量- 0xAE
  注意：音量 ± 调的是 Windows 系统音量
MODE = 'keys'（备用）：PowerShell SendKeys，只发给当前前台窗口，播放器要在最前面
  上一曲 ^{LEFT} ｜ 下一曲 ^{RIGHT} ｜ 播放暂停 ^{DOWN} ｜ 音量+ ^{F4} ｜ 音量- ^{F6}
  （旧版「点了没反应」就是因为它发给了当时最前面的窗口，改 media 后已解决）

【文件说明】
一键启动.bat   入口：启动服务 + 打开首页
停止服务.bat   停掉占着 8090 端口的服务进程
index.php      电脑端首页：二维码 + 服务在线状态
remote.html    手机端遥控器页面
server.php     接口：?action=prev|next|play|vol_up|vol_down|ping
getip.php      取本机局域网 IP（启动脚本与首页共用）
vendor/        本地二维码库 qrcode.min.js

【手动启动（等价命令）】
  php -S 0.0.0.0:8090 -t .
  然后浏览器打开 http://<电脑IP>:8090/

【接口示例】
  http://<电脑IP>:8090/server.php?action=play
  http://<电脑IP>:8090/server.php?action=ping      # 心跳，不触发按键
