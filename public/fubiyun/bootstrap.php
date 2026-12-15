<?php
/**
 * Fubiyun 管理控制台 bootstrap：自动查找 ZJMF 实际后台目录并注入 API 地址。
 *
 * ZJMF 每次安装生成的 DIR_ADMIN 都不同，因此这里不写死后台路径：
 *   1. 读取站点根目录 config.php 中的 DIR_ADMIN 常量
 *   2. 若常量未定义，则尝试从 config.php 文本中解析 define('DIR_ADMIN', '...')
 *
 * - JS:   /fubiyun/bootstrap.php
 * - JSON: /fubiyun/bootstrap.php?format=json
 */
$config = dirname(__DIR__, 2) . '/config.php';
$payload = ['ok' => false, 'msg' => '系统未安装'];

if (is_file($config)) {
    $admin = '';
    $configSource = file_get_contents($config);
    if ($configSource !== false) {
        // 先尝试直接解析，避免 include 产生副作用；失败时再 include
        if (preg_match('/define\s*\(\s*[\'"]DIR_ADMIN[\'"]\s*,\s*[\'"]([^\'"]+)[\'"]\s*\)/i', $configSource, $m)) {
            $admin = trim($m[1]);
        }
    }
    if ($admin === '') {
        try {
            require $config;
            if (defined('DIR_ADMIN')) {
                $admin = trim((string) DIR_ADMIN);
            }
        } catch (\Throwable $e) {
            $admin = '';
        }
    }
    if ($admin === '') {
        $admin = 'admin';
    }

    $payload = [
        'ok'         => true,
        'name'       => 'Fubiyun 管理控制台',
        'admin'      => $admin,
        'apiBase'    => '/' . $admin . '/v1',
        'adminEntry' => '/' . $admin . '/',
        'base'       => '/fubiyun/',
    ];
}

$format = $_GET['format'] ?? '';
if ($format === 'json') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

header('Content-Type: application/javascript; charset=utf-8');
header('Cache-Control: no-store');
echo 'window.__FUBI_CONSOLE__=' . json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ';';
