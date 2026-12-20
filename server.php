<?php
// server.php —— 接收手机指令，在电脑上模拟按键
require_once __DIR__ . '/getip.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

// 两种发送方式：
//   media —— 系统多媒体键，谁在前台都生效（默认，推荐）
//   keys  —— 传统 SendKeys，只发给当前前台窗口，播放器必须在最前面
const MODE = 'media';

// 多媒体键虚拟键码
const MEDIA_KEYS = [
    'prev'     => 0xB1,  // 上一曲
    'next'     => 0xB0,  // 下一曲
    'play'     => 0xB3,  // 播放/暂停
    'vol_up'   => 0xAF,  // 音量 +
    'vol_down' => 0xAE   // 音量 −
];

// keys 模式下的 SendKeys 键位
const HOTKEYS = [
    'prev'      => '^{LEFT}',
    'next'      => '^{RIGHT}',
    'play'      => '^{DOWN}',
    'vol_up'    => '^{F4}',
    'vol_down'  => '^{F6}'
];

// 日志超过 200KB 就只留后半段，防止无限膨胀
function append_log(string $file, string $text): void
{
    file_put_contents($file, $text, FILE_APPEND);
    if (is_file($file) && filesize($file) > 200 * 1024) {
        $tail = file_get_contents($file, false, null, -60 * 1024);
        file_put_contents($file, $tail);
    }
}

$action = strtolower($_GET['action'] ?? '');
append_log(__DIR__ . '/requests.log',
    date('[Y-m-d H:i:s]') . ' ' . ($_SERVER['REMOTE_ADDR'] ?? '-') . ' ' .
    ($_SERVER['REQUEST_METHOD'] ?? '-') . ' ' . ($_SERVER['REQUEST_URI'] ?? '-') . "\n");

try {
    // 心跳探活：不碰键盘，只回一个 ok
    if ($action === 'ping') {
        echo json_encode(['status' => 'success', 'pong' => true]);
        exit;
    }

    if (!isset(MEDIA_KEYS[$action])) {
        throw new RuntimeException('无效操作指令', 400);
    }

    if (MODE === 'media') {
        $vk = MEDIA_KEYS[$action];
        // 扩展键：按下 flag=1，抬起 flag=3；按下后停 30ms 让播放器收到
        $psCmd = 'Add-Type -MemberDefinition \'[DllImport("user32.dll")] public static extern void keybd_event(byte bVk, byte bScan, uint dwFlags, UIntPtr dwExtraInfo);\' -Name K -Namespace W;'
            . ' $f=[UIntPtr]::Zero; [W.K]::keybd_event(' . $vk . ',0,1,$f); Start-Sleep -Milliseconds 30; [W.K]::keybd_event(' . $vk . ',0,3,$f);';
        $desc = "媒体键 VK=0x" . strtoupper(dechex($vk));
    } else {
        $psCmd = "Add-Type -AssemblyName System.Windows.Forms; [Windows.Forms.SendKeys]::SendWait('" . HOTKEYS[$action] . "');";
        $desc = "SendKeys " . HOTKEYS[$action];
    }

    $output = [];
    $exitCode = -1;
    ps_run($psCmd, $output, $exitCode);

    append_log(__DIR__ . '/commands.log',
        '[' . date('Y-m-d H:i:s') . "]\n" .
        "方式: " . MODE . " | 命令: $desc\n" .
        '输出: ' . implode("\n", $output) . "\n" .
        "状态码: $exitCode\n\n");

    if ($exitCode !== 0) {
        throw new RuntimeException('命令执行失败', 500);
    }

    echo json_encode(['status' => 'success', 'mode' => MODE]);
} catch (RuntimeException $e) {
    http_response_code($e->getCode() ?: 500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
