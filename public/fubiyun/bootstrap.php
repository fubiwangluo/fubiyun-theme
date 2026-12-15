<?php
/**
 * Fubiyun 管理控制台 bootstrap：注入官方后台 API 路径（DIR_ADMIN 安装时随机生成，动态获取禁止写死）。
 * - JS:  /fubiyun/bootstrap.php
 * - JSON:/fubiyun/bootstrap.php?format=json
 */
$config = dirname(__DIR__, 2) . '/config.php';
$payload = ['ok' => false, 'msg' => '系统未安装'];

if (is_file($config)) {
    require $config;
    $admin = defined('DIR_ADMIN') ? DIR_ADMIN : 'admin';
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
