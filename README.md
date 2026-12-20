# 音乐遥控器 Music Remote

用手机当电脑播放器的遥控器：手机浏览器打开网页，点几下就能切歌、播放/暂停、调音量。
电脑端一键启动，首页自带二维码，扫码即用。

> Windows + PHP 8.1+，零依赖安装，不需要 Apache / Nginx。

## 功能

- **一键启动**：双击 `一键启动.bat`，自动找 PHP、取局域网 IP、后台起服务、打开带二维码的首页
- **扫码即用**：首页用本地二维码库生成二维码，手机连同一 Wi-Fi 扫码即可打开遥控器
- **换网络不用改代码**：手机端用相对路径请求接口，首页自动识别当前局域网 IP
- **独立的手机遥控页**：深色界面、大按钮、触感反馈、连接状态指示灯、请求超时提示
- **心跳探活**：`?action=ping` 不触发按键，只确认服务在线
- **日志自动截断**：请求/命令日志超过 200KB 只保留后半段，不会无限膨胀

## 快速开始

1. 确认电脑装了 PHP 8.1+ 并加入 PATH
2. 双击 `一键启动.bat`
3. 手机连**同一个 Wi-Fi**，扫电脑首页上的二维码
4. 不用时双击 `停止服务.bat`，或关掉任务栏里最小化的「音乐遥控器服务」窗口

首次启动若弹出 Windows 防火墙提示，勾选「专用网络」允许即可，否则手机访问不到电脑。

## 界面预览

| 电脑端首页 | 手机端遥控器 |
| --- | --- |
| `index.php`：二维码 + 服务在线状态 | `remote.html`：上一曲 / 播放暂停 / 下一曲 / 音量 ± |

## 目录结构

```
一键启动.bat     入口：探测 IP、后台启动 PHP 服务、打开首页
停止服务.bat     停掉占用 8090 端口的服务进程
index.php        电脑端首页：二维码 + 在线状态心跳
remote.html      手机端遥控器页面
server.php       接口：接收指令并用 PowerShell SendKeys 注入媒体热键
getip.php        取本机局域网 IP（启动脚本与首页共用）
vendor/          本地二维码库 qrcode.min.js
README.txt       原版使用说明（含键位代码表）
```

## 接口

| 请求 | 说明 |
| --- | --- |
| `GET /server.php?action=ping` | 心跳，返回 `{"status":"success","pong":true}` |
| `GET /server.php?action=prev` | 上一曲 |
| `GET /server.php?action=next` | 下一曲 |
| `GET /server.php?action=play` | 播放 / 暂停 |
| `GET /server.php?action=vol_up` | 音量 + |
| `GET /server.php?action=vol_down` | 音量 − |

## 自定义键位

改 `server.php` 顶部的 `HOTKEYS` 即可，值为 PowerShell `SendKeys` 语法：

```php
const HOTKEYS = [
    'prev'      => '^{LEFT}',
    'next'      => '^{RIGHT}',
    'play'      => '^{DOWN}',
    'vol_up'    => '^{F4}',
    'vol_down'  => '^{F6}'
];
```

| 符号 | 含义 | 符号 | 含义 |
| --- | --- | --- | --- |
| `^` | Ctrl | `%` | Alt |
| `+` | Shift | `{F1}`–`{F12}` | 功能键 |
| `{UP}` `{DOWN}` `{LEFT}` `{RIGHT}` | 方向键 | `{ENTER}` `{ESC}` `{TAB}` | 回车 / Esc / Tab |

示例：改为 `Ctrl+↑` / `Ctrl+↓` 调音量 → `'^{UP}'` / `'^{DOWN}'`。

## 手动启动（等价命令）

```bash
php -S 0.0.0.0:8090 -t .
# 浏览器打开 http://<电脑IP>:8090/
```

## 常见问题

- **手机扫码打不开**：确认手机和电脑在同一局域网；确认防火墙放行了 `php.exe`；确认电脑 IP 没变。
- **端口被占用**：改 `一键启动.bat` 里的 `PORT`（默认 8090）。
- **按键没反应**：`SendKeys` 作用于当前前台窗口，先让播放器窗口处于激活状态。
- **启动超时**：多半是 8090 被别的程序占了，看脚本提示。

## 安全提示

服务监听在 `0.0.0.0`，同一局域网内任何设备都能访问接口并触发按键，仅适合在家庭/可信网络使用，不要暴露到公网。

## 致谢

二维码生成使用 [qrcodejs](https://github.com/davidshimjs/qrcodejs)（MIT）。
