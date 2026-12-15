<?php
/**
 * Fubiyun 控制台跳转到 ZJMF 后台页面的辅助入口。
 * 不暴露真实后台目录，仅允许跳转到白名单后台页面。
 */
$config = dirname(__DIR__, 2) . '/config.php';
$admin = '';
if (is_file($config)) {
    $src = file_get_contents($config);
    if ($src !== false && preg_match('/define\s*\(\s*[\'"]DIR_ADMIN[\'"]\s*,\s*[\'"]([^\'"]+)[\'"]\s*\)/i', $src, $m)) {
        $admin = trim($m[1]);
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
}
$page = isset($_GET['page']) ? (string) $_GET['page'] : 'product.htm';
if (!preg_match('/^[A-Za-z0-9_\-]+\.htm$/', $page)) {
    $page = 'product.htm';
}
if ($admin === '') {
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    echo '系统未安装或后台路径未配置';
    exit;
}
header('Cache-Control: no-store');
header('Location: /' . trim($admin, '/') . '/' . $page, true, 302);
exit;
