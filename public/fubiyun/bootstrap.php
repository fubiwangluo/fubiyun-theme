<?php
/**
 * Fubiyun 管理控制台 bootstrap。
 *
 * 只返回控制台自身的 API 入口，不暴露 ZJMF 实际后台目录。
 * 前端请求 /fubiyun/api.php?__path=...，由 api.php 在服务端读取
 * 站点根目录 config.php 中的 DIR_ADMIN 并转发。
 *
 * - JS:   /fubiyun/bootstrap.php
 * - JSON: /fubiyun/bootstrap.php?format=json
 */
$config = dirname(__DIR__, 2) . '/config.php';
$payload = ['ok' => false, 'msg' => '系统未安装'];

if (is_file($config)) {
    $payload = [
        'ok'      => true,
        'name'    => 'Fubiyun 管理控制台',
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
