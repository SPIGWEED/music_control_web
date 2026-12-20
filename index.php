<?php
// index.php —— 电脑端首页：展示二维码，手机扫码即用
require __DIR__ . '/getip.php';

$host = $_SERVER['HTTP_HOST'] ?? '127.0.0.1:8090';
$parts = explode(':', $host, 2);
$hostName = $parts[0];
$port = $parts[1] ?? '8090';

// 用 localhost 打开时，二维码要指向局域网 IP，手机才扫得到
if (in_array($hostName, ['localhost', '127.0.0.1', '::1', '[::1]'], true)) {
    $host = detect_lan_ip() . ':' . $port;
}
$remoteUrl = 'http://' . $host . '/remote.html';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>音乐遥控器 · 已就绪</title>
<style>
    * { box-sizing: border-box; }
    body {
        margin: 0; min-height: 100vh;
        display: flex; align-items: center; justify-content: center;
        background: radial-gradient(1200px 600px at 20% 0%, #dbeafe 0%, #f8fafc 55%, #eef2ff 100%);
        font-family: "Microsoft YaHei", "PingFang SC", system-ui, sans-serif;
        color: #0f172a; padding: 24px;
    }
    .card {
        width: 100%; max-width: 720px;
        background: rgba(255,255,255,.86);
        backdrop-filter: blur(8px);
        border: 1px solid rgba(15,23,42,.08);
        border-radius: 24px;
        box-shadow: 0 24px 60px rgba(30,64,175,.14);
        padding: 36px;
        display: flex; gap: 36px; align-items: center;
    }
    .qr-wrap {
        flex: none; padding: 14px;
        background: #fff; border-radius: 18px;
        border: 1px solid rgba(15,23,42,.08);
        box-shadow: 0 6px 18px rgba(30,64,175,.10);
    }
    #qr { width: 216px; height: 216px; display: grid; place-items: center; }
    #qr img, #qr canvas { display: block; }
    .info { flex: 1; min-width: 0; }
    .tag {
        display: inline-flex; align-items: center; gap: 8px;
        font-size: 13px; font-weight: 600;
        padding: 5px 12px; border-radius: 999px;
        background: #e2e8f0; color: #475569;
    }
    .tag.ok { background: #dcfce7; color: #15803d; }
    .tag.bad { background: #fee2e2; color: #b91c1c; }
    .dot { width: 8px; height: 8px; border-radius: 50%; background: currentColor; }
    .tag.ok .dot { animation: pulse 1.6s ease-in-out infinite; }
    @keyframes pulse { 0%,100% { opacity: 1; } 50% { opacity: .3; } }
    h1 { font-size: 26px; margin: 16px 0 6px; letter-spacing: .5px; }
    .sub { margin: 0 0 18px; color: #64748b; font-size: 14px; line-height: 1.7; }
    .url {
        display: flex; align-items: center; gap: 10px;
        background: #f1f5f9; border-radius: 12px; padding: 11px 14px;
        font-family: Consolas, "Courier New", monospace; font-size: 14px;
        color: #1e3a8a; word-break: break-all;
    }
    .url b { font-weight: 600; }
    .keys {
        display: flex; flex-wrap: wrap; gap: 8px;
        margin-top: 20px; font-size: 13px; color: #475569;
    }
    .keys span { background: #eef2ff; border-radius: 8px; padding: 5px 10px; }
    .foot { margin-top: 16px; font-size: 12px; color: #94a3b8; line-height: 1.7; }
    @media (max-width: 640px) {
        .card { flex-direction: column; padding: 26px; gap: 22px; text-align: center; }
        .keys { justify-content: center; }
        .url { justify-content: center; }
    }
</style>
</head>
<body>
<div class="card">
    <div class="qr-wrap"><div id="qr"></div></div>
    <div class="info">
        <span id="tag" class="tag"><i class="dot"></i><em id="tagText" style="font-style:normal">正在确认服务状态…</em></span>
        <h1>音乐遥控器已就绪</h1>
        <p class="sub">手机连上同一个 Wi-Fi，扫左边二维码就能遥控电脑播放器。</p>
        <div class="url">🔗 <b id="urlText"><?= htmlspecialchars($remoteUrl, ENT_QUOTES, 'UTF-8') ?></b></div>
        <div class="keys">
            <span>⏮ 上一曲</span><span>⏯ 播放/暂停</span><span>⏭ 下一曲</span>
            <span>🔉 音量−</span><span>🔊 音量+</span>
        </div>
        <div class="foot">扫码打不开？确认手机和电脑在同一个局域网，并允许 Windows 防火墙放行 php.exe。<br>关闭任务栏里最小化的「音乐遥控器服务」窗口即可停止服务。</div>
    </div>
</div>

<script src="vendor/qrcode.min.js"></script>
<script>
    (function () {
        var url = <?= json_encode($remoteUrl, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;

        // 生成二维码（本地库，不依赖外网）
        var box = document.getElementById('qr');
        if (window.QRCode) {
            new QRCode(box, {
                text: url, width: 216, height: 216,
                colorDark: '#0f172a', colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.M
            });
        } else {
            box.textContent = '请用手机浏览器打开右侧链接';
            box.style.fontSize = '13px';
            box.style.color = '#64748b';
            box.style.textAlign = 'center';
            box.style.padding = '12px';
        }

        // 服务状态心跳
        var tag = document.getElementById('tag');
        var tagText = document.getElementById('tagText');
        function setTag(state, text) {
            tag.className = 'tag ' + state;
            tagText.textContent = text;
        }
        function ping() {
            var ctrl = new AbortController();
            var timer = setTimeout(function () { ctrl.abort(); }, 3000);
            fetch('server.php?action=ping', { cache: 'no-store', signal: ctrl.signal })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (d && d.pong) { setTag('ok', '服务在线'); }
                    else { setTag('bad', '服务响应异常'); }
                })
                .catch(function () { setTag('bad', '服务离线'); })
                .finally(function () { clearTimeout(timer); });
        }
        ping();
        setInterval(ping, 4000);
    })();
</script>
</body>
</html>
