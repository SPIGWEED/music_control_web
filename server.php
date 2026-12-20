<?php
// server.php —— 接收手机指令，在本机注入媒体热键

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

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

    if (!isset(HOTKEYS[$action])) {
        throw new RuntimeException('无效操作指令', 400);
    }

    // 沿用已验证可用的 -Command 调用方式，加 -NoProfile / 隐藏窗口，按键时不再闪黑框
    $psCmd = "Add-Type -AssemblyName System.Windows.Forms; [Windows.Forms.SendKeys]::SendWait('" . HOTKEYS[$action] . "');";
    $output = [];
    exec('powershell -NoProfile -NonInteractive -WindowStyle Hidden -Command "' . $psCmd . '" 2>&1', $output, $exitCode);

    append_log(__DIR__ . '/commands.log',
        '[' . date('Y-m-d H:i:s') . "]\n" .
        "命令: $psCmd\n" .
        '输出: ' . implode("\n", $output) . "\n" .
        "状态码: $exitCode\n\n");

    if ($exitCode !== 0) {
        throw new RuntimeException('命令执行失败', 500);
    }

    echo json_encode(['status' => 'success']);
} catch (RuntimeException $e) {
    http_response_code($e->getCode() ?: 500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
