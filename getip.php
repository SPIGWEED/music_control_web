<?php
// getip.php —— 取本机局域网 IP（给启动脚本和首页共用）

// 把纯 ASCII 脚本转成 UTF-16LE 再 base64（不依赖 mbstring）
function ps_encode(string $script): string
{
    $out = '';
    $len = strlen($script);
    for ($i = 0; $i < $len; $i++) {
        $out .= $script[$i] . "\0";
    }
    return base64_encode($out);
}

function ps_run(string $script, ?array &$output = null, ?int &$code = null): string
{
    // 用 -EncodedCommand 传脚本，规避引号/中文转义问题
    $enc = ps_encode($script);
    $output = [];
    exec('powershell -NoProfile -NonInteractive -WindowStyle Hidden -EncodedCommand ' . $enc . ' 2>&1', $output, $code);
    return trim(implode("\n", $output));
}

function detect_lan_ip(): string
{
    $ps = <<<'PS'
$bad = 'vEthernet|VMware|VirtualBox|Hyper-V|WSL|Loopback|TAP|TUN|Tailscale|ZeroTier|Npcap|Bluetooth|vgate|WireGuard|OpenVPN|Radmin|Clash|Mihomo|Wintun'
$c = Get-NetIPAddress -AddressFamily IPv4 -ErrorAction SilentlyContinue | Where-Object {
    $_.IPAddress -notmatch '^(127\.|169\.254\.|0\.)' -and $_.InterfaceAlias -notmatch $bad
}
$p = $c | Where-Object { $_.IPAddress -like '192.168.*' } | Select-Object -First 1
if (-not $p) { $p = $c | Where-Object { $_.IPAddress -notlike '172.*' } | Select-Object -First 1 }
if (-not $p) { $p = $c | Select-Object -First 1 }
if ($p) { $p.IPAddress }
PS;
    $ip = trim(ps_run($ps));
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        return $ip;
    }

    // 兜底：主机名解析
    $candidates = gethostbynamel(gethostname()) ?: [];
    foreach ($candidates as $cand) {
        if (strpos($cand, '127.') !== 0) {
            return $cand;
        }
    }
    return '127.0.0.1';
}

// 直接命令行执行时输出 IP 给批处理用
if (PHP_SAPI === 'cli' && isset($argv[0]) && basename($argv[0]) === basename(__FILE__)) {
    echo detect_lan_ip();
}
