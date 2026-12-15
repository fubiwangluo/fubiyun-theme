<?php
/**
 * Fubiyun 控制台 API 代理。
 *
 * 前端只访问 /fubiyun/api.php?__path=...，不暴露 ZJMF 真实后台目录。
 * 服务端自动读取站点根目录 config.php 的 DIR_ADMIN，转发到
 * /{DIR_ADMIN}/v1/{path}。
 *
 * 这样每次安装 ZJMF 随机生成不同后台目录时，控制台无需修改任何配置。
 */

header('Cache-Control: no-store, no-cache, must-revalidate');

$config = dirname(__DIR__, 2) . '/config.php';
$admin = '';

if (is_file($config)) {
    $configSource = file_get_contents($config);
    if ($configSource !== false) {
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
}

if ($admin === '') {
    http_response_code(503);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 503, 'msg' => '系统未安装或后台路径未配置'], JSON_UNESCAPED_UNICODE);
    exit;
}

$path = isset($_GET['__path']) ? (string) $_GET['__path'] : '';
if ($path === '' && !empty($_SERVER['PATH_INFO'])) {
    $path = (string) $_SERVER['PATH_INFO'];
}
$path = '/' . ltrim($path, '/');
if (strpos($path, '..') !== false) {
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 400, 'msg' => '非法请求路径'], JSON_UNESCAPED_UNICODE);
    exit;
}

$query = $_GET;
unset($query['__path']);
$qs = http_build_query($query);
$base = '/' . trim($admin, '/') . '/v1';
$targetPath = $base . $path . ($qs !== '' ? '?' . $qs : '');

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';
$url = $scheme . '://' . $host . $targetPath;

/* 收集需要转发的请求头 */
$forwardHeaders = [];
$headerMap = [
    'HTTP_AUTHORIZATION' => 'Authorization',
    'CONTENT_TYPE' => 'Content-Type',
    'HTTP_ACCEPT' => 'Accept',
    'HTTP_LANGUAGE' => 'Language',
    'HTTP_COOKIE' => 'Cookie',
    'HTTP_X_REQUESTED_WITH' => 'X-Requested-With',
    'HTTP_USER_AGENT' => 'User-Agent',
];
foreach ($headerMap as $serverKey => $headerName) {
    if (!empty($_SERVER[$serverKey])) {
        $forwardHeaders[] = $headerName . ': ' . $_SERVER[$serverKey];
    }
}
if (!isset($_SERVER['HTTP_AUTHORIZATION']) && function_exists('getallheaders')) {
    foreach (getallheaders() as $k => $v) {
        if (strtolower($k) === 'authorization') {
            $forwardHeaders[] = 'Authorization: ' . $v;
            break;
        }
    }
}

$isMultipart = !empty($_FILES) || (isset($_SERVER['CONTENT_TYPE']) && stripos($_SERVER['CONTENT_TYPE'], 'multipart/form-data') === 0);
$body = null;
$postFields = null;

if ($method !== 'GET' && $method !== 'HEAD') {
    if ($isMultipart) {
        $postFields = $_POST;
        foreach ($_FILES as $field => $file) {
            if (is_array($file['tmp_name'] ?? null)) {
                continue; // 仅支持单文件字段，主题上传均为单文件
            }
            if (!empty($file['tmp_name']) && is_uploaded_file($file['tmp_name'])) {
                $postFields[$field] = new CURLFile(
                    $file['tmp_name'],
                    $file['type'] ?? 'application/octet-stream',
                    $file['name'] ?? 'upload.bin'
                );
            }
        }
        /* 让 curl 自动生成 multipart boundary */
        $forwardHeaders = array_values(array_filter($forwardHeaders, function ($h) {
            return stripos($h, 'Content-Type:') !== 0;
        }));
    } else {
        $body = file_get_contents('php://input');
    }
}

function fb_proxy_request($url, $method, $forwardHeaders, $body, $postFields, $verifySsl = true)
{
    $responseHeaders = [];
    $ch = curl_init($url);
    $options = [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_HTTPHEADER => $forwardHeaders,
        CURLOPT_HEADERFUNCTION => function ($ch, $line) use (&$responseHeaders) {
            $len = strlen($line);
            $trimmed = trim($line);
            if ($trimmed === '') {
                return $len;
            }
            if (stripos($trimmed, 'HTTP/') === 0) {
                return $len;
            }
            $pos = strpos($trimmed, ':');
            if ($pos !== false) {
                $name = trim(substr($trimmed, 0, $pos));
                $value = trim(substr($trimmed, $pos + 1));
                $responseHeaders[] = [$name, $value];
            }
            return $len;
        },
    ];
    if ($verifySsl === false) {
        $options[CURLOPT_SSL_VERIFYPEER] = false;
        $options[CURLOPT_SSL_VERIFYHOST] = 0;
    }
    if ($method !== 'GET' && $method !== 'HEAD') {
        if ($postFields !== null) {
            $options[CURLOPT_POSTFIELDS] = $postFields;
        } else {
            $options[CURLOPT_POSTFIELDS] = $body === false ? '' : $body;
        }
    }
    curl_setopt_array($ch, $options);
    $respBody = curl_exec($ch);
    $errno = curl_errno($ch);
    $error = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [$respBody, $status, $responseHeaders, $errno, $error];
}

list($respBody, $status, $responseHeaders, $errno, $error) = fb_proxy_request($url, $method, $forwardHeaders, $body, $postFields);

/* 本机回环重试：部分环境无法通过公网域名访问自身 */
if ($errno && !preg_match('/^(127\.0\.0\.1|localhost)(:|$)/i', $host)) {
    $hostName = $host;
    $port = ($scheme === 'https') ? 443 : 80;
    if (preg_match('/^(.+):(\d+)$/', $host, $hm)) {
        $hostName = $hm[1];
        $port = (int) $hm[2];
    }
    $defaultPort = ($scheme === 'https') ? 443 : 80;
    $localHost = '127.0.0.1' . ($port !== $defaultPort ? ':' . $port : '');
    $localUrl = $scheme . '://' . $localHost . $targetPath;
    $retryHeaders = $forwardHeaders;
    $retryHeaders[] = 'Host: ' . $host;
    list($respBody2, $status2, $responseHeaders2, $errno2, $error2) = fb_proxy_request($localUrl, $method, $retryHeaders, $body, $postFields, false);
    if (!$errno2) {
        $respBody = $respBody2;
        $status = $status2;
        $responseHeaders = $responseHeaders2;
        $errno = 0;
    }
}

if ($errno) {
    http_response_code(502);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 502, 'msg' => '后台接口请求失败'], JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code($status ?: 200);
$seen = [];
foreach ($responseHeaders as $pair) {
    list($name, $value) = $pair;
    $lower = strtolower($name);
    if (in_array($lower, ['transfer-encoding', 'connection', 'content-length', 'content-encoding'], true)) {
        continue;
    }
    if ($lower === 'set-cookie') {
        header($name . ': ' . $value, false);
        continue;
    }
    if (isset($seen[$lower])) {
        continue;
    }
    $seen[$lower] = true;
    header($name . ': ' . $value);
}
echo $respBody === false ? '' : $respBody;
