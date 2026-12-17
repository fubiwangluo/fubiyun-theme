<?php
/**
 * Fubiyun 管理控制台 bootstrap。
 *
 * 只返回控制台自身的 API 入口，不暴露 ZJMF 实际后台目录。
 * 控制台通过 api.php 直接连接站点数据库并校验管理员账号密码，
 * 不依赖 ZJMF 后台接口，也不需要读取 DIR_ADMIN。
 *
 * - JS:   /fubiyun/bootstrap.php
 * - JSON: /fubiyun/bootstrap.php?format=json
 */
$config = dirname(__DIR__, 2) . '/config.php';
$payload = ['ok' => false, 'msg' => '系统未安装'];

$version = '1.0.0';
$versionFile = __DIR__ . '/version.txt';
if (is_file($versionFile)) {
    $v = trim((string) @file_get_contents($versionFile));
    if ($v !== '') {
        $version = ltrim($v, 'vV');
    }
}

if (is_file($config)) {
    $payload = [
        'ok'      => true,
        'name'    => 'Fubiyun 管理控制台',
        'version' => $version,
        'apiBase' => '/fubiyun/api.php?__path=',
        'base'    => '/fubiyun/',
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
