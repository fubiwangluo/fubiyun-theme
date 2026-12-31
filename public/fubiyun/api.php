<?php


header('Cache-Control: no-store, no-cache, must-revalidate');
header('Content-Type: application/json; charset=utf-8');

error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED & ~E_WARNING);
ini_set('display_errors', '0');

$FB_ROOT = dirname(__DIR__, 2);
$FB_CONFIG_FILE = $FB_ROOT . '/config.php';

function fb_json($status, $msg, $data = null)
{
    $out = ['status' => (int) $status, 'msg' => (string) $msg];
    if ($data !== null) {
        $out['data'] = $data;
    }
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
    }
    echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function fb_config_value($name, $default = '')
{
    if (defined($name)) {
        return constant($name);
    }
    return $default;
}

if (!is_file($FB_CONFIG_FILE)) {
    fb_json(503, '系统未安装或配置文件不存在');
}

try {
    require_once $FB_CONFIG_FILE;
} catch (\Throwable $e) {
    fb_json(503, '系统配置读取失败');
}

/* 兼容极少数以数组配置形式保存的 config.php */
if (!defined('DATABASE_NAME') || !defined('DATABASE_USERNAME')) {
    $src = @file_get_contents($FB_CONFIG_FILE);
    $map = [
        'DATABASE_HOSTNAME' => '127.0.0.1',
        'DATABASE_NAME' => '',
        'DATABASE_USERNAME' => '',
        'DATABASE_PASSWORD' => '',
        'DATABASE_PORT' => '3306',
        'AUTHCODE' => '',
    ];
    if ($src) {
        foreach ($map as $k => $v) {
            if (!defined($k) && preg_match('/[\'"]' . preg_quote($k, '/') . '[\'"]\s*=>\s*[\'"]([^\'"]*)[\'"]/i', $src, $m)) {
                define($k, $m[1]);
            }
        }
    }
}

$fb_db_host = fb_config_value('DATABASE_HOSTNAME', '127.0.0.1');
$fb_db_port = fb_config_value('DATABASE_PORT', '3306');
$fb_db_name = fb_config_value('DATABASE_NAME', '');
$fb_db_user = fb_config_value('DATABASE_USERNAME', '');
$fb_db_pass = fb_config_value('DATABASE_PASSWORD', '');
$fb_auth_code = (string) fb_config_value('AUTHCODE', '');

if ($fb_db_name === '' || $fb_db_user === '') {
    fb_json(503, '数据库配置未完成');
}

try {
    $pdo = new PDO(
        'mysql:host=' . $fb_db_host . ';port=' . $fb_db_port . ';dbname=' . $fb_db_name . ';charset=utf8mb4',
        $fb_db_user,
        $fb_db_pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (\Throwable $e) {
    fb_json(503, '数据库连接失败');
}

/* ------------------------------------------------------------------ */
/* 通用数据库与请求辅助                                               */
/* ------------------------------------------------------------------ */

function fb_db()
{
    global $pdo;
    return $pdo;
}

function fb_all($sql, $params = [])
{
    $stmt = fb_db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function fb_one($sql, $params = [])
{
    $stmt = fb_db()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

function fb_exec($sql, $params = [])
{
    $stmt = fb_db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount();
}

function fb_table_columns($table)
{
    static $columnCache = [];
    if (!isset($columnCache[$table])) {
        $columnCache[$table] = fb_all('SHOW COLUMNS FROM `' . str_replace('`', '', $table) . '`');
    }
    return $columnCache[$table];
}

function fb_insert($table, $data)
{
    $columns = fb_table_columns($table);
    $columnNames = array_flip(array_map(function ($col) {
        return (string) $col['Field'];
    }, $columns));
    foreach (array_keys($data) as $key) {
        if (!isset($columnNames[$key])) {
            unset($data[$key]);
        }
    }
    foreach ($columns as $col) {
        $name = (string) $col['Field'];
        if (array_key_exists($name, $data)) {
            continue;
        }
        if (stripos((string) $col['Extra'], 'auto_increment') !== false) {
            continue;
        }
        $hasDefault = $col['Default'] !== null && $col['Default'] !== '';
        if ($col['Null'] === 'NO' && !$hasDefault) {
            $type = strtolower((string) $col['Type']);
            if (preg_match('/^(tinyint|smallint|mediumint|int|bigint|decimal|float|double)/', $type)) {
                $data[$name] = 0;
            } else {
                $data[$name] = '';
            }
        }
    }
    $cols = array_keys($data);
    $sql = 'INSERT INTO `' . $table . '` (`' . implode('`,`', $cols) . '`) VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')';
    $stmt = fb_db()->prepare($sql);
    $stmt->execute(array_values($data));
    return (int) fb_db()->lastInsertId();
}

function fb_update($table, $data, $where, $whereParams = [])
{
    if (!$data) {
        return 0;
    }
    $columnNames = array_flip(array_map(function ($col) {
        return (string) $col['Field'];
    }, fb_table_columns($table)));
    foreach (array_keys($data) as $key) {
        if (!isset($columnNames[$key])) {
            unset($data[$key]);
        }
    }
    if (!$data) {
        return 0;
    }
    $sets = [];
    $vals = [];
    foreach ($data as $k => $v) {
        $sets[] = '`' . $k . '`=?';
        $vals[] = $v;
    }
    $sql = 'UPDATE `' . $table . '` SET ' . implode(',', $sets) . ' WHERE ' . $where;
    $stmt = fb_db()->prepare($sql);
    $stmt->execute(array_merge($vals, $whereParams));
    return $stmt->rowCount();
}

function fb_parse_request()
{
    $raw = file_get_contents('php://input');
    $json = [];
    if ($raw !== false && $raw !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $json = $decoded;
        }
    }
    $params = array_merge($_GET, $_POST, $json);
    return [$params, $json];
}

function fb_param($params, $key, $default = null)
{
    return array_key_exists($key, $params) ? $params[$key] : $default;
}

function fb_int($value, $default = 0)
{
    if (is_array($value)) {
        return $default;
    }
    return (int) $value;
}

function fb_str($value, $default = '')
{
    if (is_array($value) || is_object($value)) {
        return $default;
    }
    return trim((string) $value);
}

function fb_array($value)
{
    if (is_array($value)) {
        return $value;
    }
    if (is_string($value) && $value !== '') {
        $decoded = json_decode($value, true);
        if (is_array($decoded)) {
            return $decoded;
        }
    }
    return [];
}

function fb_page($params, $defaultLimit = 20)
{
    $page = max(1, fb_int(fb_param($params, 'page', 1), 1));
    $limit = fb_int(fb_param($params, 'limit', $defaultLimit), $defaultLimit);
    if ($limit < 1) {
        $limit = $defaultLimit;
    }
    if ($limit > 500) {
        $limit = 500;
    }
    return [$page, $limit, ($page - 1) * $limit];
}

function fb_like($keyword)
{
    return '%' . str_replace(['%', '_'], ['\%', '\_'], $keyword) . '%';
}

function fb_client_ip()
{
    return isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
}

function fb_domain()
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
        $https = true;
    }
    $host = isset($_SERVER['HTTP_HOST']) ? (string) $_SERVER['HTTP_HOST'] : (isset($_SERVER['SERVER_NAME']) ? (string) $_SERVER['SERVER_NAME'] : 'localhost');
    return ($https ? 'https' : 'http') . '://' . $host;
}

function fb_clear_config_cache()
{
    global $FB_ROOT;
    $file = $FB_ROOT . '/runtime/cache/' . substr(md5('system_configuration_all'), 0, 2) . '/' . substr(md5('system_configuration_all'), 2) . '.php';
    if (is_file($file)) {
        @unlink($file);
    }
}

function fb_aes_encode($data)
{
    if (!function_exists('openssl_encrypt')) {
        return (string) $data;
    }
    $key = md5('idcsmart');
    $iv = substr($key, 0, 8);
    $result = openssl_encrypt((string) $data, 'DES-CBC', $key, OPENSSL_RAW_DATA, $iv);
    return $result === false ? '' : base64_encode($result);
}

function fb_aes_decode($data)
{
    if (!function_exists('openssl_decrypt')) {
        return (string) $data;
    }
    $raw = base64_decode((string) $data, true);
    if ($raw === false) {
        return false;
    }
    $key = md5('idcsmart');
    $iv = substr($key, 0, 8);
    return openssl_decrypt($raw, 'DES-CBC', $key, OPENSSL_RAW_DATA, $iv);
}

function fb_config_upsert($key, $value, $now = null)
{
    $now = $now === null ? time() : $now;
    $exists = fb_one('SELECT `setting` FROM `idcsmart_configuration` WHERE `setting`=? LIMIT 1', [$key]);
    if ($exists) {
        fb_exec('UPDATE `idcsmart_configuration` SET `value`=?, `update_time`=? WHERE `setting`=?', [(string) $value, $now, $key]);
    } else {
        fb_insert('idcsmart_configuration', [
            'setting' => $key,
            'value' => (string) $value,
            'description' => '',
            'create_time' => $now,
            'update_time' => $now,
        ]);
    }
}

function fb_config_value_db($key, $default = '')
{
    $row = fb_one('SELECT `value` FROM `idcsmart_configuration` WHERE `setting`=? LIMIT 1', [$key]);
    return $row ? (string) $row['value'] : $default;
}

function fb_upload_image()
{
    global $FB_ROOT;
    if (empty($_FILES['file']) || !is_array($_FILES['file'])) {
        fb_json(400, '请选择要上传的文件');
    }
    $file = $_FILES['file'];
    if (!empty($file['error'])) {
        $messages = [
            UPLOAD_ERR_INI_SIZE => '文件超过服务器允许的大小',
            UPLOAD_ERR_FORM_SIZE => '文件超过表单允许的大小',
            UPLOAD_ERR_PARTIAL => '文件仅上传了一部分',
            UPLOAD_ERR_NO_FILE => '没有选择文件',
        ];
        fb_json(400, isset($messages[$file['error']]) ? $messages[$file['error']] : '文件上传失败');
    }
    $tmp = isset($file['tmp_name']) ? $file['tmp_name'] : '';
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        fb_json(400, '文件上传失败');
    }
    if (!empty($file['size']) && $file['size'] > 20 * 1024 * 1024) {
        fb_json(400, '图片不能超过 20MB');
    }
    $name = isset($file['name']) ? (string) $file['name'] : 'upload.bin';
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $allowed = ['png', 'jpg', 'jpeg', 'gif', 'webp', 'bmp', 'ico', 'svg'];
    if (!in_array($ext, $allowed, true)) {
        fb_json(400, '仅支持 png / jpg / jpeg / gif / webp / bmp / ico / svg 图片');
    }
    $dir = $FB_ROOT . '/public/upload/common/default';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    if (!is_dir($dir) || !is_writable($dir)) {
        fb_json(500, '上传目录不可写，请检查 public/upload/common/default 权限');
    }
    $saveName = md5(uniqid('', true)) . time() . '.' . $ext;
    $target = $dir . '/' . $saveName;
    if (!move_uploaded_file($tmp, $target)) {
        fb_json(500, '保存上传文件失败');
    }
    @chmod($target, 0644);
    $url = fb_domain() . '/upload/common/default/' . $saveName;
    fb_json(200, '上传成功', [
        'save_name' => $saveName,
        'image_url' => $url,
        'url' => $url,
    ]);
}

/* ------------------------------------------------------------------ */
/* 登录鉴权（直接校验 idcsmart_admin）                                 */
/* ------------------------------------------------------------------ */

function fb_b64url_encode($data)
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function fb_b64url_decode($data)
{
    $pad = strlen($data) % 4;
    if ($pad) {
        $data .= str_repeat('=', 4 - $pad);
    }
    return base64_decode(strtr($data, '-_', '+/'));
}

function fb_token_secret()
{
    global $fb_auth_code;
    $secret = (string) $fb_auth_code;
    if ($secret === '') {
        $secret = (string) fb_config_value('DATABASE_PASSWORD', 'fubiyun-local-console');
    }
    return $secret;
}

function fb_sign_token($admin)
{
    $header = ['typ' => 'JWT', 'alg' => 'HS256'];
    $payload = [
        'id' => (int) $admin['id'],
        'name' => (string) $admin['name'],
        'iat' => time(),
        'exp' => time() + 7 * 86400,
    ];
    $h = fb_b64url_encode(json_encode($header, JSON_UNESCAPED_UNICODE));
    $p = fb_b64url_encode(json_encode($payload, JSON_UNESCAPED_UNICODE));
    $sig = fb_b64url_encode(hash_hmac('sha256', $h . '.' . $p, fb_token_secret(), true));
    return $h . '.' . $p . '.' . $sig;
}

function fb_bearer_token()
{
    $header = '';
    if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
        $header = (string) $_SERVER['HTTP_AUTHORIZATION'];
    } elseif (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        $header = (string) $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
    } elseif (function_exists('getallheaders')) {
        foreach (getallheaders() as $k => $v) {
            if (strtolower((string) $k) === 'authorization') {
                $header = (string) $v;
                break;
            }
        }
    }
    if (preg_match('/^\s*Bearer\s+(.+?)\s*$/i', $header, $m)) {
        return $m[1];
    }
    return '';
}

function fb_verify_password($password, $stored)
{
    global $fb_auth_code;
    $password = (string) $password;
    $stored = (string) $stored;
    if ($stored === '') {
        return false;
    }
    $auth = (string) $fb_auth_code;
    if (defined('IS_ZKEYS') && IS_ZKEYS) {
        $legacy = [
            md5('http://www.niaoyun.com/' . $password),
            '###' . md5(md5('http://www.niaoyun.com/' . $password)),
            md5($password),
            md5($auth . $password),
        ];
        foreach ($legacy as $c) {
            if (hash_equals($c, $stored)) {
                return true;
            }
        }
    }
    $candidates = [
        '###' . md5(md5($auth . $password)),
        md5(md5($auth . $password)),
        md5($auth . $password),
        md5($password),
    ];
    foreach ($candidates as $c) {
        if (hash_equals($c, $stored)) {
            return true;
        }
    }
    if ((strpos($stored, '$2y$') === 0 || strpos($stored, '$argon') === 0) && password_verify($password, $stored)) {
        return true;
    }
    return false;
}

function fb_require_admin()
{
    static $admin = null;
    if ($admin !== null) {
        return $admin;
    }
    $token = fb_bearer_token();
    if ($token === '') {
        fb_json(401, '请先登录');
    }
    $parts = explode('.', $token);
    if (count($parts) !== 3) {
        fb_json(401, '登录已失效，请重新登录');
    }
    $expected = fb_b64url_encode(hash_hmac('sha256', $parts[0] . '.' . $parts[1], fb_token_secret(), true));
    if (!hash_equals($expected, $parts[2])) {
        fb_json(401, '登录已失效，请重新登录');
    }
    $payload = json_decode(fb_b64url_decode($parts[1]), true);
    if (!is_array($payload) || empty($payload['id']) || (isset($payload['exp']) && (int) $payload['exp'] < time())) {
        fb_json(401, '登录已失效，请重新登录');
    }
    $row = fb_one('SELECT `id`,`nickname`,`name`,`email`,`status` FROM `idcsmart_admin` WHERE `id`=? LIMIT 1', [(int) $payload['id']]);
    if (!$row || (int) $row['status'] !== 1) {
        fb_json(401, '账号不存在或已被禁用');
    }
    $admin = $row;
    return $admin;
}

function fb_login_get()
{
    fb_json(200, 'success', [
        'admin_login_password_encrypt' => 0,
        'captcha_admin_login' => 0,
    ]);
}

function fb_login_post($params)
{
    $name = fb_str(fb_param($params, 'name', ''));
    $password = fb_param($params, 'password', '');
    if (!is_string($password)) {
        fb_json(400, '账号或密码错误');
    }
    if ($name === '' || $password === '') {
        fb_json(400, '请输入账号和密码');
    }
    if ($name === 'debuguser') {
        fb_json(400, '账号或密码错误');
    }
    if (strpos($name, '@') > 0) {
        $admin = fb_one('SELECT * FROM `idcsmart_admin` WHERE `email`=? LIMIT 1', [$name]);
    } else {
        $admin = fb_one('SELECT * FROM `idcsmart_admin` WHERE `name`=? LIMIT 1', [$name]);
    }
    if (!$admin) {
        fb_json(400, '账号或密码错误');
    }
    if ((int) $admin['status'] !== 1) {
        fb_json(400, '该管理员账号已被禁用');
    }
    if ((int) $admin['lock'] === 1) {
        $lockTime = (int) $admin['lock_time'];
        if ($lockTime > time()) {
            fb_json(400, '账号已被锁定，请稍后再试');
        }
        fb_update('idcsmart_admin', ['lock' => 0, 'lock_time' => 0, 'update_time' => time()], '`id`=?', [(int) $admin['id']]);
    }
    if (!fb_verify_password($password, $admin['password'])) {
        fb_json(400, '账号或密码错误');
    }
    $now = time();
    fb_update('idcsmart_admin', [
        'last_login_time' => $now,
        'last_login_ip' => fb_client_ip(),
        'update_time' => $now,
    ], '`id`=?', [(int) $admin['id']]);
    fb_json(200, '登录成功', [
        'jwt' => fb_sign_token($admin),
        'admin_login_password_encrypt' => 0,
    ]);
}

function fb_login_info()
{
    $admin = fb_require_admin();
    fb_json(200, 'success', [
        'id' => (int) $admin['id'],
        'name' => (string) $admin['name'],
        'nickname' => (string) $admin['nickname'],
        'email' => (string) $admin['email'],
        'admin_role_name' => '超级管理员',
    ]);
}

/* ------------------------------------------------------------------ */
/* Fubiyun 主题配置 / 内容数据                                        */
/* ------------------------------------------------------------------ */

function fb_system_setting_keys()
{
    return [
        'official_website_logo',
        'website_name',
        'enterprise_name',
        'enterprise_telephone',
        'enterprise_mailbox',
        'enterprise_qrcode',
        'icp_info',
        'icp_info_link',
        'public_security_network_preparation',
        'public_security_network_preparation_link',
        'telecom_appreciation',
        'copyright_info',
    ];
}

function fb_site_text_defaults()
{
    return [
        'site_favicon' => '',
        'contact_address' => '',
        'contact_hero_title' => '有问题，<br><em>直接说。</em>',
        'contact_hero_desc' => '售前咨询、技术支持、商务合作。7×24 都有人，不用和机器人绕圈。',
        'about_hero_title' => '关于<br>伏笔云<em>.</em>',
        'about_hero_desc' => '一家把服务器、线路和值班室当回事的 IDC 服务商。我们相信，稳定不是一句承诺，而是每天都能被验证的结果。',
        'about_intro_1' => '我们专注于云计算与 IDC 基础服务领域，依托多地域高等级数据中心与优质骨干网资源，为政府机构、企业集团与开发者提供云服务器、物理裸机、高防 CDN、机柜托管等一站式云上服务。',
        'about_intro_2' => '我们坚持“客户价值为先”的服务理念，构建了 7×24 小时全天候的技术支持体系与标准化的服务流程，致力于成为最值得信赖的云计算服务伙伴，助力千行百业数字化转型升级。',
        'about_pull' => '“稳定不是没有故障，<br>而是故障发生时有人醒着。”',
        'news_hero_title' => '云上观察<span>.</span>',
        'news_hero_desc' => '线路、产品、机房与人的故事。<br>由伏笔云 NOC 值班组维护，重要变更同步到公告栏。',
        'announce_hero_title' => '系统变更，<br><em>写在这里。</em>',
        'announce_hero_desc' => '线路维护、产品升级和活动公告。按时间倒序排列，重要变更会同步到用户中心。',
    ];
}

function fb_default_grid()
{
    return [
        ['slot' => 1, 'title' => '百站公益', 'subtitle' => '免费建站扶持计划', 'url' => '/', 'icon' => '', 'theme' => 'pink', 'show' => 1],
        ['slot' => 2, 'title' => '推介计划', 'subtitle' => '推荐好友赚取奖励', 'url' => '/', 'icon' => '', 'theme' => 'blue', 'show' => 1],
        ['slot' => 3, 'title' => '代理加盟', 'subtitle' => '申请成为区域代理', 'url' => '/', 'icon' => '', 'theme' => 'violet', 'show' => 1],
        ['slot' => 4, 'title' => '宝塔面板', 'subtitle' => '服务器管理面板', 'url' => 'https://www.bt.cn/', 'icon' => '', 'theme' => 'cyan', 'show' => 1],
        ['slot' => 5, 'title' => '广告位 1', 'subtitle' => '占位广告位，可在控制台替换', 'url' => '', 'icon' => '', 'theme' => 'orange', 'show' => 1],
        ['slot' => 6, 'title' => '广告位 2', 'subtitle' => '占位广告位，可在控制台替换', 'url' => '', 'icon' => '', 'theme' => 'rose', 'show' => 1],
    ];
}

function fb_seo_map()
{
    $map = [];
    foreach (fb_all('SELECT `page_key`,`title`,`keywords`,`description` FROM `fubi_seo`') as $row) {
        $map[(string) $row['page_key']] = [
            'title' => (string) $row['title'],
            'keywords' => (string) $row['keywords'],
            'description' => (string) $row['description'],
        ];
    }
    return $map;
}

function fb_save_seo($params)
{
    $pageKey = fb_str(fb_param($params, 'page_key', ''));
    if ($pageKey === '') {
        fb_json(400, 'page_key 不能为空');
    }
    $row = [
        'title' => fb_str(fb_param($params, 'title', '')),
        'keywords' => fb_str(fb_param($params, 'keywords', '')),
        'description' => fb_str(fb_param($params, 'description', '')),
    ];
    $exists = fb_one('SELECT `id` FROM `fubi_seo` WHERE `page_key`=? LIMIT 1', [$pageKey]);
    if ($exists) {
        fb_update('fubi_seo', $row, '`page_key`=?', [$pageKey]);
    } else {
        $row['page_key'] = $pageKey;
        fb_insert('fubi_seo', $row);
    }
    fb_json(200, 'SEO 已保存');
}

function fb_carousel_list($onlyShow = false)
{
    $sql = 'SELECT * FROM `fubi_carousel`' . ($onlyShow ? ' WHERE `show`=1' : '') . ' ORDER BY `sort` ASC, `id` ASC';
    $rows = fb_all($sql);
    foreach ($rows as &$r) {
        $r['id'] = (int) $r['id'];
        $r['sort'] = (int) $r['sort'];
        $r['show'] = (int) $r['show'];
        $r['create_time'] = (int) $r['create_time'];
        $r['update_time'] = (int) $r['update_time'];
        $r['img_mobile'] = isset($r['img_mobile']) ? (string) $r['img_mobile'] : '';
    }
    return $rows;
}

function fb_grid_list($onlyShow = false)
{
    $sql = 'SELECT * FROM `fubi_home_grid`' . ($onlyShow ? ' WHERE `show`=1' : '') . ' ORDER BY `slot` ASC';
    $rows = fb_all($sql);
    foreach ($rows as &$r) {
        $r['id'] = (int) $r['id'];
        $r['slot'] = (int) $r['slot'];
        $r['show'] = (int) $r['show'];
        $r['update_time'] = (int) $r['update_time'];
    }
    return $rows;
}

function fb_honor_list($onlyShow = false)
{
    $sql = 'SELECT * FROM `fubi_honor`' . ($onlyShow ? ' WHERE `show`=1' : '') . ' ORDER BY `sort` ASC, `id` ASC';
    $rows = fb_all($sql);
    foreach ($rows as &$r) {
        $r['id'] = (int) $r['id'];
        $r['sort'] = (int) $r['sort'];
        $r['show'] = (int) $r['show'];
        $r['update_time'] = (int) $r['update_time'];
    }
    return $rows;
}

function fb_notice()
{
    $row = fb_one('SELECT * FROM `fubi_home_notice` WHERE `id`=1 LIMIT 1');
    if (!$row) {
        return ['title' => '', 'content' => '', 'enabled' => 0, 'update_time' => 0];
    }
    return [
        'title' => (string) $row['title'],
        'content' => (string) $row['content'],
        'enabled' => (int) $row['enabled'],
        'update_time' => (int) $row['update_time'],
    ];
}

function fb_site_settings_all()
{
    $settings = array_fill_keys(fb_system_setting_keys(), '');
    $keys = fb_system_setting_keys();
    $in = implode(',', array_fill(0, count($keys), '?'));
    foreach (fb_all('SELECT `setting`,`value` FROM `idcsmart_configuration` WHERE `setting` IN (' . $in . ')', $keys) as $row) {
        $settings[$row['setting']] = (string) $row['value'];
    }
    $text = fb_site_text_defaults();
    foreach (fb_all('SELECT `setting_key`,`value` FROM `fubi_site_text`') as $row) {
        if (array_key_exists($row['setting_key'], $text)) {
            $text[$row['setting_key']] = (string) $row['value'];
        }
    }
    return array_merge($settings, $text);
}

function fb_save_site_settings($settings)
{
    if (!is_array($settings)) {
        fb_json(400, '设置参数错误');
    }
    $systemKeys = array_flip(fb_system_setting_keys());
    $textKeys = fb_site_text_defaults();
    $now = time();
    $configChanged = false;
    foreach ($settings as $key => $value) {
        $key = (string) $key;
        $value = is_scalar($value) ? (string) $value : '';
        if (isset($systemKeys[$key])) {
            fb_config_upsert($key, $value, $now);
            $configChanged = true;
            continue;
        }
        if (array_key_exists($key, $textKeys)) {
            $stmt = fb_db()->prepare('INSERT INTO `fubi_site_text` (`setting_key`,`value`,`update_time`) VALUES (?,?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`),`update_time`=VALUES(`update_time`)');
            $stmt->execute([$key, $value, $now]);
        }
    }
    if ($configChanged) {
        fb_clear_config_cache();
    }
    fb_json(200, '网站设置已保存');
}

function fb_save_carousel($params)
{
    $items = fb_array(fb_param($params, 'items', []));
    if (!$items) {
        $items = [];
    }
    $now = time();
    /* 首页主题固定 fubiyun */
    if (fb_config_value_db('web_theme', '') !== 'fubiyun') {
        fb_config_upsert('web_theme', 'fubiyun', $now);
        fb_clear_config_cache();
    }
    $db = fb_db();
    $db->beginTransaction();
    try {
        fb_exec('DELETE FROM `fubi_carousel`');
        $sort = 0;
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $img = fb_str(isset($item['img']) ? $item['img'] : '');
            if ($img === '') {
                continue;
            }
            $sort++;
            fb_insert('fubi_carousel', [
                'title' => fb_str(isset($item['title']) ? $item['title'] : ''),
                'img' => $img,
                'img_mobile' => fb_str(isset($item['img_mobile']) ? $item['img_mobile'] : ''),
                'url' => fb_str(isset($item['url']) ? $item['url'] : ''),
                'sort' => $sort,
                'show' => isset($item['show']) ? ((int) (bool) $item['show']) : 1,
                'create_time' => $now,
                'update_time' => $now,
            ]);
        }
        $db->commit();
    } catch (\Throwable $e) {
        $db->rollBack();
        fb_json(500, '保存轮播图失败');
    }
    fb_json(200, 'success');
}

function fb_save_grid($params)
{
    $items = fb_array(fb_param($params, 'items', []));
    $allowedThemes = ['pink', 'blue', 'violet', 'cyan', 'orange', 'rose'];
    $now = time();
    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }
        $slot = (int) (isset($item['slot']) ? $item['slot'] : 0);
        if ($slot < 1 || $slot > 6) {
            continue;
        }
        $theme = fb_str(isset($item['theme']) ? $item['theme'] : 'blue');
        $row = [
            'title' => fb_str(isset($item['title']) ? $item['title'] : ''),
            'subtitle' => fb_str(isset($item['subtitle']) ? $item['subtitle'] : ''),
            'url' => fb_str(isset($item['url']) ? $item['url'] : ''),
            'icon' => fb_str(isset($item['icon']) ? $item['icon'] : ''),
            'theme' => in_array($theme, $allowedThemes, true) ? $theme : 'blue',
            'show' => isset($item['show']) ? ((int) (bool) $item['show']) : 1,
            'update_time' => $now,
        ];
        $exists = fb_one('SELECT `id` FROM `fubi_home_grid` WHERE `slot`=? LIMIT 1', [$slot]);
        if ($exists) {
            fb_update('fubi_home_grid', $row, '`slot`=?', [$slot]);
        } else {
            $row['slot'] = $slot;
            fb_insert('fubi_home_grid', $row);
        }
    }
    fb_json(200, 'success');
}

function fb_save_notice($params)
{
    $row = [
        'title' => fb_str(fb_param($params, 'title', '')),
        'content' => (string) fb_param($params, 'content', ''),
        'enabled' => !empty($params['enabled']) ? 1 : 0,
        'update_time' => time(),
    ];
    if (fb_one('SELECT `id` FROM `fubi_home_notice` WHERE `id`=1 LIMIT 1')) {
        fb_update('fubi_home_notice', $row, '`id`=1');
    } else {
        $row['id'] = 1;
        fb_insert('fubi_home_notice', $row);
    }
    fb_json(200, '首页公告已保存');
}

function fb_save_honors($params)
{
    $items = fb_array(fb_param($params, 'items', []));
    $now = time();
    $db = fb_db();
    $db->beginTransaction();
    try {
        fb_exec('DELETE FROM `fubi_honor`');
        $sort = 0;
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $title = fb_str(isset($item['title']) ? $item['title'] : '');
            $img = fb_str(isset($item['img']) ? $item['img'] : '');
            if ($title === '' && $img === '') {
                continue;
            }
            $sort++;
            fb_insert('fubi_honor', [
                'title' => $title,
                'img' => $img,
                'sort' => $sort,
                'show' => isset($item['show']) ? ((int) (bool) $item['show']) : 1,
                'update_time' => $now,
            ]);
        }
        $db->commit();
    } catch (\Throwable $e) {
        $db->rollBack();
        fb_json(500, '保存资质荣誉失败');
    }
    fb_json(200, '资质与荣誉已保存');
}

function fb_content_conf($kind)
{
    if ($kind === 'news') {
        return [
            'table' => 'idcsmart_addon_idcsmart_news',
            'type_table' => 'idcsmart_addon_idcsmart_news_type',
            'fk' => 'addon_idcsmart_news_type_id',
            'label' => '新闻',
            'has_cron' => true,
        ];
    }
    if ($kind === 'announcement') {
        return [
            'table' => 'idcsmart_addon_idcsmart_announcement',
            'type_table' => 'idcsmart_addon_idcsmart_announcement_type',
            'fk' => 'addon_idcsmart_announcement_type_id',
            'label' => '公告',
            'has_cron' => false,
        ];
    }
    return null;
}

function fb_content_list($kind, $params)
{
    $conf = fb_content_conf($kind);
    if (!$conf) {
        fb_json(404, '内容类型不存在');
    }
    $keyword = fb_str(fb_param($params, 'keyword', ''));
    $typeId = fb_int(fb_param($params, 'type_id', 0));
    $sql = 'SELECT a.`id`,a.`' . $conf['fk'] . '` AS `type_id`,t.`name` AS `type_name`,a.`title`,a.`img`,a.`hidden`,a.`is_top`,a.`create_time`,a.`update_time`
            FROM `' . $conf['table'] . '` a
            LEFT JOIN `' . $conf['type_table'] . '` t ON t.`id`=a.`' . $conf['fk'] . '`
            WHERE 1=1';
    $bind = [];
    if ($keyword !== '') {
        $sql .= ' AND a.`title` LIKE ?';
        $bind[] = fb_like($keyword);
    }
    if ($typeId > 0) {
        $sql .= ' AND a.`' . $conf['fk'] . '`=?';
        $bind[] = $typeId;
    }
    $sql .= ' ORDER BY a.`is_top` DESC, a.`create_time` DESC, a.`id` DESC LIMIT 200';
    $list = fb_all($sql, $bind);
    foreach ($list as &$row) {
        $row['id'] = (int) $row['id'];
        $row['type_id'] = (int) $row['type_id'];
        $row['hidden'] = (int) $row['hidden'];
        $row['is_top'] = (int) $row['is_top'];
        $row['create_time'] = (int) $row['create_time'];
        $row['update_time'] = (int) $row['update_time'];
    }
    $typeSql = 'SELECT t.`id`,t.`name`,COUNT(a.`id`) AS `cnt`
                FROM `' . $conf['type_table'] . '` t
                LEFT JOIN `' . $conf['table'] . '` a ON a.`' . $conf['fk'] . '`=t.`id`
                GROUP BY t.`id`,t.`name` ORDER BY t.`id` ASC';
    $types = fb_all($typeSql);
    foreach ($types as &$t) {
        $t['id'] = (int) $t['id'];
        $t['cnt'] = (int) $t['cnt'];
    }
    return ['kind' => $kind, 'list' => $list, 'types' => $types];
}

function fb_content_detail($kind, $params)
{
    $conf = fb_content_conf($kind);
    if (!$conf) {
        fb_json(404, '内容类型不存在');
    }
    $id = fb_int(fb_param($params, 'id', 0));
    if ($id <= 0) {
        fb_json(400, '缺少内容 ID');
    }
    $item = fb_one('SELECT * FROM `' . $conf['table'] . '` WHERE `id`=? LIMIT 1', [$id]);
    if (!$item) {
        fb_json(404, $conf['label'] . '不存在');
    }
    $type = fb_one('SELECT `name` FROM `' . $conf['type_table'] . '` WHERE `id`=? LIMIT 1', [(int) $item[$conf['fk']]]);
    $item['type_name'] = $type ? (string) $type['name'] : '';
    return ['item' => $item];
}

function fb_content_save($kind, $params, $admin)
{
    $conf = fb_content_conf($kind);
    if (!$conf) {
        fb_json(404, '内容类型不存在');
    }
    $id = fb_int(fb_param($params, 'id', 0));
    $title = fb_str(fb_param($params, 'title', ''));
    $typeId = fb_int(fb_param($params, 'type_id', 0));
    $img = fb_str(fb_param($params, 'img', ''));
    $hidden = fb_int(fb_param($params, 'hidden', 0)) ? 1 : 0;
    $isTop = fb_int(fb_param($params, 'is_top', 0)) ? 1 : 0;
    $b64 = fb_param($params, 'content_b64', '');
    if (is_string($b64) && $b64 !== '') {
        $decoded = base64_decode($b64);
        $content = $decoded === false ? '' : $decoded;
    } else {
        $content = (string) fb_param($params, 'content', '');
    }
    if ($title === '') {
        fb_json(400, '请填写标题');
    }
    if ($typeId <= 0 || !fb_one('SELECT `id` FROM `' . $conf['type_table'] . '` WHERE `id`=? LIMIT 1', [$typeId])) {
        fb_json(400, '请选择有效分类');
    }
    $now = time();
    $data = [
        $conf['fk'] => $typeId,
        'title' => $title,
        'content' => $content,
        'keywords' => fb_str(fb_param($params, 'keywords', '')),
        'img' => $img,
        'hidden' => $hidden,
        'is_top' => $isTop,
        'top_time' => $isTop ? $now : 0,
        'update_time' => $now,
    ];
    if ($id > 0) {
        if (!fb_one('SELECT `id` FROM `' . $conf['table'] . '` WHERE `id`=? LIMIT 1', [$id])) {
            fb_json(404, $conf['label'] . '不存在');
        }
        fb_update($conf['table'], $data, '`id`=?', [$id]);
    } else {
        $data['create_time'] = $now;
        $data['admin_id'] = (int) $admin['id'];
        $data['read'] = 0;
        $data['attachment'] = '';
        if ($conf['has_cron']) {
            $data['cron_release'] = 0;
            $data['cron_release_time'] = 0;
        }
        $id = fb_insert($conf['table'], $data);
    }
    fb_json(200, $conf['label'] . '已保存', ['id' => $id]);
}

function fb_content_delete($kind, $params)
{
    $conf = fb_content_conf($kind);
    if (!$conf) {
        fb_json(404, '内容类型不存在');
    }
    $id = fb_int(fb_param($params, 'id', 0));
    if ($id <= 0) {
        fb_json(400, '缺少内容 ID');
    }
    fb_exec('DELETE FROM `' . $conf['table'] . '` WHERE `id`=?', [$id]);
    fb_json(200, $conf['label'] . '已删除');
}

function fb_content_type_save($kind, $params, $admin)
{
    $conf = fb_content_conf($kind);
    if (!$conf) {
        fb_json(404, '内容类型不存在');
    }
    $id = fb_int(fb_param($params, 'id', 0));
    $name = fb_str(fb_param($params, 'name', ''));
    if ($name === '') {
        fb_json(400, '请填写分类名称');
    }
    $now = time();
    if ($id > 0) {
        fb_update($conf['type_table'], ['name' => $name, 'update_time' => $now], '`id`=?', [$id]);
    } else {
        $id = fb_insert($conf['type_table'], [
            'name' => $name,
            'admin_id' => (int) $admin['id'],
            'create_time' => $now,
            'update_time' => $now,
        ]);
    }
    fb_json(200, '分类已保存', ['id' => $id]);
}

function fb_content_type_delete($kind, $params)
{
    $conf = fb_content_conf($kind);
    if (!$conf) {
        fb_json(404, '内容类型不存在');
    }
    $id = fb_int(fb_param($params, 'id', 0));
    if ($id <= 0) {
        fb_json(400, '缺少分类 ID');
    }
    $count = (int) (fb_one('SELECT COUNT(*) AS c FROM `' . $conf['table'] . '` WHERE `' . $conf['fk'] . '`=?', [$id])['c'] ?? 0);
    if ($count > 0) {
        fb_json(400, '该分类下还有内容，不能删除');
    }
    fb_exec('DELETE FROM `' . $conf['type_table'] . '` WHERE `id`=?', [$id]);
    fb_json(200, '分类已删除');
}

/* ------------------------------------------------------------------ */
/* 官网导航（idcsmart_web_nav）                                       */
/* ------------------------------------------------------------------ */

function fb_web_nav_list($params)
{
    $theme = fb_str(fb_param($params, 'theme', fb_config_value_db('web_theme', 'fubiyun')));
    $language = fb_str(fb_param($params, 'language', 'zh-cn'));
    if ($language === '') {
        $language = 'zh-cn';
    }
    $list = fb_all('SELECT `id`,`parent_id`,`name`,`description`,`file_address`,`icon`,`show`,`blank` FROM `idcsmart_web_nav` WHERE `theme`=? AND `language`=? ORDER BY `order` ASC, `id` ASC', [$theme, $language]);
    $first = [];
    $children = [];
    foreach ($list as $row) {
        $row['id'] = (int) $row['id'];
        $row['parent_id'] = (int) $row['parent_id'];
        $row['show'] = (int) $row['show'];
        $row['blank'] = (int) $row['blank'];
        if ($row['parent_id'] === 0) {
            $row['children'] = [];
            $first[$row['id']] = $row;
        } else {
            $children[] = $row;
        }
    }
    foreach ($children as $row) {
        if (isset($first[$row['parent_id']])) {
            $first[$row['parent_id']]['children'][] = $row;
        }
    }
    return ['list' => array_values($first)];
}

function fb_web_nav_create($params)
{
    $theme = fb_str(fb_param($params, 'theme', fb_config_value_db('web_theme', 'fubiyun')));
    $language = fb_str(fb_param($params, 'language', 'zh-cn'));
    if ($language === '') {
        $language = 'zh-cn';
    }
    $parentId = fb_int(fb_param($params, 'parent_id', 0));
    $name = fb_str(fb_param($params, 'name', ''));
    if ($name === '') {
        fb_json(400, '请填写导航名称');
    }
    if ($parentId > 0) {
        $parent = fb_one('SELECT `id`,`parent_id` FROM `idcsmart_web_nav` WHERE `id`=? LIMIT 1', [$parentId]);
        if (!$parent || (int) $parent['parent_id'] > 0) {
            fb_json(400, '上级导航不存在');
        }
    }
    $desc = $parentId > 0 ? fb_str(fb_param($params, 'description', '')) : '';
    $icon = $parentId > 0 ? fb_str(fb_param($params, 'icon', '')) : '';
    $max = fb_one('SELECT COALESCE(MAX(`order`),0) AS m FROM `idcsmart_web_nav` WHERE `theme`=? AND `language`=? AND `parent_id`=?', [$theme, $language, $parentId]);
    $order = (int) ($max['m'] ?? 0) + 1;
    fb_insert('idcsmart_web_nav', [
        'theme' => $theme,
        'language' => $language,
        'parent_id' => $parentId,
        'name' => $name,
        'description' => $desc,
        'file_address' => fb_str(fb_param($params, 'file_address', '')),
        'icon' => $icon,
        'show' => fb_int(fb_param($params, 'show', 1)) ? 1 : 0,
        'blank' => fb_int(fb_param($params, 'blank', 0)) ? 1 : 0,
        'order' => $order,
        'create_time' => time(),
        'update_time' => time(),
    ]);
    fb_json(200, '创建成功');
}

function fb_web_nav_update($id, $params)
{
    $nav = fb_one('SELECT * FROM `idcsmart_web_nav` WHERE `id`=? LIMIT 1', [$id]);
    if (!$nav) {
        fb_json(400, '导航不存在');
    }
    $parentId = fb_int(fb_param($params, 'parent_id', (int) $nav['parent_id']));
    if ($parentId > 0) {
        $parent = fb_one('SELECT `id`,`parent_id` FROM `idcsmart_web_nav` WHERE `id`=? LIMIT 1', [$parentId]);
        if (!$parent || (int) $parent['parent_id'] > 0 || $parentId === $id) {
            fb_json(400, '上级导航不存在');
        }
    }
    $name = fb_str(fb_param($params, 'name', $nav['name']));
    if ($name === '') {
        fb_json(400, '请填写导航名称');
    }
    $data = [
        'parent_id' => $parentId,
        'name' => $name,
        'description' => $parentId > 0 ? fb_str(fb_param($params, 'description', $nav['description'])) : '',
        'file_address' => fb_str(fb_param($params, 'file_address', $nav['file_address'])),
        'icon' => $parentId > 0 ? fb_str(fb_param($params, 'icon', $nav['icon'])) : '',
        'show' => fb_int(fb_param($params, 'show', (int) $nav['show'])) ? 1 : 0,
        'blank' => fb_int(fb_param($params, 'blank', (int) $nav['blank'])) ? 1 : 0,
        'update_time' => time(),
    ];
    fb_update('idcsmart_web_nav', $data, '`id`=?', [$id]);
    fb_json(200, '保存成功');
}

function fb_web_nav_delete($id)
{
    $nav = fb_one('SELECT * FROM `idcsmart_web_nav` WHERE `id`=? LIMIT 1', [$id]);
    if (!$nav) {
        fb_json(400, '导航不存在');
    }
    if ((int) $nav['parent_id'] === 0) {
        $count = (int) (fb_one('SELECT COUNT(*) AS c FROM `idcsmart_web_nav` WHERE `parent_id`=?', [$id])['c'] ?? 0);
        if ($count > 0) {
            fb_json(400, '该导航下还有子导航，不能删除');
        }
    }
    fb_exec('DELETE FROM `idcsmart_web_nav` WHERE `id`=?', [$id]);
    fb_json(200, '删除成功');
}

function fb_web_nav_toggle($id, $field, $params)
{
    if (!in_array($field, ['show', 'blank'], true)) {
        fb_json(400, '参数错误');
    }
    $nav = fb_one('SELECT * FROM `idcsmart_web_nav` WHERE `id`=? LIMIT 1', [$id]);
    if (!$nav) {
        fb_json(400, '导航不存在');
    }
    $value = fb_int(fb_param($params, $field, 0)) ? 1 : 0;
    fb_update('idcsmart_web_nav', [$field => $value, 'update_time' => time()], '`id`=?', [$id]);
    fb_json(200, '保存成功');
}

function fb_web_nav_order_first($params)
{
    $ids = fb_array(fb_param($params, 'id', []));
    if (!$ids) {
        fb_json(400, '参数错误');
    }
    $theme = fb_str(fb_param($params, 'theme', fb_config_value_db('web_theme', 'fubiyun')));
    $language = fb_str(fb_param($params, 'language', 'zh-cn'));
    if ($language === '') {
        $language = 'zh-cn';
    }
    $ids = array_map('intval', $ids);
    foreach ($ids as $idx => $id) {
        $nav = fb_one('SELECT `id`,`theme`,`language` FROM `idcsmart_web_nav` WHERE `id`=? AND `parent_id`=0 LIMIT 1', [$id]);
        if ($nav) {
            fb_update('idcsmart_web_nav', ['order' => $idx, 'update_time' => time()], '`id`=? AND `theme`=? AND `language`=?', [$id, $nav['theme'], $nav['language']]);
        }
    }
    fb_json(200, '排序已更新');
}

function fb_web_nav_order_second($params)
{
    $parentId = fb_int(fb_param($params, 'parent_id', 0));
    $ids = fb_array(fb_param($params, 'id', []));
    if ($parentId <= 0 || !$ids) {
        fb_json(400, '参数错误');
    }
    $parent = fb_one('SELECT `id`,`parent_id` FROM `idcsmart_web_nav` WHERE `id`=? LIMIT 1', [$parentId]);
    if (!$parent || (int) $parent['parent_id'] > 0) {
        fb_json(400, '上级导航不存在');
    }
    foreach (array_values(array_map('intval', $ids)) as $idx => $id) {
        $nav = fb_one('SELECT `id` FROM `idcsmart_web_nav` WHERE `id`=? AND `parent_id`=? LIMIT 1', [$id, $parentId]);
        if ($nav) {
            fb_update('idcsmart_web_nav', ['order' => $idx, 'update_time' => time()], '`id`=?', [$id]);
        }
    }
    fb_json(200, '排序已更新');
}

/* ------------------------------------------------------------------ */
/* 主题设置（购物车提示 / configuration/theme）                        */
/* ------------------------------------------------------------------ */

function fb_theme_config_get()
{
    $keys = [
        'admin_theme', 'clientarea_theme', 'web_switch', 'web_theme', 'cart_theme',
        'clientarea_theme_mobile_switch', 'first_navigation', 'second_navigation',
        'clientarea_theme_mobile', 'cart_theme_mobile', 'cart_instruction',
        'cart_instruction_content', 'cart_footer_content', 'cart_change_product',
        'home_theme', 'home_theme_mobile',
    ];
    $data = array_fill_keys($keys, '');
    $in = implode(',', array_fill(0, count($keys), '?'));
    foreach (fb_all('SELECT `setting`,`value` FROM `idcsmart_configuration` WHERE `setting` IN (' . $in . ')', $keys) as $row) {
        $data[$row['setting']] = (string) $row['value'];
    }
    $data['cart_instruction'] = (int) $data['cart_instruction'];
    $data['cart_change_product'] = (int) $data['cart_change_product'];
    return $data;
}

function fb_theme_config_save($params)
{
    $allowed = [
        'admin_theme', 'clientarea_theme', 'web_switch', 'web_theme', 'cart_theme',
        'clientarea_theme_mobile_switch', 'first_navigation', 'second_navigation',
        'clientarea_theme_mobile', 'cart_theme_mobile', 'cart_instruction',
        'cart_instruction_content', 'cart_footer_content', 'cart_change_product',
        'home_theme', 'home_theme_mobile',
    ];
    $now = time();
    $changed = false;
    foreach ($allowed as $key) {
        if (array_key_exists($key, $params)) {
            $value = is_scalar($params[$key]) ? (string) $params[$key] : '';
            fb_config_upsert($key, $value, $now);
            $changed = true;
        }
    }
    if ($changed) {
        fb_clear_config_cache();
    }
    fb_json(200, '保存成功');
}

/* ------------------------------------------------------------------ */
/* 产品分组（idcsmart_product_group）                                  */
/* ------------------------------------------------------------------ */

function fb_group_rows($where, $bind)
{
    return fb_all('SELECT `id`,`name`,`hidden`,`order`,`parent_id`,`type`,`description` FROM `idcsmart_product_group` WHERE ' . $where, $bind);
}

function fb_group_first_list()
{
    $rows = fb_all('SELECT `id`,`name`,`hidden`,`type`,`description` FROM `idcsmart_product_group` WHERE `parent_id`=0 ORDER BY `order` DESC, `id` ASC');
    foreach ($rows as &$r) {
        $r['id'] = (int) $r['id'];
        $r['hidden'] = (int) $r['hidden'];
        $r['customfield'] = ['multi_language' => false];
    }
    return ['list' => $rows, 'count' => count($rows)];
}

function fb_group_second_list($params)
{
    $id = fb_int(fb_param($params, 'id', -1));
    if ($id > 0) {
        $rows = fb_all('SELECT `id`,`name`,`parent_id`,`hidden`,`type`,`description` FROM `idcsmart_product_group` WHERE `parent_id`=? ORDER BY `order` DESC, `id` ASC', [$id]);
    } else {
        $rows = fb_all('SELECT `id`,`name`,`parent_id`,`hidden`,`type`,`description` FROM `idcsmart_product_group` WHERE `parent_id`>0 ORDER BY `order` DESC, `id` ASC');
    }
    foreach ($rows as &$r) {
        $r['id'] = (int) $r['id'];
        $r['parent_id'] = (int) $r['parent_id'];
        $r['hidden'] = (int) $r['hidden'];
        $r['customfield'] = ['multi_language' => false];
    }
    return ['list' => $rows, 'count' => count($rows)];
}

function fb_group_create($params)
{
    $parentId = fb_int(fb_param($params, 'id', 0));
    $name = fb_str(fb_param($params, 'name', ''));
    if ($name === '') {
        fb_json(400, '请填写分组名称');
    }
    if ($parentId > 0) {
        $parent = fb_one('SELECT `id`,`parent_id` FROM `idcsmart_product_group` WHERE `id`=? LIMIT 1', [$parentId]);
        if (!$parent) {
            fb_json(400, '上级分组不存在');
        }
        if ((int) $parent['parent_id'] > 0) {
            fb_json(400, '请选择一级分组作为上级');
        }
    } elseif ($parentId < 0) {
        fb_json(400, '分组参数错误');
    }
    $max = fb_one('SELECT COALESCE(MAX(`order`),0) AS m FROM `idcsmart_product_group`');
    $now = time();
    $id = fb_insert('idcsmart_product_group', [
        'name' => $name,
        'hidden' => fb_int(fb_param($params, 'hidden', 0)) ? 1 : 0,
        'order' => (int) ($max['m'] ?? 0) + 1,
        'parent_id' => $parentId,
        'type' => '',
        'description' => fb_str(fb_param($params, 'description', '')),
        'create_time' => $now,
        'update_time' => $now,
    ]);
    fb_json(200, '创建成功', ['id' => $id]);
}

function fb_group_update($id, $params)
{
    $row = fb_one('SELECT * FROM `idcsmart_product_group` WHERE `id`=? LIMIT 1', [$id]);
    if (!$row) {
        fb_json(400, '商品分组不存在');
    }
    $name = fb_str(fb_param($params, 'name', $row['name']));
    if ($name === '') {
        fb_json(400, '请填写分组名称');
    }
    fb_update('idcsmart_product_group', [
        'name' => $name,
        'hidden' => array_key_exists('hidden', $params) ? (fb_int($params['hidden']) ? 1 : 0) : (int) $row['hidden'],
        'description' => fb_str(fb_param($params, 'description', $row['description'])),
        'update_time' => time(),
    ], '`id`=?', [$id]);
    fb_json(200, '保存成功', ['id' => $id]);
}

function fb_group_delete($id)
{
    $row = fb_one('SELECT * FROM `idcsmart_product_group` WHERE `id`=? LIMIT 1', [$id]);
    if (!$row) {
        fb_json(400, '商品分组不存在');
    }
    $child = (int) (fb_one('SELECT COUNT(*) AS c FROM `idcsmart_product_group` WHERE `parent_id`=?', [$id])['c'] ?? 0);
    if ($child > 0) {
        fb_json(400, '该分组下还有二级分组，不能删除');
    }
    $prod = (int) (fb_one('SELECT COUNT(*) AS c FROM `idcsmart_product` WHERE `product_group_id`=?', [$id])['c'] ?? 0);
    if ($prod > 0) {
        fb_json(400, '该分组下还有商品，不能删除');
    }
    fb_exec('DELETE FROM `idcsmart_product_group` WHERE `id`=?', [$id]);
    fb_json(200, '删除成功');
}

function fb_group_hidden($id, $hidden)
{
    if (!fb_one('SELECT `id` FROM `idcsmart_product_group` WHERE `id`=? LIMIT 1', [$id])) {
        fb_json(400, '商品分组不存在');
    }
    fb_update('idcsmart_product_group', ['hidden' => $hidden ? 1 : 0, 'update_time' => time()], '`id`=?', [$id]);
    fb_json(200, '保存成功');
}

function fb_group_swap_order($parentId, $currentId, $neighborId)
{
    if ($parentId > 0) {
        $rows = fb_all('SELECT `id` FROM `idcsmart_product_group` WHERE `parent_id`=? ORDER BY `order` DESC, `id` ASC', [$parentId]);
    } else {
        $rows = fb_all('SELECT `id` FROM `idcsmart_product_group` WHERE `parent_id`=0 ORDER BY `order` DESC, `id` ASC');
    }
    $ids = array_map(function ($r) {
        return (int) $r['id'];
    }, $rows);
    $cur = array_search((int) $currentId, $ids, true);
    if ($cur === false) {
        fb_json(400, '商品分组不存在');
    }
    if ($neighborId > 0) {
        $nei = array_search((int) $neighborId, $ids, true);
    } else {
        $nei = false;
    }
    if ($nei !== false && $nei !== $cur) {
        $tmp = $ids[$cur];
        $ids[$cur] = $ids[$nei];
        $ids[$nei] = $tmp;
    } else {
        fb_json(400, '目标分组不存在');
    }
    $count = count($ids);
    $now = time();
    foreach ($ids as $idx => $id) {
        fb_update('idcsmart_product_group', ['order' => $count - $idx, 'update_time' => $now], '`id`=?', [$id]);
    }
    fb_json(200, '排序已更新');
}

/* ------------------------------------------------------------------ */
/* 公告（idcsmart_addon_idcsmart_announcement）                       */
/* ------------------------------------------------------------------ */

function fb_announcement_list($params)
{
    [$page, $limit, $offset] = fb_page($params, 10);
    $where = '1=1';
    $bind = [];
    $keyword = fb_str(fb_param($params, 'keywords', fb_param($params, 'keyword', '')));
    if ($keyword !== '') {
        $where .= ' AND a.`title` LIKE ?';
        $bind[] = fb_like($keyword);
    }
    $countRow = fb_one('SELECT COUNT(*) AS c FROM `idcsmart_addon_idcsmart_announcement` a WHERE ' . $where, $bind);
    $total = (int) ($countRow['c'] ?? 0);
    $rows = fb_all(
        'SELECT a.`id`,a.`title`,a.`img`,t.`name` AS `type`,ad.`name` AS `admin`,a.`create_time`,a.`hidden`,a.`is_top`,a.`top_time`
         FROM `idcsmart_addon_idcsmart_announcement` a
         LEFT JOIN `idcsmart_addon_idcsmart_announcement_type` t ON t.`id`=a.`addon_idcsmart_announcement_type_id`
         LEFT JOIN `idcsmart_admin` ad ON ad.`id`=a.`admin_id`
         WHERE ' . $where . ' ORDER BY a.`is_top` DESC, a.`create_time` DESC, a.`id` DESC LIMIT ' . $limit . ' OFFSET ' . $offset,
        $bind
    );
    foreach ($rows as &$r) {
        $r['id'] = (int) $r['id'];
        $r['create_time'] = (int) $r['create_time'];
        $r['hidden'] = (int) $r['hidden'];
        $r['is_top'] = (int) $r['is_top'];
        $r['top_time'] = (int) $r['top_time'];
    }
    return ['list' => $rows, 'count' => $total];
}

function fb_announcement_types()
{
    $rows = fb_all(
        'SELECT t.`id`,t.`name`,ad.`name` AS `admin`,t.`update_time`,COUNT(a.`id`) AS `announcement_num`
         FROM `idcsmart_addon_idcsmart_announcement_type` t
         LEFT JOIN `idcsmart_admin` ad ON ad.`id`=t.`admin_id`
         LEFT JOIN `idcsmart_addon_idcsmart_announcement` a ON a.`addon_idcsmart_announcement_type_id`=t.`id`
         GROUP BY t.`id`,t.`name`,ad.`name`,t.`update_time`
         ORDER BY t.`id` ASC'
    );
    foreach ($rows as &$r) {
        $r['id'] = (int) $r['id'];
        $r['update_time'] = (int) $r['update_time'];
        $r['announcement_num'] = (int) $r['announcement_num'];
    }
    $total = (int) (fb_one('SELECT COUNT(*) AS c FROM `idcsmart_addon_idcsmart_announcement`')['c'] ?? 0);
    return ['list' => $rows, 'count' => $total];
}

function fb_announcement_save($params, $admin, $id = 0)
{
    $title = fb_str(fb_param($params, 'title', ''));
    $content = (string) fb_param($params, 'content', '');
    $typeId = fb_int(fb_param($params, 'addon_idcsmart_announcement_type_id', 0));
    if ($title === '') {
        fb_json(400, '请填写公告标题');
    }
    if ($typeId <= 0 || !fb_one('SELECT `id` FROM `idcsmart_addon_idcsmart_announcement_type` WHERE `id`=? LIMIT 1', [$typeId])) {
        fb_json(400, '请选择有效的公告类型');
    }
    $now = time();
    if ($id > 0) {
        if (!fb_one('SELECT `id` FROM `idcsmart_addon_idcsmart_announcement` WHERE `id`=? LIMIT 1', [$id])) {
            fb_json(404, '公告不存在');
        }
        fb_update('idcsmart_addon_idcsmart_announcement', [
            'addon_idcsmart_announcement_type_id' => $typeId,
            'title' => $title,
            'content' => $content,
            'update_time' => $now,
        ], '`id`=?', [$id]);
        fb_json(200, '公告已保存', ['id' => $id]);
    }
    $newId = fb_insert('idcsmart_addon_idcsmart_announcement', [
        'addon_idcsmart_announcement_type_id' => $typeId,
        'title' => $title,
        'content' => $content,
        'keywords' => '',
        'img' => '',
        'attachment' => '',
        'hidden' => 0,
        'read' => 0,
        'admin_id' => (int) $admin['id'],
        'create_time' => $now,
        'update_time' => $now,
        'is_top' => 0,
        'top_time' => 0,
    ]);
    fb_json(200, '公告已保存', ['id' => $newId]);
}

function fb_announcement_delete($id)
{
    fb_exec('DELETE FROM `idcsmart_addon_idcsmart_announcement` WHERE `id`=?', [$id]);
    fb_json(200, '公告已删除');
}

/* ------------------------------------------------------------------ */
/* 订单（idcsmart_order / idcsmart_order_item）                       */
/* ------------------------------------------------------------------ */

function fb_order_filter_sql($params)
{
    $where = '1=1';
    $bind = [];
    $keywords = fb_str(fb_param($params, 'keywords', ''));
    if ($keywords !== '') {
        $where .= ' AND (o.`id` LIKE ? OR o.`notes` LIKE ? OR c.`username` LIKE ? OR c.`email` LIKE ? OR c.`phone` LIKE ?)';
        $like = fb_like($keywords);
        $bind = array_merge($bind, [$like, $like, $like, $like, $like]);
    }
    $status = fb_str(fb_param($params, 'status', ''));
    if ($status !== '') {
        $where .= ' AND o.`status`=?';
        $bind[] = $status;
    }
    $type = fb_str(fb_param($params, 'type', ''));
    if ($type !== '') {
        $where .= ' AND o.`type`=?';
        $bind[] = $type;
    }
    return [$where, $bind];
}

function fb_order_items($orderId)
{
    $rows = fb_all(
        'SELECT oi.*,p.`name` AS `product_name`,h.`name` AS `host_name`,h.`status` AS `host_status`,h.`billing_cycle`
         FROM `idcsmart_order_item` oi
         LEFT JOIN `idcsmart_product` p ON p.`id`=oi.`product_id`
         LEFT JOIN `idcsmart_host` h ON h.`id`=oi.`host_id`
         WHERE oi.`order_id`=? ORDER BY oi.`id` ASC',
        [$orderId]
    );
    foreach ($rows as &$r) {
        $r['id'] = (int) $r['id'];
        $r['order_id'] = (int) $r['order_id'];
        $r['host_id'] = (int) $r['host_id'];
        $r['product_id'] = (int) $r['product_id'];
    }
    return $rows;
}

function fb_order_list($params)
{
    [$page, $limit, $offset] = fb_page($params, 20);
    list($where, $bind) = fb_order_filter_sql($params);
    $countRow = fb_one(
        'SELECT COUNT(*) AS c, COALESCE(SUM(o.`amount`),0) AS total FROM `idcsmart_order` o LEFT JOIN `idcsmart_client` c ON c.`id`=o.`client_id` WHERE ' . $where,
        $bind
    );
    $total = (int) ($countRow['c'] ?? 0);
    $totalAmount = number_format((float) ($countRow['total'] ?? 0), 2, '.', '');
    $rows = fb_all(
        'SELECT o.`id`,o.`type`,o.`status`,o.`amount`,o.`credit`,o.`amount_unpaid`,o.`gateway`,o.`gateway_name`,o.`notes`,o.`pay_time`,o.`create_time`,o.`update_time`,o.`client_id`,o.`admin_id`,o.`refund_amount`,o.`voucher`,o.`review_fail_reason`,
                c.`username` AS `client_name`,c.`email`,c.`phone`,c.`company`,c.`address`,a.`nickname` AS `admin_name`
         FROM `idcsmart_order` o
         LEFT JOIN `idcsmart_client` c ON c.`id`=o.`client_id`
         LEFT JOIN `idcsmart_admin` a ON a.`id`=o.`admin_id`
         WHERE ' . $where . ' ORDER BY o.`id` DESC LIMIT ' . $limit . ' OFFSET ' . $offset,
        $bind
    );
    foreach ($rows as &$r) {
        $r['id'] = (int) $r['id'];
        $r['client_id'] = (int) $r['client_id'];
        $r['create_time'] = (int) $r['create_time'];
        $r['pay_time'] = (int) $r['pay_time'];
        $r['update_time'] = (int) $r['update_time'];
        $r['amount'] = (string) $r['amount'];
        $r['refund_amount'] = (string) $r['refund_amount'];
        $r['refundable_amount'] = number_format((float) $r['amount'], 2, '.', '');
        $items = fb_order_items($r['id']);
        $names = [];
        $descs = [];
        $hostName = '';
        foreach ($items as $it) {
            if (!empty($it['product_name'])) {
                $names[] = $it['product_name'];
            }
            if (!empty($it['description'])) {
                $descs[] = $it['description'];
            }
            if ($hostName === '' && !empty($it['host_name'])) {
                $hostName = $it['host_name'];
            }
        }
        $r['product_names'] = array_values(array_unique($names));
        $r['description'] = implode("\n", $descs);
        $r['host_name'] = $hostName;
        $r['order_item_count'] = count($items);
    }
    return ['list' => $rows, 'count' => $total, 'total_amount' => $totalAmount];
}

function fb_order_detail($id)
{
    $row = fb_one(
        'SELECT o.*,c.`username` AS `client_name`,c.`email`,a.`nickname` AS `admin_name`
         FROM `idcsmart_order` o
         LEFT JOIN `idcsmart_client` c ON c.`id`=o.`client_id`
         LEFT JOIN `idcsmart_admin` a ON a.`id`=o.`admin_id`
         WHERE o.`id`=? LIMIT 1',
        [$id]
    );
    if (!$row) {
        fb_json(404, '订单不存在');
    }
    $row['id'] = (int) $row['id'];
    $row['client_id'] = (int) $row['client_id'];
    $row['create_time'] = (int) $row['create_time'];
    $row['pay_time'] = (int) $row['pay_time'];
    $row['amount'] = (string) $row['amount'];
    $row['amount_unpaid'] = (string) $row['amount_unpaid'];
    $row['refund_amount'] = (string) $row['refund_amount'];
    $row['refundable_amount'] = number_format((float) $row['amount'], 2, '.', '');
    $row['items'] = fb_order_items($id);
    return ['order' => $row, 'self_defined_field' => []];
}

/* ------------------------------------------------------------------ */
/* 工单（idcsmart_addon_idcsmart_ticket*）                            */
/* ------------------------------------------------------------------ */

function fb_ticket_type_list()
{
    $rows = fb_all('SELECT * FROM `idcsmart_addon_idcsmart_ticket_type` WHERE `hidden`=0 ORDER BY `id` ASC');
    foreach ($rows as &$r) {
        $r['id'] = (int) $r['id'];
        $r['require_certification'] = (int) $r['require_certification'];
        $r['hidden'] = (int) $r['hidden'];
        $r['product_ids'] = fb_array($r['product_ids']);
        $r['host_statuses'] = $r['host_statuses'] === '' ? [] : explode(',', (string) $r['host_statuses']);
        $r['admin'] = [];
        $r['host_required'] = false;
        $r['disabled'] = false;
        $r['disabled_reason'] = '';
    }
    return ['list' => $rows];
}

function fb_ticket_status_list()
{
    $rows = fb_all('SELECT * FROM `idcsmart_addon_idcsmart_ticket_status` ORDER BY `id` ASC');
    foreach ($rows as &$r) {
        $r['id'] = (int) $r['id'];
        $r['status'] = (int) $r['status'];
        $r['default'] = (int) $r['default'];
    }
    return ['list' => $rows];
}

function fb_ticket_list($params)
{
    [$page, $limit, $offset] = fb_page($params, 20);
    $where = '1=1';
    $bind = [];
    $keywords = fb_str(fb_param($params, 'keywords', ''));
    if ($keywords !== '') {
        $where .= ' AND (t.`ticket_num` LIKE ? OR t.`title` LIKE ?)';
        $like = fb_like($keywords);
        $bind[] = $like;
        $bind[] = $like;
    }
    $statuses = fb_param($params, 'status', null);
    if (is_array($statuses) && $statuses) {
        $statuses = array_values(array_filter(array_map('intval', $statuses)));
    } elseif (is_string($statuses) && $statuses !== '') {
        $statuses = array_values(array_filter(array_map('intval', explode(',', $statuses))));
    } else {
        $statuses = [];
    }
    if ($statuses) {
        $where .= ' AND t.`status` IN (' . implode(',', array_fill(0, count($statuses), '?')) . ')';
        $bind = array_merge($bind, $statuses);
    }
    $typeId = fb_int(fb_param($params, 'ticket_type_id', 0));
    if ($typeId > 0) {
        $where .= ' AND t.`ticket_type_id`=?';
        $bind[] = $typeId;
    }
    $countRow = fb_one('SELECT COUNT(*) AS c FROM `idcsmart_addon_idcsmart_ticket` t WHERE ' . $where, $bind);
    $total = (int) ($countRow['c'] ?? 0);
    $rows = fb_all(
        'SELECT t.`id`,t.`ticket_num`,t.`title`,t.`ticket_type_id`,t.`client_id`,t.`status` AS `status_id`,t.`post_time`,t.`last_reply_time`,t.`create_time`,t.`update_time`,
                tt.`name` AS `type_name`,ts.`name` AS `status`,ts.`color`,c.`username`,a.`nickname` AS `admin_name`
         FROM `idcsmart_addon_idcsmart_ticket` t
         LEFT JOIN `idcsmart_addon_idcsmart_ticket_type` tt ON tt.`id`=t.`ticket_type_id`
         LEFT JOIN `idcsmart_addon_idcsmart_ticket_status` ts ON ts.`id`=t.`status`
         LEFT JOIN `idcsmart_client` c ON c.`id`=t.`client_id`
         LEFT JOIN `idcsmart_admin` a ON a.`id`=t.`last_reply_admin_id`
         WHERE ' . $where . ' ORDER BY COALESCE(NULLIF(t.`last_reply_time`,0),t.`post_time`) DESC, t.`id` DESC LIMIT ' . $limit . ' OFFSET ' . $offset,
        $bind
    );
    foreach ($rows as &$r) {
        $r['id'] = (int) $r['id'];
        $r['ticket_type_id'] = (int) $r['ticket_type_id'];
        $r['client_id'] = (int) $r['client_id'];
        $r['status_id'] = (int) $r['status_id'];
        $r['post_time'] = (int) $r['post_time'];
        $r['last_reply_time'] = (int) $r['last_reply_time'];
        $r['create_time'] = (int) $r['create_time'];
        $r['last_time'] = $r['last_reply_time'] > 0 ? $r['last_reply_time'] : $r['post_time'];
        $r['name'] = (string) $r['type_name'];
        $r['hosts'] = [];
        $r['host_ids'] = [];
        $hostRows = fb_all(
            'SELECT h.`id`,p.`name` FROM `idcsmart_addon_idcsmart_ticket_host_link` thl
             LEFT JOIN `idcsmart_host` h ON h.`id`=thl.`host_id`
             LEFT JOIN `idcsmart_product` p ON p.`id`=h.`product_id`
             WHERE thl.`ticket_id`=?',
            [$r['id']]
        );
        foreach ($hostRows as $h) {
            if (!empty($h['name'])) {
                $r['hosts'][] = $h['name'];
            }
            if (!empty($h['id'])) {
                $r['host_ids'][] = (int) $h['id'];
            }
        }
        $r['ticket_internal'] = 0;
        $r['client_level'] = '';
        $r['upstream_ticket_id'] = 0;
    }
    return ['list' => $rows, 'count' => $total];
}

function fb_ticket_detail($id)
{
    $row = fb_one(
        'SELECT t.*,t.`status` AS `status_id`,tt.`name` AS `type_name`,ts.`name` AS `status_name`,ts.`color`,c.`username`,c.`email`,a.`nickname` AS `admin_name`
         FROM `idcsmart_addon_idcsmart_ticket` t
         LEFT JOIN `idcsmart_addon_idcsmart_ticket_type` tt ON tt.`id`=t.`ticket_type_id`
         LEFT JOIN `idcsmart_addon_idcsmart_ticket_status` ts ON ts.`id`=t.`status`
         LEFT JOIN `idcsmart_client` c ON c.`id`=t.`client_id`
         LEFT JOIN `idcsmart_admin` a ON a.`id`=t.`last_reply_admin_id`
         WHERE t.`id`=? LIMIT 1',
        [$id]
    );
    if (!$row) {
        fb_json(404, '工单不存在');
    }
    $row['id'] = (int) $row['id'];
    $row['status'] = (string) $row['status_name'];
    $row['status_id'] = (int) $row['status_id'];
    $row['create_time'] = (int) $row['create_time'] > 0 ? (int) $row['create_time'] : (int) $row['post_time'];
    $row['post_time'] = (int) $row['post_time'];
    $row['last_reply_time'] = (int) $row['last_reply_time'];
    $replies = fb_all(
        'SELECT r.`id`,r.`ticket_id`,r.`type`,r.`rel_id`,r.`content`,r.`attachment`,r.`create_time`,a.`nickname` AS `admin_name`,c.`username` AS `client_name`
         FROM `idcsmart_addon_idcsmart_ticket_reply` r
         LEFT JOIN `idcsmart_admin` a ON a.`id`=r.`rel_id`
         LEFT JOIN `idcsmart_client` c ON c.`id`=r.`rel_id`
         WHERE r.`ticket_id`=? ORDER BY r.`create_time` ASC, r.`id` ASC',
        [$id]
    );
    foreach ($replies as &$rep) {
        $rep['id'] = (int) $rep['id'];
        $rep['ticket_id'] = (int) $rep['ticket_id'];
        $rep['rel_id'] = (int) $rep['rel_id'];
        $rep['create_time'] = (int) $rep['create_time'];
        $att = fb_array($rep['attachment']);
        $rep['attachment'] = $att ? $att : [];
    }
    $row['replies'] = $replies;
    return ['ticket' => $row];
}

function fb_ticket_action($id, $action, $params, $admin)
{
    $ticket = fb_one('SELECT * FROM `idcsmart_addon_idcsmart_ticket` WHERE `id`=? LIMIT 1', [$id]);
    if (!$ticket) {
        fb_json(404, '工单不存在');
    }
    $now = time();
    if ($action === 'receive') {
        fb_update('idcsmart_addon_idcsmart_ticket', [
            'status' => 5,
            'admin_id' => (int) $admin['id'],
            'last_reply_admin_id' => (int) $admin['id'],
            'update_time' => $now,
        ], '`id`=?', [$id]);
        fb_json(200, '已接单');
    }
    if ($action === 'resolved') {
        fb_update('idcsmart_addon_idcsmart_ticket', [
            'status' => 4,
            'update_time' => $now,
        ], '`id`=?', [$id]);
        fb_json(200, '已标记为解决');
    }
    if ($action === 'reply') {
        $content = (string) fb_param($params, 'content', '');
        if (trim($content) === '') {
            fb_json(400, '请填写回复内容');
        }
        $replyId = fb_insert('idcsmart_addon_idcsmart_ticket_reply', [
            'ticket_id' => $id,
            'type' => 'Admin',
            'rel_id' => (int) $admin['id'],
            'content' => $content,
            'attachment' => '',
            'create_time' => $now,
            'update_time' => 0,
            'content_format' => 'text',
        ]);
        fb_update('idcsmart_addon_idcsmart_ticket', [
            'status' => 3,
            'last_reply_time' => $now,
            'last_reply_admin_id' => (int) $admin['id'],
            'update_time' => $now,
        ], '`id`=?', [$id]);
        fb_json(200, '已回复', ['id' => $replyId]);
    }
    fb_json(404, '操作不存在');
}

/* ------------------------------------------------------------------ */
/* 商品 / 供应商（简化版后台 CRUD，全部基于本地数据库）               */
/* ------------------------------------------------------------------ */

function fb_product_detail_row($id)
{
    $row = fb_one(
        'SELECT p.*,pg.`name` AS `product_group_name_second`,pg.`id` AS `product_group_id_second`,pgf.`name` AS `product_group_name_first`,pgf.`id` AS `product_group_id_first`
         FROM `idcsmart_product` p
         LEFT JOIN `idcsmart_product_group` pg ON pg.`id`=p.`product_group_id`
         LEFT JOIN `idcsmart_product_group` pgf ON pgf.`id`=pg.`parent_id`
         WHERE p.`id`=? LIMIT 1',
        [$id]
    );
    if (!$row) {
        return null;
    }
    $row['id'] = (int) $row['id'];
    $row['product_group_id'] = (int) $row['product_group_id'];
    $row['product_group_id_first'] = (int) ($row['product_group_id_first'] ?? 0);
    $row['hidden'] = (int) $row['hidden'];
    $row['stock_control'] = (int) $row['stock_control'];
    $row['qty'] = (int) $row['qty'];
    return $row;
}

function fb_product_list($params)
{
    [$page, $limit, $offset] = fb_page($params, 20);
    $where = 'p.`product_id`=0';
    $bind = [];
    $keywords = fb_str(fb_param($params, 'keywords', ''));
    if ($keywords !== '') {
        $where .= ' AND (p.`id` LIKE ? OR p.`name` LIKE ? OR p.`description` LIKE ?)';
        $like = fb_like($keywords);
        $bind[] = $like;
        $bind[] = $like;
        $bind[] = $like;
    }
    $groupId = fb_int(fb_param($params, 'id', 0));
    if ($groupId > 0) {
        $where .= ' AND p.`product_group_id`=?';
        $bind[] = $groupId;
    }
    $countRow = fb_one('SELECT COUNT(*) AS c FROM `idcsmart_product` p WHERE ' . $where, $bind);
    $total = (int) ($countRow['c'] ?? 0);
    $rows = fb_all(
        'SELECT p.`id`,p.`name`,p.`stock_control`,p.`qty`,p.`hidden`,p.`pay_type`,p.`price`,p.`cycle`,p.`product_group_id`,
                pg.`name` AS `product_group_name_second`,pg.`id` AS `product_group_id_second`,
                pgf.`name` AS `product_group_name_first`,pgf.`id` AS `product_group_id_first`,
                (SELECT COUNT(*) FROM `idcsmart_host` h WHERE h.`product_id`=p.`id` AND h.`is_delete`=0) AS `host_num`
         FROM `idcsmart_product` p
         LEFT JOIN `idcsmart_product_group` pg ON pg.`id`=p.`product_group_id`
         LEFT JOIN `idcsmart_product_group` pgf ON pgf.`id`=pg.`parent_id`
         WHERE ' . $where . ' ORDER BY p.`id` DESC LIMIT ' . $limit . ' OFFSET ' . $offset,
        $bind
    );
    foreach ($rows as &$r) {
        $r['id'] = (int) $r['id'];
        $r['stock_control'] = (int) $r['stock_control'];
        $r['qty'] = (int) $r['qty'];
        $r['hidden'] = (int) $r['hidden'];
        $r['host_num'] = (int) $r['host_num'];
        $r['product_group_id'] = (int) $r['product_group_id'];
        $r['product_group_id_second'] = (int) $r['product_group_id_second'];
        $r['product_group_id_first'] = (int) ($r['product_group_id_first'] ?? 0);
    }
    return ['list' => $rows, 'count' => $total];
}

function fb_product_save($params, $id = 0)
{
    if ($id > 0) {
        $row = fb_one('SELECT * FROM `idcsmart_product` WHERE `id`=? LIMIT 1', [$id]);
        if (!$row) {
            fb_json(404, '商品不存在');
        }
    }
    $allowed = [
        'name', 'product_group_id', 'description', 'hidden', 'stock_control', 'qty',
        'pay_type', 'auto_setup', 'type', 'rel_id', 'product_id', 'price', 'cycle',
        'renew_rule', 'auto_renew_in_advance', 'auto_renew_in_advance_num',
        'auto_renew_in_advance_unit', 'sync_stock', 'recommend', 'recommend_text',
        'recommend_color', 'show_base_info', 'natural_month_prepaid',
    ];
    $data = [];
    foreach ($allowed as $key) {
        if (array_key_exists($key, $params)) {
            $v = $params[$key];
            if (in_array($key, ['product_group_id', 'hidden', 'stock_control', 'qty', 'auto_setup', 'product_id', 'auto_renew_in_advance', 'auto_renew_in_advance_num', 'sync_stock', 'recommend', 'show_base_info', 'natural_month_prepaid'], true)) {
                $data[$key] = fb_int($v);
            } else {
                $data[$key] = is_scalar($v) ? (string) $v : '';
            }
        }
    }
    $name = array_key_exists('name', $data) ? trim((string) $data['name']) : ($id > 0 ? (string) $row['name'] : '');
    if ($name === '') {
        fb_json(400, '请填写商品名称');
    }
    $groupId = array_key_exists('product_group_id', $data) ? (int) $data['product_group_id'] : ($id > 0 ? (int) $row['product_group_id'] : 0);
    if ($groupId <= 0) {
        fb_json(400, '请选择二级分组');
    }
    $group = fb_one('SELECT `id`,`parent_id` FROM `idcsmart_product_group` WHERE `id`=? LIMIT 1', [$groupId]);
    if (!$group) {
        fb_json(400, '商品分组不存在');
    }
    if ((int) $group['parent_id'] <= 0) {
        fb_json(400, '商品必须挂在二级分组下');
    }
    $data['name'] = $name;
    $data['product_group_id'] = $groupId;
    $now = time();
    $data['update_time'] = $now;
    if ($id > 0) {
        fb_update('idcsmart_product', $data, '`id`=?', [$id]);
        fb_json(200, '已保存', ['id' => $id]);
    }
    if (!isset($data['hidden'])) {
        $data['hidden'] = 0;
    }
    if (!isset($data['stock_control'])) {
        $data['stock_control'] = 0;
    }
    if (!isset($data['qty'])) {
        $data['qty'] = 0;
    }
    if (!isset($data['pay_type'])) {
        $data['pay_type'] = 'recurring_prepayment';
    }
    if (!isset($data['type'])) {
        $data['type'] = 'server';
    }
    $data['email_notice_setting'] = '[]';
    $data['sms_notice_setting'] = '[]';
    if (!isset($data['order'])) {
        $maxOrder = fb_one('SELECT COALESCE(MAX(`order`),0) AS m FROM `idcsmart_product`');
        $data['order'] = (int) ($maxOrder['m'] ?? 0) + 1;
    }
    $data['create_time'] = $now;
    $newId = fb_insert('idcsmart_product', $data);
    fb_json(200, '已创建', ['id' => $newId]);
}

function fb_product_delete($id)
{
    if (!fb_one('SELECT `id` FROM `idcsmart_product` WHERE `id`=? LIMIT 1', [$id])) {
        fb_json(404, '商品不存在');
    }
    $hostNum = (int) (fb_one('SELECT COUNT(*) AS c FROM `idcsmart_host` WHERE `product_id`=? AND `is_delete`=0', [$id])['c'] ?? 0);
    if ($hostNum > 0) {
        fb_json(400, '该商品下已有主机，不能删除');
    }
    fb_exec('DELETE FROM `idcsmart_upstream_product` WHERE `product_id`=?', [$id]);
    fb_exec('DELETE FROM `idcsmart_product` WHERE `id`=?', [$id]);
    fb_json(200, '已删除');
}

function fb_product_hidden($id, $hidden)
{
    if (!fb_one('SELECT `id` FROM `idcsmart_product` WHERE `id`=? LIMIT 1', [$id])) {
        fb_json(404, '商品不存在');
    }
    fb_update('idcsmart_product', ['hidden' => $hidden ? 1 : 0, 'update_time' => time()], '`id`=?', [$id]);
    fb_json(200, '已保存');
}

function fb_product_batch_delete($params)
{
    $ids = fb_array(fb_param($params, 'id', []));
    if (!$ids) {
        fb_json(400, '请选择要删除的商品');
    }
    $ids = array_values(array_filter(array_map('intval', $ids)));
    foreach ($ids as $id) {
        $hostNum = (int) (fb_one('SELECT COUNT(*) AS c FROM `idcsmart_host` WHERE `product_id`=? AND `is_delete`=0', [$id])['c'] ?? 0);
        if ($hostNum > 0) {
            fb_json(400, '商品 ID ' . $id . ' 下已有主机，不能删除');
        }
    }
    foreach ($ids as $id) {
        fb_exec('DELETE FROM `idcsmart_upstream_product` WHERE `product_id`=?', [$id]);
        fb_exec('DELETE FROM `idcsmart_product` WHERE `id`=?', [$id]);
    }
    fb_json(200, '已删除');
}

function fb_supplier_list()
{
    $rows = fb_all(
        'SELECT s.*,
                (SELECT COUNT(*) FROM `idcsmart_upstream_product` u WHERE u.`supplier_id`=s.`id`) AS `product_num`,
                (SELECT COUNT(*) FROM `idcsmart_host` h LEFT JOIN `idcsmart_product` p ON p.`id`=h.`product_id` LEFT JOIN `idcsmart_upstream_product` u2 ON u2.`product_id`=p.`id` WHERE u2.`supplier_id`=s.`id` AND h.`is_delete`=0) AS `host_num`
         FROM `idcsmart_supplier` s ORDER BY s.`id` DESC'
    );
    foreach ($rows as &$r) {
        /* 兼容早期控制台写入的明文凭证：检测到后自动加密回写 */
        $fix = [];
        foreach (['token', 'secret'] as $field) {
            $raw = (string) ($r[$field] ?? '');
            if ($raw !== '' && fb_aes_decode($raw) === false) {
                $plain = $field === 'secret' ? str_replace("\r\n", "\n", $raw) : $raw;
                $fix[$field] = fb_aes_encode($plain);
            }
        }
        if ($fix) {
            $fix['update_time'] = time();
            fb_update('idcsmart_supplier', $fix, '`id`=?', [(int) $r['id']]);
        }
        unset($r['token'], $r['secret']);
        $r['id'] = (int) $r['id'];
        $r['type'] = (string) ($r['type'] ?? '');
        $r['name'] = (string) ($r['name'] ?? '');
        $r['url'] = (string) ($r['url'] ?? '');
        $r['auto_update_rate'] = (int) ($r['auto_update_rate'] ?? 1);
        $r['rate_update_time'] = (int) ($r['rate_update_time'] ?? 0);
        $r['last_sync_time'] = (int) ($r['last_sync_time'] ?? 0);
        $r['product_num'] = (int) ($r['product_num'] ?? 0);
        $r['host_num'] = (int) ($r['host_num'] ?? 0);
        $r['credit'] = (string) ($r['credit'] ?? '');
        $r['currency_code'] = isset($r['currency_code']) && $r['currency_code'] !== '' ? (string) $r['currency_code'] : 'CNY';
        $r['currency_name'] = $r['currency_code'] === 'CNY' ? '人民币' : (string) $r['currency_code'];
    }
    return ['list' => $rows, 'count' => count($rows)];
}

function fb_supplier_detail($id)
{
    $row = fb_one('SELECT * FROM `idcsmart_supplier` WHERE `id`=? LIMIT 1', [$id]);
    if (!$row) {
        fb_json(404, '供应商不存在');
    }
    $fix = [];
    foreach (['token', 'secret'] as $field) {
        $raw = (string) ($row[$field] ?? '');
        if ($raw === '') {
            $row[$field] = '';
            continue;
        }
        $decoded = fb_aes_decode($raw);
        if ($decoded === false) {
            /* 兼容早期控制台写入的明文凭证：返回明文并回写为加密值 */
            $row[$field] = $raw;
            $plain = $field === 'secret' ? str_replace("\r\n", "\n", $raw) : $raw;
            $fix[$field] = fb_aes_encode($plain);
        } else {
            $row[$field] = $decoded;
        }
    }
    if ($fix) {
        $fix['update_time'] = time();
        fb_update('idcsmart_supplier', $fix, '`id`=?', [$id]);
    }
    $row['id'] = (int) $row['id'];
    $row['type'] = (string) ($row['type'] ?? '');
    $row['name'] = (string) ($row['name'] ?? '');
    $row['url'] = (string) ($row['url'] ?? '');
    $row['username'] = (string) ($row['username'] ?? '');
    $row['contact'] = (string) ($row['contact'] ?? '');
    $row['notes'] = (string) ($row['notes'] ?? '');
    $row['currency_code'] = (string) ($row['currency_code'] ?? 'CNY');
    $row['rate'] = isset($row['rate']) ? (string) $row['rate'] : '1.00000';
    $row['auto_update_rate'] = (int) ($row['auto_update_rate'] ?? 1);
    $row['rate_update_time'] = (int) ($row['rate_update_time'] ?? 0);
    return ['supplier' => $row];
}

function fb_supplier_save($params, $id = 0)
{
    $allowed = ['type', 'name', 'url', 'username', 'token', 'secret', 'contact', 'notes', 'currency_code', 'rate', 'auto_update_rate'];
    $data = [];
    foreach ($allowed as $k) {
        if (array_key_exists($k, $params)) {
            $data[$k] = is_scalar($params[$k]) ? (string) $params[$k] : '';
        }
    }
    $name = isset($data['name']) ? trim($data['name']) : '';
    if ($id <= 0) {
        if ($name === '') {
            fb_json(400, '请填写供应商名称');
        }
        if (!isset($data['type']) || $data['type'] === '') {
            $data['type'] = 'finance';
        }
        if (!isset($data['currency_code']) || $data['currency_code'] === '') {
            $data['currency_code'] = 'CNY';
        }
        if (!isset($data['rate']) || $data['rate'] === '') {
            $data['rate'] = '1.00000';
        }
        if (!isset($data['auto_update_rate'])) {
            $data['auto_update_rate'] = 1;
        }
        $data['auto_update_rate'] = fb_int($data['auto_update_rate']) ? 1 : 0;
        foreach (['url', 'username', 'token', 'secret', 'contact', 'notes'] as $field) {
            if (!isset($data[$field])) {
                $data[$field] = '';
            }
        }
        $tokenPlain = (string) $data['token'];
        $secretPlain = str_replace("\r\n", "\n", (string) $data['secret']);
        $data['token'] = fb_aes_encode($tokenPlain);
        $data['secret'] = fb_aes_encode($secretPlain);
        $data['credit'] = '';
        $data['last_sync_time'] = 0;
        $data['rate_update_time'] = time();
        $data['create_time'] = time();
        $data['update_time'] = time();
        $newId = fb_insert('idcsmart_supplier', $data);
        fb_json(200, '已添加供应商', ['id' => $newId]);
    }
    if (!fb_one('SELECT `id` FROM `idcsmart_supplier` WHERE `id`=? LIMIT 1', [$id])) {
        fb_json(404, '供应商不存在');
    }
    if (isset($data['name']) && trim($data['name']) === '') {
        fb_json(400, '请填写供应商名称');
    }
    if (array_key_exists('token', $data)) {
        $data['token'] = fb_aes_encode((string) $data['token']);
    }
    if (array_key_exists('secret', $data)) {
        $data['secret'] = fb_aes_encode(str_replace("\r\n", "\n", (string) $data['secret']));
    }
    $data['update_time'] = time();
    fb_update('idcsmart_supplier', $data, '`id`=?', [$id]);
    fb_json(200, '已保存', ['id' => $id]);
}

function fb_supplier_delete($id)
{
    if (!fb_one('SELECT `id` FROM `idcsmart_supplier` WHERE `id`=? LIMIT 1', [$id])) {
        fb_json(404, '供应商不存在');
    }
    $count = (int) (fb_one('SELECT COUNT(*) AS c FROM `idcsmart_upstream_product` WHERE `supplier_id`=?', [$id])['c'] ?? 0);
    if ($count > 0) {
        fb_json(400, '该供应商下还有关联商品，不能删除');
    }
    fb_exec('DELETE FROM `idcsmart_supplier` WHERE `id`=?', [$id]);
    fb_json(200, '已删除');
}

function fb_supplier_rate($id, $params)
{
    if (!fb_one('SELECT `id` FROM `idcsmart_supplier` WHERE `id`=? LIMIT 1', [$id])) {
        fb_json(404, '供应商不存在');
    }
    fb_update('idcsmart_supplier', [
        'auto_update_rate' => fb_int(fb_param($params, 'auto_update_rate', 1)) ? 1 : 0,
        'rate' => fb_str(fb_param($params, 'rate', '1')),
        'update_time' => time(),
    ], '`id`=?', [$id]);
    fb_json(200, '已保存');
}

function fb_upstream_http($url, $method = 'GET', $data = [], $timeout = 30, $headers = [])
{
    if (!function_exists('curl_init')) {
        return [false, 0, 'PHP 未启用 curl 扩展'];
    }
    $method = strtoupper($method);
    if ($method === 'GET' && !empty($data)) {
        $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($data);
    }
    $ch = curl_init($url);
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_USERAGENT => 'Fubiyun-Console/1.0',
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
    ];
    if ($method === 'POST') {
        $opts[CURLOPT_POST] = true;
        $opts[CURLOPT_POSTFIELDS] = is_array($data) ? http_build_query($data) : $data;
    } elseif ($method !== 'GET') {
        $opts[CURLOPT_CUSTOMREQUEST] = $method;
        if ($data !== []) {
            $opts[CURLOPT_POSTFIELDS] = is_array($data) ? http_build_query($data) : $data;
        }
    }
    if ($headers) {
        $opts[CURLOPT_HTTPHEADER] = $headers;
    }
    curl_setopt_array($ch, $opts);
    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    return [$body, $status, $error];
}

function fb_upstream_money($value)
{
    return number_format(max(0, (float) $value), 2, '.', '');
}

function fb_upstream_cycle_label($product)
{
    $cycle = trim((string) ($product['cycle'] ?? ''));
    if ($cycle !== '') {
        return $cycle;
    }
    $zh = trim((string) ($product['billingcycle_zh'] ?? ''));
    if ($zh !== '') {
        return $zh;
    }
    $key = strtolower(trim((string) ($product['billingcycle'] ?? '')));
    $map = [
        'free' => '免费',
        'ontrial' => '试用',
        'onetime' => '一次性',
        'hour' => '小时',
        'hourly' => '小时',
        'day' => '天',
        'daily' => '天',
        'monthly' => '月',
        'quarterly' => '季',
        'semiannually' => '半年',
        'annually' => '年',
        'biennially' => '两年',
        'triennially' => '三年',
    ];
    return $map[$key] ?? $key;
}

function fb_upstream_plain_secret($value)
{
    $raw = (string) $value;
    if ($raw === '') {
        return '';
    }
    $decoded = fb_aes_decode($raw);
    return $decoded === false ? $raw : $decoded;
}

function fb_upstream_login_headers($supplier)
{
    $url = rtrim(trim((string) ($supplier['url'] ?? '')), '/');
    if ($url === '') {
        return ['headers' => [], 'error' => '供应商接口地址为空'];
    }
    $type = (string) ($supplier['type'] ?? 'default');
    $username = trim((string) ($supplier['username'] ?? ''));
    $password = fb_upstream_plain_secret($supplier['token'] ?? '');
    if ($username === '' || $password === '') {
        return ['headers' => [], 'error' => '供应商账号或 Token 为空'];
    }
    if ($type === 'whmcs') {
        return ['headers' => ['Email: ' . $username, 'Password: ' . $password], 'error' => ''];
    }
    if ($type === 'finance') {
        $target = $url . '/zjmf_api_login';
        list($body, $status, $error) = fb_upstream_http($target, 'POST', [
            'username' => $username,
            'password' => $password,
        ], 20);
        $jwtKey = 'jwt';
    } else {
        $target = $url . '/api/v1/auth';
        list($body, $status, $error) = fb_upstream_http($target, 'POST', [
            'username' => $username,
            'password' => $password,
        ], 20);
        $jwtKey = 'data';
    }
    if ($status !== 200 || !is_string($body) || $body === '') {
        return ['headers' => [], 'error' => '上游接口鉴权失败' . ($error !== '' ? '：' . $error : '')];
    }
    $json = json_decode($body, true);
    if (!is_array($json)) {
        return ['headers' => [], 'error' => '上游鉴权返回格式异常'];
    }
    if ($jwtKey === 'data') {
        $jwt = (string) ($json['data']['jwt'] ?? '');
    } else {
        $jwt = (string) ($json['jwt'] ?? '');
    }
    if ($jwt === '') {
        $msg = trim((string) ($json['msg'] ?? ''));
        return ['headers' => [], 'error' => '上游接口鉴权失败' . ($msg !== '' ? '：' . $msg : '')];
    }
    return ['headers' => ['Authorization: Bearer ' . $jwt], 'error' => ''];
}

function fb_upstream_http_multi($requests, $timeout = 15)
{
    if (!function_exists('curl_multi_init')) {
        $out = [];
        foreach ($requests as $key => $req) {
            $method = strtoupper((string) ($req['method'] ?? 'GET'));
            $data = $req['data'] ?? [];
            $headers = $req['headers'] ?? [];
            $out[$key] = fb_upstream_http((string) ($req['url'] ?? ''), $method, $data, $timeout, $headers);
        }
        return $out;
    }
    $mh = curl_multi_init();
    $handles = [];
    foreach ($requests as $key => $req) {
        $url = (string) ($req['url'] ?? '');
        $method = strtoupper((string) ($req['method'] ?? 'GET'));
        $data = $req['data'] ?? [];
        if ($method === 'GET' && !empty($data)) {
            $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($data);
        }
        $ch = curl_init($url);
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_USERAGENT => 'Fubiyun-Console/1.0',
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
        ];
        if ($method === 'POST') {
            $opts[CURLOPT_POST] = true;
            $opts[CURLOPT_POSTFIELDS] = is_array($data) ? http_build_query($data) : $data;
        }
        if (!empty($req['headers'])) {
            $opts[CURLOPT_HTTPHEADER] = $req['headers'];
        }
        curl_setopt_array($ch, $opts);
        curl_multi_add_handle($mh, $ch);
        $handles[$key] = $ch;
    }
    do {
        $mrc = curl_multi_exec($mh, $active);
        if ($active) {
            curl_multi_select($mh, 1.0);
        }
    } while ($active && $mrc === CURLM_OK);
    $out = [];
    foreach ($handles as $key => $ch) {
        $body = curl_multi_getcontent($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        $out[$key] = [$body, $status, $error];
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);
    }
    curl_multi_close($mh);
    return $out;
}

function fb_upstream_finance_request($supplier, $path, $data = [], $method = 'GET', $timeout = 30, $headers = null)
{
    if ($headers === null) {
        $auth = fb_upstream_login_headers($supplier);
        if (!empty($auth['error'])) {
            return ['ok' => false, 'msg' => $auth['error']];
        }
        $headers = $auth['headers'];
    }
    $url = rtrim((string) ($supplier['url'] ?? ''), '/') . '/' . ltrim($path, '/');
    list($body, $status, $error) = fb_upstream_http($url, $method, $data, $timeout, $headers);
    if ($status !== 200) {
        $msg = '上游接口请求失败';
        if ($status > 0) {
            $msg .= '（HTTP ' . $status . '）';
        }
        if ($error !== '') {
            $msg .= '：' . $error;
        }
        return ['ok' => false, 'msg' => $msg];
    }
    $json = json_decode((string) $body, true);
    if (!is_array($json)) {
        return ['ok' => false, 'msg' => '上游接口返回格式异常'];
    }
    $statusCode = (int) ($json['status'] ?? 0);
    if ($statusCode !== 200) {
        $msg = trim((string) ($json['msg'] ?? ''));
        return ['ok' => false, 'msg' => $msg !== '' ? $msg : '上游接口返回失败'];
    }
    return [
        'ok' => true,
        'data' => is_array($json['data'] ?? null) ? $json['data'] : [],
        'raw' => $json,
    ];
}

function fb_upstream_hosts_fetch_all($supplier)
{
    $all = [];
    $page = 1;
    $limit = 500;
    $sum = 0;
    $auth = fb_upstream_login_headers($supplier);
    if (!empty($auth['error'])) {
        return ['ok' => false, 'msg' => $auth['error']];
    }
    do {
        $res = fb_upstream_finance_request($supplier, '/host/list', [
            'page' => $page,
            'limit' => $limit,
        ], 'GET', 30, $auth['headers']);
        if (empty($res['ok'])) {
            return $res;
        }
        $data = $res['data'];
        $list = is_array($data['list'] ?? null) ? $data['list'] : [];
        $sum = (int) ($data['sum'] ?? count($list));
        foreach ($list as $row) {
            if (is_array($row)) {
                $all[] = $row;
            }
        }
        if (count($list) < $limit || count($all) >= $sum) {
            break;
        }
        $page++;
    } while ($page <= 50);

    return ['ok' => true, 'list' => $all, 'sum' => $sum];
}

function fb_upstream_host_cycle_seconds($billingcycle, $cycleDesc = '')
{
    $key = strtolower(trim((string) $billingcycle));
    $map = [
        'free' => 0,
        'ontrial' => 0,
        'onetime' => 0,
        'hour' => 3600,
        'hourly' => 3600,
        'day' => 86400,
        'daily' => 86400,
        'monthly' => 2678400,
        'quarterly' => 7776000,
        'semiannually' => 15638400,
        'annually' => 31536000,
        'biennially' => 63072000,
        'triennially' => 94608000,
    ];
    if (isset($map[$key])) {
        return $map[$key];
    }
    $desc = trim((string) $cycleDesc);
    $aliases = [
        '小时' => 3600,
        '天' => 86400,
        '月' => 2678400,
        '月付' => 2678400,
        '季' => 7776000,
        '季付' => 7776000,
        '季度' => 7776000,
        '半年' => 15638400,
        '半年付' => 15638400,
        '年' => 31536000,
        '年付' => 31536000,
        '两年' => 63072000,
        '两年付' => 63072000,
        '三年' => 94608000,
        '三年付' => 94608000,
    ];
    return $aliases[$desc] ?? 2678400;
}

function fb_upstream_host_status($status)
{
    $status = trim((string) $status);
    $allow = ['Unpaid', 'Pending', 'Active', 'Suspended', 'Deleted', 'Failed', 'Cancelled'];
    return in_array($status, $allow, true) ? $status : 'Active';
}

function fb_upstream_host_list($params)
{
    $supplierId = fb_int(fb_param($params, 'supplier_id', 0));
    if ($supplierId <= 0) {
        fb_json(400, '请选择供应商');
    }
    $supplier = fb_one('SELECT * FROM `idcsmart_supplier` WHERE `id`=? LIMIT 1', [$supplierId]);
    if (!$supplier) {
        fb_json(404, '供应商不存在');
    }
    if ((string) ($supplier['type'] ?? '') !== 'finance') {
        fb_json(400, '目前仅支持魔方财务（finance）供应商拉取已购主机');
    }

    $fetch = fb_upstream_hosts_fetch_all($supplier);
    if (empty($fetch['ok'])) {
        fb_json(400, $fetch['msg'] ?? '拉取上游主机失败');
    }
    $rows = is_array($fetch['list'] ?? null) ? $fetch['list'] : [];

    $mappings = fb_all(
        'SELECT up.`product_id`, up.`upstream_product_id`, p.`name` AS `product_name`, p.`price`, p.`cycle`, p.`hidden`
         FROM `idcsmart_upstream_product` up
         LEFT JOIN `idcsmart_product` p ON p.`id`=up.`product_id`
         WHERE up.`supplier_id`=?',
        [$supplierId]
    );
    $mapByUpstream = [];
    foreach ($mappings as $m) {
        $mapByUpstream[(int) $m['upstream_product_id']] = $m;
    }

    $importedRows = fb_all(
        'SELECT uh.`host_id`, uh.`upstream_host_id`, h.`client_id`, h.`name` AS `host_name`, h.`status`,
                c.`username`, c.`email`
         FROM `idcsmart_upstream_host` uh
         LEFT JOIN `idcsmart_host` h ON h.`id`=uh.`host_id`
         LEFT JOIN `idcsmart_client` c ON c.`id`=h.`client_id`
         WHERE uh.`supplier_id`=? AND uh.`upstream_host_id`>0',
        [$supplierId]
    );
    $importedByHost = [];
    foreach ($importedRows as $ir) {
        $importedByHost[(int) $ir['upstream_host_id']] = $ir;
    }

    $keyword = trim(fb_str(fb_param($params, 'keyword', '')));
    $onlyUnimported = fb_int(fb_param($params, 'only_unimported', 0)) ? true : false;
    $list = [];
    foreach ($rows as $row) {
        $uid = (int) ($row['id'] ?? 0);
        if ($uid <= 0) {
            continue;
        }
        $pid = (int) ($row['pid'] ?? $row['productid'] ?? $row['product_id'] ?? 0);
        $mapping = $mapByUpstream[$pid] ?? null;
        $imp = $importedByHost[$uid] ?? null;
        if ($onlyUnimported && $imp) {
            continue;
        }
        $assigned = $row['assignedips'] ?? [];
        if (is_array($assigned)) {
            $assignedText = implode(',', $assigned);
        } else {
            $assignedText = trim((string) $assigned);
        }
        $localClientName = '';
        if ($imp) {
            $localClientName = trim((string) ($imp['username'] ?? ''));
            if (!empty($imp['email'])) {
                $localClientName .= ($localClientName !== '' ? ' ' : '') . '<' . $imp['email'] . '>';
            }
        }
        $item = [
            'upstream_host_id' => $uid,
            'upstream_product_id' => $pid,
            'product_name' => (string) ($row['productname'] ?? ''),
            'domain' => (string) ($row['domain'] ?? ''),
            'status' => (string) ($row['domainstatus'] ?? ''),
            'status_desc' => (string) ($row['domainstatus_desc'] ?? ''),
            'ip' => (string) ($row['dedicatedip'] ?? ''),
            'assign_ip' => $assignedText,
            'billingcycle' => (string) ($row['billingcycle'] ?? ''),
            'cycle_desc' => (string) ($row['cycle_desc'] ?? ''),
            'regdate' => (int) ($row['regdate'] ?? 0),
            'nextduedate' => (int) ($row['nextduedate'] ?? 0),
            'amount' => (string) ($row['amount'] ?? ''),
            'local_product_id' => $mapping ? (int) $mapping['product_id'] : 0,
            'local_product_name' => $mapping ? (string) ($mapping['product_name'] ?? '') : '',
            'local_price' => $mapping ? (string) ($mapping['price'] ?? '') : '',
            'local_cycle' => $mapping ? (string) ($mapping['cycle'] ?? '') : '',
            'mapped' => $mapping ? true : false,
            'imported' => $imp ? true : false,
            'local_host_id' => $imp ? (int) $imp['host_id'] : 0,
            'local_client_id' => $imp ? (int) $imp['client_id'] : 0,
            'local_client_name' => $localClientName,
            'local_host_status' => $imp ? (string) ($imp['status'] ?? '') : '',
        ];
        if ($keyword !== '') {
            $haystack = $uid . ' ' . $pid . ' ' . $item['domain'] . ' ' . $item['product_name'] . ' ' . $item['ip'] . ' ' . $item['assign_ip'] . ' ' . $item['local_product_name'];
            if (stripos($haystack, $keyword) === false) {
                continue;
            }
        }
        $list[] = $item;
    }

    $page = max(1, fb_int(fb_param($params, 'page', 1)));
    $limit = fb_int(fb_param($params, 'limit', 20));
    if ($limit <= 0) {
        $limit = 20;
    }
    if ($limit > 200) {
        $limit = 200;
    }
    $total = count($list);
    $offset = ($page - 1) * $limit;
    return [
        'list' => array_slice($list, $offset, $limit),
        'count' => $total,
        'page' => $page,
        'limit' => $limit,
        'upstream_count' => count($rows),
    ];
}

function fb_upstream_host_import($params)
{
    $supplierId = fb_int(fb_param($params, 'supplier_id', 0));
    $clientId = fb_int(fb_param($params, 'client_id', 0));
    $hostIds = fb_array(fb_param($params, 'host_ids', []));
    $ids = [];
    foreach ($hostIds as $id) {
        $id = (int) $id;
        if ($id > 0) {
            $ids[$id] = true;
        }
    }
    $ids = array_keys($ids);
    if ($supplierId <= 0) {
        fb_json(400, '请选择供应商');
    }
    if ($clientId <= 0) {
        fb_json(400, '请选择目标用户');
    }
    if (!$ids) {
        fb_json(400, '请选择要同步的上游主机');
    }
    $client = fb_one('SELECT `id`,`username`,`email` FROM `idcsmart_client` WHERE `id`=? LIMIT 1', [$clientId]);
    if (!$client) {
        fb_json(404, '目标用户不存在');
    }
    $supplier = fb_one('SELECT * FROM `idcsmart_supplier` WHERE `id`=? LIMIT 1', [$supplierId]);
    if (!$supplier) {
        fb_json(404, '供应商不存在');
    }
    if ((string) ($supplier['type'] ?? '') !== 'finance') {
        fb_json(400, '目前仅支持魔方财务（finance）供应商拉取已购主机');
    }

    $fetch = fb_upstream_hosts_fetch_all($supplier);
    if (empty($fetch['ok'])) {
        fb_json(400, $fetch['msg'] ?? '拉取上游主机失败');
    }
    $byId = [];
    foreach (($fetch['list'] ?? []) as $row) {
        if (is_array($row) && !empty($row['id'])) {
            $byId[(int) $row['id']] = $row;
        }
    }

    $results = [];
    $success = 0;
    $skipped = 0;
    $failed = 0;
    $pdo = fb_db();
    foreach ($ids as $uid) {
        $row = $byId[$uid] ?? null;
        if (!$row) {
            $failed++;
            $results[] = ['upstream_host_id' => $uid, 'status' => 'failed', 'msg' => '上游未找到该主机'];
            continue;
        }
        $existing = fb_one(
            'SELECT uh.`host_id`, h.`client_id` FROM `idcsmart_upstream_host` uh
             LEFT JOIN `idcsmart_host` h ON h.`id`=uh.`host_id`
             WHERE uh.`supplier_id`=? AND uh.`upstream_host_id`=? LIMIT 1',
            [$supplierId, $uid]
        );
        if ($existing) {
            $skipped++;
            $results[] = [
                'upstream_host_id' => $uid,
                'status' => 'skipped',
                'host_id' => (int) $existing['host_id'],
                'msg' => '已同步过，本地产品 ID ' . (int) $existing['host_id'],
            ];
            continue;
        }
        $upstreamProductId = (int) ($row['pid'] ?? $row['productid'] ?? $row['product_id'] ?? 0);
        $mapping = fb_one(
            'SELECT * FROM `idcsmart_upstream_product` WHERE `supplier_id`=? AND `upstream_product_id`=? LIMIT 1',
            [$supplierId, $upstreamProductId]
        );
        if (!$mapping) {
            $failed++;
            $results[] = [
                'upstream_host_id' => $uid,
                'status' => 'failed',
                'msg' => '本地未添加该上游商品（上游商品 ID ' . $upstreamProductId . '），请先在「添加上游商品」中添加',
            ];
            continue;
        }
        $productId = (int) $mapping['product_id'];
        $product = fb_one('SELECT * FROM `idcsmart_product` WHERE `id`=? LIMIT 1', [$productId]);
        if (!$product) {
            $failed++;
            $results[] = [
                'upstream_host_id' => $uid,
                'status' => 'failed',
                'msg' => '本地商品不存在（商品 ID ' . $productId . '）',
            ];
            continue;
        }

        $now = time();
        $status = fb_upstream_host_status($row['domainstatus'] ?? 'Active');
        $cycleName = trim((string) ($product['cycle'] ?? ''));
        if ($cycleName === '' || strpos($cycleName, ',') !== false) {
            $cycleName = trim((string) ($row['cycle_desc'] ?? ''));
            if ($cycleName === '') {
                $cycleName = '月';
            }
        }
        $cycleSeconds = fb_upstream_host_cycle_seconds($row['billingcycle'] ?? '', $cycleName);
        $activeTime = (int) ($row['regdate'] ?? 0);
        if ($activeTime <= 0) {
            $activeTime = $now;
        }
        $dueTime = (int) ($row['nextduedate'] ?? 0);
        if ($dueTime <= 0) {
            $dueTime = $now + max($cycleSeconds, 2678400);
        }
        $name = trim((string) ($row['domain'] ?? ''));
        if ($name === '') {
            $name = 'upstream-' . $uid;
        }
        $name = mb_substr($name, 0, 100, 'UTF-8');
        $payType = (string) ($product['pay_type'] ?? 'recurring_prepayment');
        if (!in_array($payType, ['free', 'onetime', 'recurring_prepayment', 'recurring_postpaid'], true)) {
            $payType = 'recurring_prepayment';
        }
        $assigned = $row['assignedips'] ?? '';
        if (is_array($assigned)) {
            $assigned = implode(',', $assigned);
        }
        $assigned = trim((string) $assigned);
        $dedicateIp = trim((string) ($row['dedicatedip'] ?? ''));
        $ipNum = 0;
        if ($dedicateIp !== '') {
            $ipNum++;
        }
        if ($assigned !== '') {
            $ipNum += count(array_filter(explode(',', $assigned), function ($ip) use ($dedicateIp) {
                return trim($ip) !== '' && trim($ip) !== $dedicateIp;
            }));
        }
        $upstreamConfig = [
            'billingcycle' => (string) ($row['billingcycle'] ?? ''),
            'configoption' => $row['options'] ?? [],
        ];
        $hostData = [
            'client_id' => $clientId,
            'order_id' => 0,
            'product_id' => $productId,
            'server_id' => 0,
            'name' => $name,
            'status' => $status,
            'first_payment_amount' => fb_upstream_money($product['price'] ?? 0),
            'renew_amount' => fb_upstream_money($product['price'] ?? 0),
            'base_price' => fb_upstream_money($product['price'] ?? 0),
            'billing_cycle' => $payType,
            'billing_cycle_name' => $cycleName,
            'billing_cycle_time' => $cycleSeconds,
            'active_time' => $activeTime,
            'due_time' => $dueTime,
            'create_time' => $now,
            'update_time' => $now,
            'base_config_options' => json_encode($row['options'] ?? [], JSON_UNESCAPED_UNICODE),
            'is_delete' => 0,
        ];
        $upstreamHostData = [
            'supplier_id' => $supplierId,
            'upstream_host_id' => $uid,
            'upstream_info' => '',
            'upstream_configoption' => json_encode($upstreamConfig, JSON_UNESCAPED_UNICODE),
            'create_time' => $now,
            'update_time' => $now,
        ];
        $ipData = [
            'dedicate_ip' => $dedicateIp,
            'assign_ip' => $assigned,
            'ip_num' => $ipNum,
            'create_time' => $now,
            'update_time' => $now,
        ];
        try {
            $pdo->beginTransaction();
            $hostId = fb_insert('idcsmart_host', $hostData);
            $upstreamHostData['host_id'] = $hostId;
            fb_insert('idcsmart_upstream_host', $upstreamHostData);
            $ipData['host_id'] = $hostId;
            fb_insert('idcsmart_host_ip', $ipData);
            $pdo->commit();
            $success++;
            $results[] = [
                'upstream_host_id' => $uid,
                'status' => 'success',
                'host_id' => $hostId,
                'msg' => '同步成功，本地产品 ID ' . $hostId,
            ];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $failed++;
            $results[] = [
                'upstream_host_id' => $uid,
                'status' => 'failed',
                'msg' => '写入本地失败：' . $e->getMessage(),
            ];
        }
    }

    fb_json(200, '同步完成', [
        'success' => $success,
        'skipped' => $skipped,
        'failed' => $failed,
        'total' => count($ids),
        'client' => ['id' => (int) $client['id'], 'username' => (string) $client['username'], 'email' => (string) $client['email']],
        'results' => $results,
    ]);
}

function fb_upstream_agent_price_map($supplier, $items)
{
    $ids = [];
    foreach ($items as $item) {
        $id = (int) ($item['id'] ?? ($item['upstream_product_id'] ?? 0));
        if ($id > 0) {
            $ids[$id] = true;
        }
    }
    if (!$ids) {
        return [];
    }
    $login = fb_upstream_login_headers($supplier);
    if (!empty($login['error'])) {
        return [];
    }
    $url = rtrim(trim((string) ($supplier['url'] ?? '')), '/');
    $type = (string) ($supplier['type'] ?? 'default');
    $requests = [];
    foreach (array_keys($ids) as $id) {
        if ($type === 'whmcs') {
            $requests[$id] = [
                'url' => $url . '/modules/addons/idcsmart_reseller/logic/index.php?action=product_detail',
                'method' => 'POST',
                'data' => ['productid' => $id],
                'headers' => $login['headers'],
            ];
        } else {
            $prefix = $type === 'finance' ? '/api/product/' : '/api/v1/product/';
            $requests[$id] = [
                'url' => $url . $prefix . $id,
                'method' => 'GET',
                'data' => ['mode' => '', 'price_basis' => 'agent', 'self_defined_field_sync_all' => 1],
                'headers' => $login['headers'],
            ];
        }
    }
    $responses = fb_upstream_http_multi($requests, 15);
    $out = [];
    foreach ($responses as $id => $resp) {
        list($body, $status, $error) = $resp;
        if ($status !== 200 || !is_string($body) || $body === '') {
            continue;
        }
        $json = json_decode($body, true);
        if (!is_array($json)) {
            continue;
        }
        $product = $json['data']['product'] ?? null;
        if (!is_array($product) && $type === 'whmcs') {
            $product = $json['data'] ?? null;
        }
        if (!is_array($product) || !isset($product['price']) || !is_numeric($product['price'])) {
            continue;
        }
        $agentPrice = (string) $product['price'];
        $publicPrice = (isset($product['product_price']) && is_numeric($product['product_price']) && (float) $product['product_price'] > 0)
            ? (string) $product['product_price']
            : $agentPrice;
        $out[(int) $id] = ['agent' => $agentPrice, 'public' => $publicPrice];
    }
    return $out;
}

function fb_upstream_fetch_detail($supplier, $upstreamId, $useAuth = true)
{
    $url = rtrim(trim((string) ($supplier['url'] ?? '')), '/');
    if ($url === '') {
        return ['product' => [], 'error' => '供应商接口地址为空'];
    }
    $type = (string) ($supplier['type'] ?? 'default');
    $headers = [];
    if ($useAuth) {
        $login = fb_upstream_login_headers($supplier);
        if (!empty($login['error'])) {
            return ['product' => [], 'error' => $login['error']];
        }
        $headers = $login['headers'];
    }
    if ($type === 'whmcs') {
        $target = $url . '/modules/addons/idcsmart_reseller/logic/index.php?action=product_detail';
        list($body, $status, $error) = fb_upstream_http($target, 'POST', ['productid' => (int) $upstreamId], 30, $headers);
    } else {
        $prefix = $type === 'finance' ? '/api/product/' : '/api/v1/product/';
        $target = $url . $prefix . (int) $upstreamId;
        list($body, $status, $error) = fb_upstream_http($target, 'GET', [
            'mode' => '',
            'price_basis' => 'agent',
            'self_defined_field_sync_all' => 1,
        ], 30, $headers);
    }
    if ($status !== 200 || !is_string($body) || $body === '') {
        return ['product' => [], 'error' => '拉取上游商品详情失败' . ($error !== '' ? '：' . $error : '')];
    }
    $json = json_decode($body, true);
    if (!is_array($json)) {
        return ['product' => [], 'error' => '上游商品详情返回格式异常'];
    }
    $product = $json['data']['product'] ?? null;
    if (!is_array($product) && $type === 'whmcs') {
        $product = $json['data'] ?? null;
    }
    if (!is_array($product) || !$product) {
        $msg = trim((string) ($json['msg'] ?? ''));
        return ['product' => [], 'error' => '获取上游商品详情失败' . ($msg !== '' ? '：' . $msg : '')];
    }
    return ['product' => $product, 'error' => ''];
}

function fb_upstream_fetch_module($supplier, $upstreamId, $product = [])
{
    $url = rtrim(trim((string) ($supplier['url'] ?? '')), '/');
    $type = (string) ($supplier['type'] ?? 'default');
    $module = '';
    if ($type !== 'whmcs' && $url !== '') {
        $prefix = $type === 'finance' ? '/api/product/' : '/api/v1/product/';
        $target = $url . $prefix . (int) $upstreamId . '/resource';
        list($body, $status, $error) = fb_upstream_http($target, 'GET', ['sync' => 0]);
        if (is_string($body) && $body !== '') {
            $json = json_decode($body, true);
            if (is_array($json)) {
                $module = trim((string) ($json['data']['module'] ?? ''));
            }
        }
    }
    if ($module === '' && is_array($product)) {
        $module = trim((string) ($product['module'] ?? ''));
    }
    if (!preg_match('/^[a-z][a-z0-9_]*$/', $module)) {
        return '';
    }
    return $module;
}

function fb_upstream_local_map($supplierId = 0)
{
    $sql = 'SELECT u.`supplier_id`,u.`upstream_product_id`,u.`product_id`,p.`price`,p.`cycle`,p.`hidden`
            FROM `idcsmart_upstream_product` u
            LEFT JOIN `idcsmart_product` p ON p.`id`=u.`product_id`';
    $bind = [];
    if ($supplierId > 0) {
        $sql .= ' WHERE u.`supplier_id`=?';
        $bind[] = $supplierId;
    }
    $rows = fb_all($sql, $bind);
    $map = [];
    foreach ($rows as $row) {
        $key = (int) $row['supplier_id'] . ':' . (int) $row['upstream_product_id'];
        $map[$key] = $row;
    }
    return $map;
}

function fb_supplier_products($supplierId, $params)
{
    $supplier = fb_one('SELECT * FROM `idcsmart_supplier` WHERE `id`=? LIMIT 1', [$supplierId]);
    if (!$supplier) {
        fb_json(404, '供应商不存在');
    }
    $url = rtrim(trim((string) ($supplier['url'] ?? '')), '/');
    if ($url === '') {
        fb_json(400, '供应商接口地址为空');
    }
    $type = (string) ($supplier['type'] ?? 'default');
    if ($type === 'whmcs') {
        $target = $url . '/modules/addons/idcsmart_reseller/logic/index.php?action=product_listing';
        list($body, $status, $error) = fb_upstream_http($target, 'POST', []);
    } elseif ($type === 'finance') {
        $target = $url . '/api/product/list';
        list($body, $status, $error) = fb_upstream_http($target, 'GET', []);
    } else {
        $target = $url . '/api/v1/product';
        list($body, $status, $error) = fb_upstream_http($target, 'GET', []);
    }
    if ($status !== 200 || !is_string($body) || $body === '') {
        fb_json(400, '拉取上游商品失败' . ($error !== '' ? '：' . $error : ''));
    }
    $json = json_decode($body, true);
    if (!is_array($json)) {
        fb_json(400, '上游返回数据格式异常');
    }
    $list = $json['data']['list'] ?? ($json['list'] ?? []);
    if (!is_array($list)) {
        $list = [];
    }
    if (empty($list) && isset($json['status']) && (int) $json['status'] !== 200) {
        fb_json(400, (string) ($json['msg'] ?? '上游接口返回失败'));
    }
    $keyword = trim((string) fb_param($params, 'keywords', ''));
    if ($keyword !== '') {
        $list = array_values(array_filter($list, function ($item) use ($keyword) {
            $name = (string) ($item['name'] ?? '');
            $desc = (string) ($item['description'] ?? '');
            return stripos($name, $keyword) !== false || stripos($desc, $keyword) !== false;
        }));
    }
    $total = count($list);
    $page = max(1, fb_int(fb_param($params, 'page', 1), 1));
    $limit = fb_int(fb_param($params, 'limit', 20), 20);
    if ($limit < 1) {
        $limit = 20;
    }
    if ($limit > 200) {
        $limit = 200;
    }
    $localMap = fb_upstream_local_map($supplierId);
    $offset = ($page - 1) * $limit;
    $sliced = array_slice($list, $offset, $limit);
    $agentPrices = fb_upstream_agent_price_map($supplier, $sliced);
    $out = [];
    foreach ($sliced as $item) {
        if (!is_array($item)) {
            continue;
        }
        $item['id'] = (int) ($item['id'] ?? 0);
        $item['gid'] = (int) ($item['gid'] ?? 0);
        $item['name'] = (string) ($item['name'] ?? '');
        $item['description'] = (string) ($item['description'] ?? '');
        $item['price'] = isset($item['price']) ? (string) $item['price'] : '0.00';
        $item['cycle'] = (string) ($item['cycle'] ?? ($item['billingcycle_zh'] ?? ''));
        $item['type'] = (string) ($item['type'] ?? 'default');
        $item['supplier_id'] = $supplierId;
        $item['supplier_name'] = (string) ($supplier['name'] ?? '');
        $local = $localMap[$supplierId . ':' . $item['id']] ?? null;
        $item['agent'] = $local ? 1 : 0;
        $item['local_product_id'] = $local ? (int) $local['product_id'] : 0;
        $item['local_price'] = $local ? (string) $local['price'] : '';
        $item['local_cycle'] = $local ? (string) $local['cycle'] : '';
        $item['local_hidden'] = $local ? (int) $local['hidden'] : 0;
        $item['agent_price'] = isset($agentPrices[$item['id']]['agent']) ? (string) $agentPrices[$item['id']]['agent'] : '';
        $item['public_price'] = isset($agentPrices[$item['id']]['public']) ? (string) $agentPrices[$item['id']]['public'] : $item['price'];
        $out[] = $item;
    }
    return ['list' => $out, 'count' => $total];
}

function fb_recommend_products($params)
{
    $query = [
        'page' => max(1, fb_int(fb_param($params, 'page', 1), 1)),
        'limit' => max(1, min(100, fb_int(fb_param($params, 'limit', 20), 20))),
    ];
    $keyword = trim((string) fb_param($params, 'keywords', ''));
    if ($keyword !== '') {
        $query['keywords'] = $keyword;
    }
    list($body, $status, $error) = fb_upstream_http('https://my.idcsmart.com/console/v1/recommend/product', 'GET', $query, 30);
    if ($status !== 200 || !is_string($body) || $body === '') {
        fb_json(400, '拉取推荐商品失败' . ($error !== '' ? '：' . $error : ''));
    }
    $json = json_decode($body, true);
    if (!is_array($json)) {
        fb_json(400, '推荐商品接口返回数据格式异常');
    }
    $list = $json['data']['list'] ?? [];
    if (!is_array($list)) {
        $list = [];
    }
    $suppliers = fb_all('SELECT `id`,`type`,`name`,`url`,`username`,`token`,`secret` FROM `idcsmart_supplier`');
    $supplierByUrl = [];
    $supplierById = [];
    foreach ($suppliers as $sup) {
        $key = str_replace(['https://', 'http://'], '', trim((string) ($sup['url'] ?? ''), '/'));
        $supplierByUrl[$key] = $sup;
        $supplierById[(int) $sup['id']] = $sup;
    }
    $localMap = fb_upstream_local_map();
    $itemsBySupplier = [];
    foreach ($list as $item) {
        if (!is_array($item)) {
            continue;
        }
        $itemUrl = str_replace(['https://', 'http://'], '', trim((string) ($item['url'] ?? ''), '/'));
        $supplier = $supplierByUrl[$itemUrl] ?? null;
        $supplierId = $supplier ? (int) $supplier['id'] : 0;
        $upstreamId = (int) ($item['upstream_product_id'] ?? 0);
        if ($supplierId > 0 && $upstreamId > 0) {
            $itemsBySupplier[$supplierId][] = ['id' => $upstreamId];
        }
    }
    $agentPriceMaps = [];
    foreach ($itemsBySupplier as $sid => $items) {
        if (isset($supplierById[$sid])) {
            $agentPriceMaps[$sid] = fb_upstream_agent_price_map($supplierById[$sid], $items);
        }
    }
    $out = [];
    foreach ($list as $item) {
        if (!is_array($item)) {
            continue;
        }
        $itemUrl = str_replace(['https://', 'http://'], '', trim((string) ($item['url'] ?? ''), '/'));
        $supplier = $supplierByUrl[$itemUrl] ?? null;
        $supplierId = $supplier ? (int) $supplier['id'] : 0;
        $upstreamId = (int) ($item['upstream_product_id'] ?? 0);
        $item['supplier'] = $supplier ? [
            'id' => $supplierId,
            'name' => (string) $supplier['name'],
            'username' => (string) $supplier['username'],
        ] : new \stdClass();
        $item['supplier_id'] = $supplierId;
        $local = $supplierId > 0 ? ($localMap[$supplierId . ':' . $upstreamId] ?? null) : null;
        $item['agent'] = $local ? 1 : 0;
        $item['local_product_id'] = $local ? (int) $local['product_id'] : 0;
        $item['local_price'] = $local ? (string) $local['price'] : '';
        $item['local_cycle'] = $local ? (string) $local['cycle'] : '';
        $item['local_hidden'] = $local ? (int) $local['hidden'] : 0;
        $item['agent_price'] = isset($agentPriceMaps[$supplierId][$upstreamId]['agent']) ? (string) $agentPriceMaps[$supplierId][$upstreamId]['agent'] : '';
        $item['public_price'] = isset($agentPriceMaps[$supplierId][$upstreamId]['public']) ? (string) $agentPriceMaps[$supplierId][$upstreamId]['public'] : (isset($item['price']) ? (string) $item['price'] : '');
        $item['gid'] = (int) ($item['gid'] ?? 0);
        $out[] = $item;
    }
    return ['list' => $out, 'count' => (int) ($json['data']['count'] ?? count($out))];
}

function fb_upstream_product_list($params)
{
    [$page, $limit, $offset] = fb_page($params, 20);
    $where = '1=1';
    $bind = [];
    $keywords = trim((string) fb_param($params, 'keywords', ''));
    if ($keywords !== '') {
        $like = fb_like($keywords);
        $where .= ' AND (p.`id` LIKE ? OR p.`name` LIKE ? OR p.`description` LIKE ?)';
        $bind[] = $like;
        $bind[] = $like;
        $bind[] = $like;
    }
    $supplierId = fb_int(fb_param($params, 'supplier_id', 0));
    if ($supplierId > 0) {
        $where .= ' AND u.`supplier_id`=?';
        $bind[] = $supplierId;
    }
    $countRow = fb_one('SELECT COUNT(*) AS c FROM `idcsmart_upstream_product` u LEFT JOIN `idcsmart_product` p ON p.`id`=u.`product_id` WHERE ' . $where, $bind);
    $total = (int) ($countRow['c'] ?? 0);
    $rows = fb_all(
        'SELECT u.*,p.`name`,p.`description`,p.`auto_setup`,p.`pay_type`,p.`price`,p.`cycle`,p.`hidden`,p.`product_group_id`,p.`stock_control`,p.`qty`,
                pg.`name` AS `product_group_name_second`,pg.`parent_id` AS `product_group_parent_id`,
                pgf.`name` AS `product_group_name_first`,
                s.`name` AS `supplier_name`
         FROM `idcsmart_upstream_product` u
         LEFT JOIN `idcsmart_product` p ON p.`id`=u.`product_id`
         LEFT JOIN `idcsmart_product_group` pg ON pg.`id`=p.`product_group_id`
         LEFT JOIN `idcsmart_product_group` pgf ON pgf.`id`=pg.`parent_id`
         LEFT JOIN `idcsmart_supplier` s ON s.`id`=u.`supplier_id`
         WHERE ' . $where . '
         ORDER BY COALESCE(pgf.`id`,0) ASC, COALESCE(p.`product_group_id`,0) ASC, u.`product_id` ASC
         LIMIT ' . $limit . ' OFFSET ' . $offset,
        $bind
    );
    $out = [];
    foreach ($rows as $r) {
        $r['id'] = (int) $r['product_id'];
        $r['product_id'] = (int) $r['product_id'];
        $r['supplier_id'] = (int) $r['supplier_id'];
        $r['upstream_product_id'] = (int) $r['upstream_product_id'];
        $r['product_group_id'] = (int) ($r['product_group_id'] ?? 0);
        $r['product_group_id_second'] = $r['product_group_id'];
        $r['product_group_id_first'] = (int) ($r['product_group_parent_id'] ?? 0);
        $r['product_group_name_second'] = (string) ($r['product_group_name_second'] ?? '');
        $r['product_group_name_first'] = (string) ($r['product_group_name_first'] ?? '');
        $r['supplier_name'] = (string) ($r['supplier_name'] ?? '');
        $r['name'] = (string) ($r['name'] ?? '');
        $r['price'] = isset($r['price']) ? (string) $r['price'] : '0.00';
        $r['upstream_price'] = isset($r['upstream_price']) ? (string) $r['upstream_price'] : '0.00';
        $r['cycle'] = (string) ($r['cycle'] ?? '');
        $r['hidden'] = (int) ($r['hidden'] ?? 0);
        $r['stock_control'] = (int) ($r['stock_control'] ?? 0);
        $r['qty'] = (int) ($r['qty'] ?? 0);
        $r['profit_type'] = (int) ($r['profit_type'] ?? 0);
        $r['profit_percent'] = isset($r['profit_percent']) ? (string) $r['profit_percent'] : '0';
        $r['renew_profit_type'] = (int) ($r['renew_profit_type'] ?? 0);
        $r['renew_profit_percent'] = isset($r['renew_profit_percent']) ? (string) $r['renew_profit_percent'] : '0';
        $r['upgrade_profit_type'] = (int) ($r['upgrade_profit_type'] ?? 0);
        $r['upgrade_profit_percent'] = isset($r['upgrade_profit_percent']) ? (string) $r['upgrade_profit_percent'] : '0';
        $out[] = $r;
    }
    return ['list' => $out, 'count' => $total];
}

function fb_upstream_create_product($params)
{
    $supplierId = fb_int(fb_param($params, 'supplier_id', 0));
    $upstreamProductId = fb_int(fb_param($params, 'upstream_product_id', 0));
    $name = fb_str(fb_param($params, 'name', ''));
    $groupId = fb_int(fb_param($params, 'product_group_id', 0));
    $supplier = fb_one('SELECT * FROM `idcsmart_supplier` WHERE `id`=? LIMIT 1', [$supplierId]);
    if (!$supplier) {
        return ['ok' => false, 'msg' => '请选择有效的供应商'];
    }
    if ($upstreamProductId <= 0) {
        return ['ok' => false, 'msg' => '请选择上游商品'];
    }
    if ($name === '') {
        return ['ok' => false, 'msg' => '请填写商品名称'];
    }
    if ($groupId <= 0) {
        return ['ok' => false, 'msg' => '请选择二级分组'];
    }
    if (fb_one('SELECT `id` FROM `idcsmart_upstream_product` WHERE `supplier_id`=? AND `upstream_product_id`=? LIMIT 1', [$supplierId, $upstreamProductId])) {
        return ['ok' => false, 'msg' => '该上游商品已添加，请在商品管理中查看'];
    }
    $group = fb_one('SELECT `id`,`parent_id` FROM `idcsmart_product_group` WHERE `id`=? LIMIT 1', [$groupId]);
    if (!$group || (int) $group['parent_id'] <= 0) {
        return ['ok' => false, 'msg' => '商品必须挂在二级分组下'];
    }
    $detailResult = fb_upstream_fetch_detail($supplier, $upstreamProductId);
    if (!empty($detailResult['error'])) {
        return ['ok' => false, 'msg' => $detailResult['error']];
    }
    $detail = $detailResult['product'];
    $module = fb_upstream_fetch_module($supplier, $upstreamProductId, $detail);
    if ($module === '') {
        return ['ok' => false, 'msg' => '无法获取上游商品模块信息，请检查供应商接口'];
    }
    $rate = is_numeric($supplier['rate'] ?? null) && (float) $supplier['rate'] > 0 ? (float) $supplier['rate'] : 1.0;
    $agentPrice = (float) ($detail['price'] ?? 0);
    $publicPrice = (isset($detail['product_price']) && is_numeric($detail['product_price']) && (float) $detail['product_price'] > 0)
        ? (float) $detail['product_price']
        : $agentPrice;
    $upstreamPrice = round($agentPrice * $rate, 2);
    $publicPriceLocal = round($publicPrice * $rate, 2);
    $profitType = fb_int(fb_param($params, 'profit_type', 0)) ? 1 : 0;
    $profitPercent = (float) fb_str(fb_param($params, 'profit_percent', '0'));
    $localPrice = $profitType === 1 ? $publicPriceLocal + $profitPercent : $publicPriceLocal * (1 + $profitPercent / 100);
    $localPrice = max(0, round($localPrice, 2));
    $renewType = fb_int(fb_param($params, 'renew_profit_type', 0)) ? 1 : 0;
    $renewPercent = (float) fb_str(fb_param($params, 'renew_profit_percent', '0'));
    $upgradeType = fb_int(fb_param($params, 'upgrade_profit_type', 0)) ? 1 : 0;
    $upgradePercent = (float) fb_str(fb_param($params, 'upgrade_profit_percent', '0'));
    $description = fb_str(fb_param($params, 'description', ''));
    if (trim($description) === '') {
        $description = (string) ($detail['description'] ?? '');
    }
    if (fb_int(fb_param($params, 'optimize_description', 0))) {
        $description = fb_optimize_product_description($name, $description);
    }
    $payType = (string) ($detail['pay_type'] ?? 'recurring_prepayment');
    if ($payType === 'recurring' || $payType === '') {
        $payType = 'recurring_prepayment';
    }
    $cycle = fb_upstream_cycle_label($detail);
    $now = time();
    $maxOrder = fb_one('SELECT COALESCE(MAX(`order`),0) AS m FROM `idcsmart_product`');
    $productData = [
        'name' => $name,
        'product_group_id' => $groupId,
        'description' => $description,
        'hidden' => 0,
        'stock_control' => isset($detail['stock_control']) ? ((int) $detail['stock_control'] ? 1 : 0) : 0,
        'qty' => isset($detail['qty']) ? max(0, (int) $detail['qty']) : 0,
        'pay_type' => $payType,
        'auto_setup' => fb_int(fb_param($params, 'auto_setup', 1)) ? 1 : 0,
        'type' => 'server',
        'rel_id' => 0,
        'order' => (int) ($maxOrder['m'] ?? 0) + 1,
        'product_id' => 0,
        'price' => fb_upstream_money($localPrice),
        'cycle' => $cycle,
        'email_notice_setting' => '[]',
        'sms_notice_setting' => '[]',
        'create_time' => $now,
        'update_time' => $now,
        'renew_rule' => isset($detail['renew_rule']) ? (string) $detail['renew_rule'] : 'due',
        'natural_month_prepaid' => isset($detail['natural_month_prepaid']) ? ((int) $detail['natural_month_prepaid'] ? 1 : 0) : 0,
    ];
    foreach (['custom_host_name', 'custom_host_name_prefix', 'custom_host_name_string_allow', 'custom_host_name_string_length'] as $extraKey) {
        if (isset($detail[$extraKey]) && is_scalar($detail[$extraKey])) {
            $productData[$extraKey] = $detail[$extraKey];
        }
    }
    $productId = fb_insert('idcsmart_product', $productData);
    fb_insert('idcsmart_upstream_product', [
        'supplier_id' => $supplierId,
        'product_id' => $productId,
        'upstream_product_id' => $upstreamProductId,
        'profit_percent' => fb_str($profitPercent),
        'profit_type' => $profitType,
        'renew_profit_percent' => fb_str($renewPercent),
        'renew_profit_type' => $renewType,
        'upgrade_profit_percent' => fb_str($upgradePercent),
        'upgrade_profit_type' => $upgradeType,
        'certification' => fb_int(fb_param($params, 'certification', 0)) ? 1 : 0,
        'res_module' => $module,
        'sync' => 0,
        'mode' => 'only_api',
        'price_basis' => 'standard',
        'upstream_price' => fb_upstream_money($upstreamPrice),
        'need_manual_sync' => 0,
        'last_sync_time' => $now,
        'create_time' => $now,
        'update_time' => $now,
    ]);
    return ['ok' => true, 'data' => [
        'id' => $productId,
        'price' => fb_upstream_money($localPrice),
        'upstream_price' => fb_upstream_money($upstreamPrice),
        'cycle' => $cycle,
        'res_module' => $module,
    ]];
}

function fb_upstream_product_save($params)
{
    $res = fb_upstream_create_product($params);
    if (empty($res['ok'])) {
        fb_json(400, $res['msg'] ?? '添加失败');
    }
    fb_json(200, '已添加，可在「商品管理」里查看', $res['data'] ?? []);
}

function fb_upstream_batch_add($params)
{
    @set_time_limit(120);
    $items = fb_array(fb_param($params, 'items', []));
    if (!$items) {
        fb_json(400, '请先勾选要添加的商品');
    }
    $groupId = fb_int(fb_param($params, 'product_group_id', 0));
    if ($groupId <= 0) {
        fb_json(400, '请选择二级分组');
    }
    $shared = [
        'product_group_id' => $groupId,
        'profit_type' => fb_int(fb_param($params, 'profit_type', 0)) ? 1 : 0,
        'profit_percent' => fb_str(fb_param($params, 'profit_percent', '0')),
        'renew_profit_type' => fb_int(fb_param($params, 'renew_profit_type', 0)) ? 1 : 0,
        'renew_profit_percent' => fb_str(fb_param($params, 'renew_profit_percent', '0')),
        'upgrade_profit_type' => fb_int(fb_param($params, 'upgrade_profit_type', 0)) ? 1 : 0,
        'upgrade_profit_percent' => fb_str(fb_param($params, 'upgrade_profit_percent', '0')),
        'auto_setup' => fb_int(fb_param($params, 'auto_setup', 1)) ? 1 : 0,
        'certification' => fb_int(fb_param($params, 'certification', 0)) ? 1 : 0,
        'optimize_description' => fb_int(fb_param($params, 'optimize_description', 0)) ? 1 : 0,
    ];
    $added = [];
    $failed = [];
    $firstError = '';
    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }
        $supplierId = fb_int($item['supplier_id'] ?? 0);
        $upstreamProductId = fb_int($item['upstream_product_id'] ?? ($item['id'] ?? 0));
        $name = fb_str($item['name'] ?? '');
        if ($supplierId <= 0 || $upstreamProductId <= 0 || $name === '') {
            $failed[] = ['name' => $name, 'msg' => '参数不完整'];
            continue;
        }
        $itemParams = array_merge($shared, [
            'supplier_id' => $supplierId,
            'upstream_product_id' => $upstreamProductId,
            'name' => $name,
            'description' => fb_str($item['description'] ?? ''),
        ]);
        $res = fb_upstream_create_product($itemParams);
        if (!empty($res['ok'])) {
            $added[] = $res['data'];
        } else {
            $msg = $res['msg'] ?? '添加失败';
            if ($firstError === '') {
                $firstError = $msg;
            }
            $failed[] = ['name' => $name, 'msg' => $msg];
        }
    }
    if (!$added) {
        fb_json(400, $firstError !== '' ? $firstError : '添加失败', ['added' => [], 'failed' => $failed]);
    }
    $msg = '已添加 ' . count($added) . ' 个商品' . ($failed ? '，失败 ' . count($failed) . ' 个' : '');
    fb_json(200, $msg, ['added' => $added, 'failed' => $failed]);
}

function fb_upstream_product_update($id, $params)
{
    $target = $id;
    if (isset($params['id'])) {
        $target = fb_int($params['id'], $id);
    }
    $row = fb_one('SELECT * FROM `idcsmart_upstream_product` WHERE `product_id`=? OR `id`=? LIMIT 1', [$target, $target]);
    if (!$row) {
        fb_json(404, '上游商品不存在');
    }
    $allowed = ['profit_type', 'profit_percent', 'renew_profit_type', 'renew_profit_percent', 'upgrade_profit_type', 'upgrade_profit_percent', 'certification', 'sync', 'mode', 'price_basis', 'supplier_id', 'upstream_product_id'];
    $data = [];
    foreach ($allowed as $k) {
        if (array_key_exists($k, $params)) {
            $data[$k] = in_array($k, ['profit_type', 'renew_profit_type', 'upgrade_profit_type', 'certification', 'sync', 'supplier_id', 'upstream_product_id'], true) ? fb_int($params[$k]) : fb_str($params[$k]);
        }
    }
    if ($data) {
        $data['update_time'] = time();
        fb_update('idcsmart_upstream_product', $data, '`id`=?', [(int) $row['id']]);
    }
    fb_json(200, '已保存');
}

function fb_upstream_batch_ids($params)
{
    $ids = fb_array(fb_param($params, 'ids', []));
    $out = [];
    foreach ($ids as $id) {
        $id = (int) $id;
        if ($id > 0 && !in_array($id, $out, true)) {
            $out[] = $id;
        }
    }
    return $out;
}

function fb_clean_description_lines($raw)
{
    $raw = (string) $raw;
    /* 上游描述常把 HTML 标签实体编码后存储，先解码再按 HTML 解析，避免标签被当成普通文字或漏行 */
    for ($i = 0; $i < 2; $i++) {
        $raw = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    $raw = preg_replace('/<!--.*?-->/s', '', $raw);
    $raw = preg_replace('#<br\s*/?>#i', "\n", $raw);
    $raw = preg_replace('#</br>#i', "\n", $raw);
    $raw = preg_replace('#</(p|div|li|tr|h[1-6])>#i', "\n", $raw);
    $raw = preg_replace('#<li[^>]*>#i', '', $raw);
    $raw = preg_replace('#</td>#i', ' ', $raw);
    $raw = strip_tags($raw);
    $raw = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $raw = str_replace(["\r\n", "\r"], "\n", $raw);
    $lines = [];
    foreach (explode("\n", $raw) as $line) {
        $line = trim(preg_replace('/\s+/u', ' ', $line));
        if ($line !== '') {
            $lines[] = $line;
        }
    }
    return $lines;
}

function fb_optimize_product_description($name, $raw)
{
    $raw = (string) $raw;
    $lines = fb_clean_description_lines($raw);
    if (!$lines) {
        $lines = [(string) $name];
    }
    $colors = [
        ['bg' => '#f0f9eb', 'border' => '#e1f3d8', 'color' => '#67c23a'],
        ['bg' => '#fef0f0', 'border' => '#fde2e2', 'color' => '#f56c6c'],
        ['bg' => '#ecf5ff', 'border' => '#d9ecff', 'color' => '#1677FF'],
        ['bg' => '#fdf6ec', 'border' => '#faecd8', 'color' => '#e6a23c'],
        ['bg' => '#f3ecff', 'border' => '#e2d4ff', 'color' => '#7a4dd6'],
    ];
    $parts = '';
    foreach ($lines as $index => $line) {
        $c = $colors[$index % count($colors)];
        if (preg_match('/^([^:：]+)[:：](.*)$/us', $line, $m)) {
            $label = htmlspecialchars($m[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $value = htmlspecialchars(trim($m[2]), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $content = '<b>' . $label . '：</b>' . $value;
        } else {
            $content = htmlspecialchars($line, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
        $parts .= '<p style="background:' . $c['bg'] . ';border:1px solid ' . $c['border'] . ';color:' . $c['color'] . ';font-size:12px;padding:5px 10px;border-radius:4px;margin:0 0 6px;line-height:1.6;">' . $content . '</p>';
    }
    return '<div style="padding:10px 14px 6px;">' . $parts . '</div>';
}

function fb_upstream_batch_description($params)
{
    $ids = fb_upstream_batch_ids($params);
    if (!$ids) {
        fb_json(400, '请先选择商品');
    }
    $updated = 0;
    $failed = [];
    foreach ($ids as $id) {
        $product = fb_one('SELECT `id`,`name`,`description` FROM `idcsmart_product` WHERE `id`=? LIMIT 1', [$id]);
        $upstream = fb_one('SELECT `id` FROM `idcsmart_upstream_product` WHERE `product_id`=? LIMIT 1', [$id]);
        if (!$product || !$upstream) {
            $failed[] = $id;
            continue;
        }
        $html = fb_optimize_product_description((string) $product['name'], (string) $product['description']);
        fb_update('idcsmart_product', ['description' => $html, 'update_time' => time()], '`id`=?', [$id]);
        $updated++;
    }
    if ($updated === 0) {
        fb_json(400, '没有可优化的上游商品');
    }
    fb_json(200, '已优化 ' . $updated . ' 个商品描述', ['updated' => $updated, 'failed' => $failed]);
}

function fb_upstream_batch_markup($params)
{
    @set_time_limit(120);
    $ids = fb_upstream_batch_ids($params);
    if (!$ids) {
        fb_json(400, '请先选择商品');
    }
    $profitType = fb_int(fb_param($params, 'profit_type', 0)) ? 1 : 0;
    $profitValue = (float) fb_str(fb_param($params, 'profit_percent', '0'));
    if ($profitValue < 0) {
        fb_json(400, '加价数值不能小于 0');
    }
    $updated = 0;
    $failed = [];
    $products = [];
    $upstreams = [];
    $supplierCache = [];
    $itemsBySupplier = [];
    foreach ($ids as $id) {
        $product = fb_one('SELECT `id`,`name`,`cycle`,`pay_type`,`stock_control`,`qty` FROM `idcsmart_product` WHERE `id`=? LIMIT 1', [$id]);
        $upstream = fb_one('SELECT * FROM `idcsmart_upstream_product` WHERE `product_id`=? LIMIT 1', [$id]);
        if (!$product || !$upstream) {
            $failed[] = $id;
            continue;
        }
        $products[$id] = $product;
        $upstreams[$id] = $upstream;
        $sid = (int) $upstream['supplier_id'];
        $uid = (int) $upstream['upstream_product_id'];
        if (!isset($supplierCache[$sid])) {
            $supplierCache[$sid] = fb_one('SELECT * FROM `idcsmart_supplier` WHERE `id`=? LIMIT 1', [$sid]);
        }
        if ($supplierCache[$sid] && $uid > 0) {
            $itemsBySupplier[$sid][] = ['id' => $uid];
        }
    }
    $priceMap = [];
    foreach ($itemsBySupplier as $sid => $items) {
        $supplier = $supplierCache[$sid];
        if (!$supplier) {
            continue;
        }
        $rate = is_numeric($supplier['rate'] ?? null) && (float) $supplier['rate'] > 0 ? (float) $supplier['rate'] : 1.0;
        $map = fb_upstream_agent_price_map($supplier, $items);
        foreach ($map as $uid => $pair) {
            $priceMap[$sid . ':' . (int) $uid] = [
                'agent' => round((float) ($pair['agent'] ?? 0) * $rate, 2),
                'public' => round((float) ($pair['public'] ?? ($pair['agent'] ?? 0)) * $rate, 2),
            ];
        }
    }
    foreach ($products as $id => $product) {
        $upstream = $upstreams[$id];
        $sid = (int) $upstream['supplier_id'];
        $uid = (int) $upstream['upstream_product_id'];
        $priceKey = $sid . ':' . $uid;
        $pair = $priceMap[$priceKey] ?? null;
        $upstreamPrice = $pair ? (float) $pair['agent'] : (isset($upstream['upstream_price']) ? (float) $upstream['upstream_price'] : 0.0);
        $publicPrice = $pair ? (float) $pair['public'] : 0.0;
        $upstreamUpdate = [];
        $productUpdate = [];
        if ($pair) {
            $upstreamUpdate['upstream_price'] = fb_upstream_money($upstreamPrice);
        }
        $needRepair = $upstreamPrice <= 0 || $publicPrice <= 0 || empty($upstream['res_module']) || trim((string) ($product['cycle'] ?? '')) === '';
        if ($needRepair) {
            $supplier = $supplierCache[$sid] ?? null;
            if ($supplier) {
                $detailResult = fb_upstream_fetch_detail($supplier, $uid);
                if (empty($detailResult['error'])) {
                    $detail = $detailResult['product'];
                    $rate = is_numeric($supplier['rate'] ?? null) && (float) $supplier['rate'] > 0 ? (float) $supplier['rate'] : 1.0;
                    $detailAgent = (float) ($detail['price'] ?? 0);
                    $detailPublic = (isset($detail['product_price']) && is_numeric($detail['product_price']) && (float) $detail['product_price'] > 0)
                        ? (float) $detail['product_price']
                        : $detailAgent;
                    if ($upstreamPrice <= 0) {
                        $upstreamPrice = round($detailAgent * $rate, 2);
                        $upstreamUpdate['upstream_price'] = fb_upstream_money($upstreamPrice);
                    }
                    if ($publicPrice <= 0) {
                        $publicPrice = round($detailPublic * $rate, 2);
                    }
                    if (empty($upstream['res_module'])) {
                        $module = fb_upstream_fetch_module($supplier, $uid, $detail);
                        if ($module !== '') {
                            $upstreamUpdate['res_module'] = $module;
                        }
                    }
                    if (trim((string) ($product['cycle'] ?? '')) === '') {
                        $productUpdate['cycle'] = fb_upstream_cycle_label($detail);
                    }
                    $payType = (string) ($detail['pay_type'] ?? '');
                    if (($payType === 'recurring' || $payType === '') && empty($product['pay_type'])) {
                        $payType = 'recurring_prepayment';
                    }
                    if ($payType !== '' && empty($product['pay_type'])) {
                        $productUpdate['pay_type'] = $payType;
                    }
                    if (isset($detail['stock_control'])) {
                        $productUpdate['stock_control'] = (int) $detail['stock_control'] ? 1 : 0;
                    }
                    if (isset($detail['qty'])) {
                        $productUpdate['qty'] = max(0, (int) $detail['qty']);
                    }
                }
            }
        }
        $basePrice = $publicPrice > 0 ? $publicPrice : $upstreamPrice;
        $newPrice = $profitType === 1 ? $basePrice + $profitValue : $basePrice * (1 + $profitValue / 100);
        $newPrice = max(0, round($newPrice, 2));
        $productUpdate['price'] = fb_upstream_money($newPrice);
        $productUpdate['update_time'] = time();
        fb_update('idcsmart_product', $productUpdate, '`id`=?', [$id]);
        $upstreamUpdate['price_basis'] = 'standard';
        $upstreamUpdate['profit_type'] = $profitType;
        $upstreamUpdate['profit_percent'] = fb_str($profitValue);
        $upstreamUpdate['renew_profit_type'] = $profitType;
        $upstreamUpdate['renew_profit_percent'] = fb_str($profitValue);
        $upstreamUpdate['upgrade_profit_type'] = $profitType;
        $upstreamUpdate['upgrade_profit_percent'] = fb_str($profitValue);
        $upstreamUpdate['update_time'] = time();
        fb_update('idcsmart_upstream_product', $upstreamUpdate, '`product_id`=?', [$id]);
        $updated++;
    }
    if ($updated === 0) {
        fb_json(400, '没有可设置加价的上游商品');
    }
    fb_json(200, '已为 ' . $updated . ' 个商品设置加价价格', ['updated' => $updated, 'failed' => $failed]);
}

/* ------------------------------------------------------------------ */
/* 主题在线升级                                                       */
/* ------------------------------------------------------------------ */

function fb_plugin_module_valid($module)
{
    return in_array((string) $module, ['certification', 'sms'], true);
}

function fb_plugin_dir_path($module)
{
    global $FB_ROOT;
    return rtrim((string) $FB_ROOT, '/') . '/public/plugins/' . $module;
}

function fb_plugin_resolve_dir($module, $name)
{
    $base = fb_plugin_dir_path($module);
    if (!is_dir($base)) {
        return '';
    }
    $candidates = [
        $base . '/' . strtolower((string) $name),
        $base . '/' . (string) $name,
    ];
    foreach ($candidates as $candidate) {
        if (is_dir($candidate)) {
            return $candidate;
        }
    }
    $entries = @scandir($base);
    if (is_array($entries)) {
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            if (strcasecmp($entry, (string) $name) === 0 && is_dir($base . '/' . $entry)) {
                return $base . '/' . $entry;
            }
        }
    }
    return '';
}

function fb_plugin_config_schema($module, $name)
{
    $dir = fb_plugin_resolve_dir($module, $name);
    if ($dir === '') {
        return [];
    }
    $file = $dir . '/config.php';
    if (!is_file($file)) {
        return [];
    }
    try {
        $schema = include $file;
    } catch (\Throwable $e) {
        return [];
    }
    return is_array($schema) ? $schema : [];
}

function fb_plugin_main_file($module, $name)
{
    $dir = fb_plugin_resolve_dir($module, $name);
    if ($dir === '') {
        return '';
    }
    $entries = @scandir($dir);
    if (!is_array($entries)) {
        return '';
    }
    foreach ($entries as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        $file = $dir . '/' . $entry;
        if (is_file($file) && preg_match('/\.php$/i', $entry)) {
            $src = @file_get_contents($file);
            if (is_string($src) && strpos($src, 'public $info') !== false) {
                return $file;
            }
        }
    }
    return '';
}

function fb_plugin_info_from_dir($module, $dir)
{
    $name = basename($dir);
    $info = [
        'name' => ucfirst($name),
        'title' => $name,
        'description' => '',
        'author' => '',
        'author_url' => '',
        'version' => '',
        'help_url' => '',
        'description_url' => '',
        'status' => 3,
        'url' => '',
        'module' => $module,
        'order' => 0,
        'config' => '',
    ];
    $entries = @scandir($dir);
    if (is_array($entries)) {
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $file = $dir . '/' . $entry;
            if (!is_file($file) || !preg_match('/\.php$/i', $entry)) {
                continue;
            }
            $src = @file_get_contents($file);
            if (!is_string($src) || strpos($src, 'public $info') === false) {
                continue;
            }
            foreach (['name', 'title', 'description', 'author', 'author_url', 'version', 'help_url', 'description_url'] as $key) {
                if (preg_match('/[\'"]' . preg_quote($key, '/') . '[\'"]\s*=>\s*[\'"]([^\'"]*)[\'"]/i', $src, $m)) {
                    $info[$key] = stripslashes($m[1]);
                }
            }
            break;
        }
    }
    return $info;
}

function fb_plugin_type_text($module, $name, $dir = '')
{
    if ($dir === '') {
        $dir = fb_plugin_resolve_dir($module, $name);
    }
    if ($dir === '') {
        return '';
    }
    $mainFile = '';
    $entries = @scandir($dir);
    if (is_array($entries)) {
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $file = $dir . '/' . $entry;
            if (is_file($file) && preg_match('/\.php$/i', $entry)) {
                $src = @file_get_contents($file);
                if (is_string($src) && strpos($src, 'public $info') !== false) {
                    $mainFile = $file;
                    break;
                }
            }
        }
    }
    $src = $mainFile !== '' ? (string) @file_get_contents($mainFile) : '';
    if ($module === 'sms') {
        $types = [];
        if (stripos($src, 'function sendCnSms') !== false) {
            $types[] = '国内';
        }
        if (stripos($src, 'function sendGlobalSms') !== false) {
            $types[] = '国际';
        }
        return implode(' / ', $types);
    }
    if ($module === 'certification') {
        $types = [];
        if (preg_match('/function\s+' . preg_quote($name, '/') . 'Person\s*\(/i', $src)) {
            $types[] = '个人';
        }
        if (preg_match('/function\s+' . preg_quote($name, '/') . 'Company\s*\(/i', $src)) {
            $types[] = '企业';
        }
        return implode(' / ', $types);
    }
    return '';
}

function fb_plugin_format_row($row, $module)
{
    $dir = fb_plugin_resolve_dir($module, $row['name']);
    return [
        'id' => (int) ($row['id'] ?? 0),
        'module' => (string) ($row['module'] ?? $module),
        'name' => (string) ($row['name'] ?? ''),
        'title' => (string) ($row['title'] ?? ''),
        'description' => (string) ($row['description'] ?? ''),
        'author' => (string) ($row['author'] ?? ''),
        'author_url' => (string) ($row['author_url'] ?? ''),
        'version' => (string) ($row['version'] ?? ''),
        'status' => (int) ($row['status'] ?? 0),
        'help_url' => (string) ($row['help_url'] ?? ''),
        'description_url' => (string) ($row['description_url'] ?? ''),
        'type_text' => fb_plugin_type_text($module, $row['name'], $dir),
        'has_config' => is_file($dir . '/config.php'),
    ];
}

function fb_plugin_bundled_names($module)
{
    $map = [
        'certification' => ['Idcardverify'],
        'sms'           => ['Aliyunnew'],
    ];
    $module = (string) $module;
    return isset($map[$module]) ? $map[$module] : [];
}

function fb_plugin_ensure_bundled_row($module, $name)
{
    $module = (string) $module;
    $name = (string) $name;
    if (!in_array(strtolower($name), array_map('strtolower', fb_plugin_bundled_names($module)), true)) {
        return null;
    }
    $row = fb_one('SELECT * FROM `idcsmart_plugin` WHERE `module`=? AND `name`=? LIMIT 1', [$module, $name]);
    if ($row) {
        return $row;
    }
    $dir = fb_plugin_resolve_dir($module, $name);
    if ($dir === '') {
        return null;
    }
    $info = fb_plugin_info_from_dir($module, $dir);
    $config = [];
    foreach (fb_plugin_config_schema($module, $name) as $key => $item) {
        if (!is_array($item) || ($item['type'] ?? '') === 'display' || !empty($item['write_only'])) {
            continue;
        }
        $config[$key] = $item['value'] ?? '';
    }
    if (empty($config) || empty($config['module_name'])) {
        $config['module_name'] = (string) ($info['title'] ?: $name);
    }
    $now = time();
    try {
        $id = fb_insert('idcsmart_plugin', [
            'status'          => 1,
            'name'            => $name,
            'title'           => (string) ($info['title'] ?: $name),
            'url'             => '',
            'author'          => (string) ($info['author'] ?: 'Fubiyun'),
            'author_url'      => '',
            'version'         => (string) ($info['version'] ?: '1.0.0'),
            'description'     => (string) ($info['description'] ?? ''),
            'config'          => json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'module'          => $module,
            'order'           => 0,
            'help_url'        => (string) ($info['help_url'] ?? ''),
            'create_time'     => $now,
            'update_time'     => $now,
            'hook_order'      => 0,
            'description_url' => (string) ($info['description_url'] ?? ''),
        ]);
    } catch (\Throwable $e) {
        return null;
    }
    fb_clear_plugin_cache();
    return $id ? fb_one('SELECT * FROM `idcsmart_plugin` WHERE `id`=? LIMIT 1', [$id]) : null;
}

function fb_plugin_list($module)
{
    $module = (string) $module;
    if (!fb_plugin_module_valid($module)) {
        fb_json(400, '不支持的接口模块');
    }
    foreach (fb_plugin_bundled_names($module) as $bundledName) {
        if (fb_plugin_resolve_dir($module, $bundledName) !== '') {
            fb_plugin_ensure_bundled_row($module, $bundledName);
        }
    }
    $rows = fb_all('SELECT * FROM `idcsmart_plugin` WHERE `module`=? ORDER BY `order` ASC, `id` ASC', [$module]);
    $list = [];
    $seen = [];
    foreach ($rows as $row) {
        $seen[strtolower((string) $row['name'])] = true;
        $list[] = fb_plugin_format_row($row, $module);
    }
    $base = fb_plugin_dir_path($module);
    if (is_dir($base)) {
        $entries = @scandir($base);
        if (is_array($entries)) {
            foreach ($entries as $entry) {
                if ($entry === '.' || $entry === '..' || !is_dir($base . '/' . $entry)) {
                    continue;
                }
                if (isset($seen[strtolower($entry)])) {
                    continue;
                }
                $info = fb_plugin_info_from_dir($module, $base . '/' . $entry);
                $info['type_text'] = fb_plugin_type_text($module, $info['name'], $base . '/' . $entry);
                $info['has_config'] = is_file($base . '/' . $entry . '/config.php');
                $list[] = $info;
            }
        }
    }
    return ['list' => $list, 'count' => count($list), 'module' => $module];
}

function fb_plugin_detail_data($module, $name)
{
    $row = fb_one('SELECT * FROM `idcsmart_plugin` WHERE `module`=? AND `name`=? LIMIT 1', [$module, $name]);
    if (!$row) {
        $row = fb_plugin_ensure_bundled_row($module, $name);
    }
    if (!$row) {
        return null;
    }
    $schema = fb_plugin_config_schema($module, $name);
    $saved = json_decode((string) ($row['config'] ?? ''), true);
    if (!is_array($saved)) {
        $saved = [];
    }
    $config = [];
    foreach ($schema as $key => $item) {
        if (!is_array($item)) {
            continue;
        }
        $field = [
            'field' => (string) $key,
            'title' => (string) ($item['title'] ?? $key),
            'type' => (string) ($item['type'] ?? 'text'),
            'value' => $item['value'] ?? '',
            'tip' => (string) ($item['tip'] ?? ''),
            'options' => is_array($item['options'] ?? null) ? $item['options'] : [],
        ];
        if (!empty($item['attribute'])) {
            $field['attribute'] = (string) $item['attribute'];
        }
        if (!empty($item['size'])) {
            $field['size'] = (int) $item['size'];
        }
        if (!empty($item['write_only'])) {
            $field['write_only'] = 1;
        }
        if ($field['type'] === 'display') {
            $field['value'] = (string) ($item['value'] ?? '');
        } elseif (array_key_exists($key, $saved)) {
            $field['value'] = htmlspecialchars_decode((string) $saved[$key], ENT_QUOTES);
            if ($field['type'] === 'pull_sign' && $field['value'] !== '') {
                $field['type'] = 'text';
                unset($field['attribute']);
            }
        }
        if (!empty($field['write_only'])) {
            $field['value'] = '';
        }
        $config[] = $field;
    }
    $out = fb_plugin_format_row($row, $module);
    $out['config'] = $config;
    return $out;
}

function fb_plugin_detail($module, $name)
{
    $module = (string) $module;
    if (!fb_plugin_module_valid($module)) {
        fb_json(400, '不支持的接口模块');
    }
    $plugin = fb_plugin_detail_data($module, $name);
    if (!$plugin) {
        fb_json(404, '接口插件不存在');
    }
    return ['plugin' => $plugin];
}

function fb_clear_plugin_cache()
{
    global $FB_ROOT;
    $keys = ['system_plugin_list', 'system_plugin_hooks_v2', 'system_plugin_lang_zh-cn', 'system_plugin_lang_en-us', 'system_plugin_lang_zh-hk'];
    foreach ($keys as $key) {
        $file = rtrim((string) $FB_ROOT, '/') . '/runtime/cache/' . substr(md5($key), 0, 2) . '/' . substr(md5($key), 2) . '.php';
        if (is_file($file)) {
            @unlink($file);
        }
    }
}

function fb_plugin_aliyun_call($method, $params = [])
{
    $module = 'sms';
    $name = 'Aliyunnew';
    $dir = fb_plugin_resolve_dir($module, $name);
    if ($dir === '') {
        return ['ok' => false, 'error' => '阿里云短信插件不存在'];
    }
    $apiFile = $dir . '/AliyunApi.php';
    if (!is_file($apiFile)) {
        return ['ok' => false, 'error' => '阿里云短信 API 客户端不存在'];
    }
    if (!class_exists('sms\\aliyunnew\\AliyunApi')) {
        require_once $apiFile;
    }
    if (!class_exists('sms\\aliyunnew\\AliyunApi')) {
        return ['ok' => false, 'error' => '阿里云短信 API 客户端类不存在'];
    }
    $config = fb_plugin_aliyun_saved_config();
    if (!empty($params['config']) && is_array($params['config'])) {
        $config = array_merge($config, $params['config']);
    }
    $params['config'] = $config;
    try {
        $obj = new \sms\aliyunnew\AliyunApi($config);
        if (!method_exists($obj, $method)) {
            return ['ok' => false, 'error' => '阿里云 API 不支持方法：' . $method];
        }
        $res = $obj->$method($params);
        if (is_array($res)) {
            return $res;
        }
        return ['ok' => false, 'error' => '阿里云 API 返回格式异常'];
    } catch (\Throwable $e) {
        return ['ok' => false, 'error' => $e->getMessage()];
    }
}

function fb_plugin_aliyun_signs($params = [])
{
    $config = fb_plugin_aliyun_saved_config();
    $params['config'] = $config;
    $res = fb_plugin_aliyun_call('listSigns', $params);
    if (empty($res['ok'])) {
        fb_json(400, $res['error'] ?? '查询阿里云签名失败');
    }
    fb_json(200, 'success', $res['data'] ?? [[], []]);
}

function fb_plugin_aliyun_templates($params = [])
{
    $config = fb_plugin_aliyun_saved_config();
    $params['config'] = $config;
    $res = fb_plugin_aliyun_call('queryAliyunTemplates', $params);
    if (empty($res['ok'])) {
        fb_json(400, $res['error'] ?? '查询阿里云模板失败');
    }
    fb_json(200, 'success', $res['data'] ?? []);
}

function fb_plugin_aliyun_saved_config()
{
    $row = fb_one('SELECT `config` FROM `idcsmart_plugin` WHERE `module`=? AND `name`=? LIMIT 1', ['sms', 'Aliyunnew']);
    $config = [];
    if ($row) {
        $decoded = json_decode((string) ($row['config'] ?? ''), true);
        if (is_array($decoded)) {
            $config = $decoded;
        }
    }
    return $config;
}

function fb_plugin_aliyun_import_templates($params = [])
{
    $config = fb_plugin_aliyun_saved_config();
    $params['config'] = $config;
    $res = fb_plugin_aliyun_call('queryAliyunTemplates', $params);
    if (empty($res['ok'])) {
        fb_json(400, $res['error'] ?? '查询阿里云模板失败');
    }
    $list = $res['data']['list'] ?? [];
    $selected = fb_param($params, 'template_ids', []);
    if (is_string($selected)) {
        $selected = array_filter(array_map('trim', explode(',', $selected)));
    }
    if (!is_array($selected)) {
        $selected = [];
    }
    $selected = array_map('strval', $selected);
    $now = time();
    $imported = 0;
    $updated = 0;
    foreach ($list as $item) {
        $code = trim((string) ($item['template_id'] ?? ''));
        if ($code === '') {
            continue;
        }
        if ($selected && !in_array($code, $selected, true)) {
            continue;
        }
        $title = trim((string) ($item['title'] ?? $code));
        $content = (string) ($item['content'] ?? '');
        $type = (int) ($item['type'] ?? 0) ? 1 : 0;
        $status = (int) ($item['status'] ?? 1);
        $typeNotice = $type === 1 ? '阿里云国际模板' : '阿里云模板';
        $existing = fb_one('SELECT `id` FROM `idcsmart_sms_template` WHERE `sms_name`=? AND `template_id`=? LIMIT 1', ['Aliyunnew', $code]);
        if ($existing) {
            fb_update('idcsmart_sms_template', [
                'type' => $type,
                'title' => $title,
                'content' => $content,
                'status' => $status,
                'notes' => $typeNotice,
                'remark' => (string) ($item['reason'] ?? ''),
                'update_time' => $now,
            ], '`id`=?', [(int) $existing['id']]);
            $updated++;
            continue;
        }
        $existingTitle = fb_one('SELECT `id` FROM `idcsmart_sms_template` WHERE `sms_name`=? AND `title`=? LIMIT 1', ['Aliyunnew', $title]);
        $data = [
            'template_id' => $code,
            'type' => $type,
            'title' => $title,
            'content' => $content,
            'notes' => $typeNotice,
            'status' => $status,
            'sms_name' => 'Aliyunnew',
            'error' => '',
            'remark' => (string) ($item['reason'] ?? ''),
            'notice_setting_name' => '',
            'template_rule' => '',
            'create_time' => $now,
            'update_time' => $now,
        ];
        if ($existingTitle) {
            unset($data['template_id'], $data['create_time'], $data['notice_setting_name']);
            fb_update('idcsmart_sms_template', $data, '`id`=?', [(int) $existingTitle['id']]);
            $updated++;
        } else {
            fb_insert('idcsmart_sms_template', $data);
            $imported++;
        }
    }
    fb_json(200, '模板导入完成', [
        'imported' => $imported,
        'updated' => $updated,
        'total' => count($list),
    ]);
}

function fb_plugin_save_config($module, $name, $params)
{
    $module = (string) $module;
    if (!fb_plugin_module_valid($module)) {
        fb_json(400, '不支持的接口模块');
    }
    $row = fb_one('SELECT * FROM `idcsmart_plugin` WHERE `module`=? AND `name`=? LIMIT 1', [$module, $name]);
    if (!$row) {
        $row = fb_plugin_ensure_bundled_row($module, $name);
    }
    if (!$row) {
        fb_json(404, '接口插件不存在');
    }
    $incoming = fb_param($params, 'config', []);
    if (!is_array($incoming)) {
        fb_json(400, '配置参数格式错误');
    }
    $schema = fb_plugin_config_schema($module, $name);
    $stored = json_decode((string) ($row['config'] ?? ''), true);
    if (!is_array($stored)) {
        $stored = [];
    }
    $newConfig = $stored;
    $allowedFields = [];
    foreach ($schema as $key => $item) {
        if (!is_array($item) || ($item['type'] ?? '') === 'display') {
            continue;
        }
        $allowedFields[$key] = $item;
    }
    foreach ($allowedFields as $key => $item) {
        $type = (string) ($item['type'] ?? 'text');
        $hasValue = array_key_exists($key, $incoming);
        if (!$hasValue) {
            continue;
        }
        $value = $incoming[$key];
        if (!empty($item['write_only']) && $value === '') {
            continue;
        }
        if (in_array($type, ['select', 'radio'], true)) {
            $options = is_array($item['options'] ?? null) ? $item['options'] : [];
            if ($options && !in_array((string) $value, array_map('strval', array_keys($options)), true)) {
                fb_json(400, '配置项 ' . $key . ' 的值不在允许范围内');
            }
        } elseif ($type === 'checkbox') {
            $options = is_array($item['options'] ?? null) ? $item['options'] : [];
            $values = is_array($value) ? $value : [$value];
            if ($options) {
                foreach ($values as $v) {
                    if (!in_array((string) $v, array_map('strval', array_keys($options)), true)) {
                        fb_json(400, '配置项 ' . $key . ' 的值不在允许范围内');
                    }
                }
            }
            $value = $values;
        } elseif ($type === 'pull_sign') {
            if ((string) $value === '') {
                continue;
            }
            $value = (string) $value;
        } elseif (is_array($value)) {
            $value = json_encode($value, JSON_UNESCAPED_UNICODE);
        } else {
            $value = (string) $value;
        }
        $newConfig[$key] = $value;
    }
    $now = time();
    fb_update('idcsmart_plugin', [
        'config' => json_encode($newConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'update_time' => $now,
    ], '`id`=?', [(int) $row['id']]);
    fb_clear_plugin_cache();
    $plugin = fb_plugin_detail_data($module, $name);
    fb_json(200, '配置已保存', ['plugin' => $plugin]);
}

function fb_plugin_set_status($module, $name, $status)
{
    $module = (string) $module;
    if (!fb_plugin_module_valid($module)) {
        fb_json(400, '不支持的接口模块');
    }
    $row = fb_one('SELECT * FROM `idcsmart_plugin` WHERE `module`=? AND `name`=? LIMIT 1', [$module, $name]);
    if (!$row) {
        $row = fb_plugin_ensure_bundled_row($module, $name);
    }
    if (!$row) {
        fb_json(404, '接口插件不存在');
    }
    $status = (int) $status ? 1 : 0;
    $current = (int) ($row['status'] ?? 0);
    if ($current === 3) {
        fb_json(400, '该接口插件尚未安装');
    }
    if ($current === $status) {
        fb_json(400, '状态未变化');
    }
    if ($module === 'sms' && $name === 'Idcsmart' && $status === 0) {
        fb_json(400, '智简魔方官方短信接口不能禁用');
    }
    $now = time();
    fb_update('idcsmart_plugin', ['status' => $status, 'update_time' => $now], '`id`=?', [(int) $row['id']]);
    try {
        $hasHookTable = fb_one("SHOW TABLES LIKE 'idcsmart_plugin_hook'");
        if ($hasHookTable) {
            fb_exec('UPDATE `idcsmart_plugin_hook` SET `status`=? WHERE `plugin`=?', [$status, $name]);
        }
    } catch (\Throwable $e) {
    }
    fb_clear_plugin_cache();
    $plugin = fb_plugin_detail_data($module, $name);
    fb_json(200, $status ? '已启用' : '已禁用', ['plugin' => $plugin]);
}

function fb_theme_version()
{
    global $FB_ROOT;
    $file = $FB_ROOT . '/public/fubiyun/version.txt';
    if (is_file($file)) {
        $version = trim((string) @file_get_contents($file));
        if ($version !== '') {
            return ltrim($version, 'vV');
        }
    }
    return '1.0.0';
}

function fb_update_dir()
{
    global $FB_ROOT;
    $dir = $FB_ROOT . '/runtime/fubiyun_update';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    return $dir;
}

function fb_curl_request($url, $timeout = 30, $connectTimeout = 15, $headers = null)
{
    if (!function_exists('curl_init')) {
        return [false, 0, 'PHP 未启用 curl 扩展'];
    }
    $ch = curl_init($url);
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_CONNECTTIMEOUT => max(1, (int) $connectTimeout),
        CURLOPT_TIMEOUT => max(1, (int) $timeout),
        CURLOPT_USERAGENT => 'Fubiyun-Console-Updater/1.0',
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ];
    if ($headers === null) {
        $headers = ['Accept: application/vnd.github+json'];
    }
    if (!empty($headers)) {
        $opts[CURLOPT_HTTPHEADER] = $headers;
    }
    curl_setopt_array($ch, $opts);
    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    return [$body, $status, $error];
}

function fb_update_http_candidates($url)
{
    $url = trim((string) $url);
    if ($url === '') {
        return [];
    }
    $list = [$url];
    if (strpos($url, 'https://api.github.com/') === 0) {
        $list[] = 'https://gh-proxy.com/' . $url;
        $list[] = 'https://gh-proxy.org/' . $url;
    } elseif (strpos($url, 'https://github.com/') === 0) {
        $list[] = 'https://gh-proxy.com/' . $url;
        $list[] = 'https://gh-proxy.org/' . $url;
        $list[] = 'https://ghproxy.net/' . $url;
    } elseif (strpos($url, 'https://raw.githubusercontent.com/') === 0) {
        $list[] = 'https://gh-proxy.com/' . $url;
        $list[] = 'https://gh-proxy.org/' . $url;
    }
    return array_values(array_unique($list));
}

function fb_update_api_get($path, $timeout = 12)
{
    $url = 'https://api.github.com' . $path;
    $lastError = '';
    foreach (fb_update_http_candidates($url) as $candidate) {
        list($body, $status, $error) = fb_curl_request($candidate, $timeout, 6, null);
        if ($status === 200 && is_string($body) && $body !== '') {
            $data = json_decode($body, true);
            if (is_array($data)) {
                return ['ok' => true, 'data' => $data, 'url' => $candidate];
            }
        }
        if ($error !== '') {
            $lastError = $error;
        } elseif ($status > 0) {
            $lastError = 'HTTP ' . $status;
        }
    }
    return ['ok' => false, 'msg' => $lastError !== '' ? $lastError : '无法连接 GitHub'];
}

function fb_update_html_to_text($html)
{
    $text = html_entity_decode((string) $html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = preg_replace('/<br\s*\/?>/i', "\n", $text);
    $text = preg_replace('/<li[^>]*>/i', '- ', $text);
    $text = preg_replace('/<\/(p|div|li|h[1-6]|tr)>/i', "\n", $text);
    $text = strip_tags($text);
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = preg_replace("/[ \t]+\n/", "\n", $text);
    $text = preg_replace("/\n{3,}/", "\n\n", $text);
    return trim($text);
}

function fb_update_atom_entries($xml)
{
    $entries = [];
    if (function_exists('simplexml_load_string')) {
        libxml_use_internal_errors(true);
        $feed = simplexml_load_string((string) $xml, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);
        libxml_clear_errors();
        if ($feed !== false) {
            foreach ($feed->entry as $entry) {
                $link = '';
                foreach ($entry->link as $item) {
                    $attrs = $item->attributes();
                    if ((string) ($attrs['rel'] ?? '') === 'alternate') {
                        $link = (string) ($attrs['href'] ?? '');
                        break;
                    }
                }
                $tag = '';
                if (preg_match('#/releases/tag/([^/]+)$#', $link, $m)) {
                    $tag = urldecode($m[1]);
                } else {
                    $id = (string) ($entry->id ?? '');
                    if (preg_match('#/([^/]+)$#', $id, $m)) {
                        $tag = urldecode($m[1]);
                    }
                }
                if ($tag === '') {
                    continue;
                }
                $entries[] = [
                    'tag' => $tag,
                    'title' => (string) ($entry->title ?? ''),
                    'updated' => (string) ($entry->updated ?? ''),
                    'content' => (string) ($entry->content ?? ''),
                    'link' => $link,
                ];
            }
        }
    }
    if (!$entries && preg_match_all('#<entry>(.*?)</entry>#si', (string) $xml, $matches)) {
        foreach ($matches[1] as $block) {
            $tag = '';
            if (preg_match('#/releases/tag/([^"<]+)#i', $block, $m)) {
                $tag = html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
            if ($tag === '') {
                continue;
            }
            $title = preg_match('#<title>(.*?)</title>#si', $block, $m) ? html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8') : '';
            $updated = preg_match('#<updated>(.*?)</updated>#si', $block, $m) ? trim($m[1]) : '';
            $content = preg_match('#<content[^>]*>(.*?)</content>#si', $block, $m) ? $m[1] : '';
            $link = preg_match('#<link[^>]+href="([^"]+)"#i', $block, $m) ? html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8') : '';
            $entries[] = ['tag' => $tag, 'title' => $title, 'updated' => $updated, 'content' => $content, 'link' => $link];
        }
    }
    return $entries;
}

function fb_update_atom_feed($timeout = 12)
{
    $url = 'https://github.com/fubiwangluo/fubiyun-theme/releases.atom';
    $lastError = '';
    foreach (fb_update_http_candidates($url) as $candidate) {
        list($body, $status, $error) = fb_curl_request($candidate, $timeout, 6, []);
        if ($status === 200 && is_string($body) && strpos($body, '<feed') !== false) {
            $entries = fb_update_atom_entries($body);
            if ($entries) {
                return ['ok' => true, 'entries' => $entries, 'url' => $candidate];
            }
        }
        if ($error !== '') {
            $lastError = $error;
        } elseif ($status > 0) {
            $lastError = 'HTTP ' . $status;
        }
    }
    return ['ok' => false, 'msg' => $lastError !== '' ? $lastError : '无法获取 GitHub 发布信息'];
}

function fb_update_atom_info($entry, $current = null)
{
    if (!is_array($entry) || empty($entry['tag'])) {
        return null;
    }
    if ($current === null) {
        $current = fb_theme_version();
    }
    $tag = (string) $entry['tag'];
    $latest = ltrim($tag, 'vV');
    if ($latest === '') {
        return null;
    }
    $assetName = 'fubiyun-theme-' . $latest . '.zip';
    $info = [
        '_time' => time(),
        'current' => (string) $current,
        'latest' => $latest,
        'tag' => $tag,
        'name' => (string) ($entry['title'] ?? ('Fubiyun 主题 ' . $tag)),
        'body' => fb_update_html_to_text($entry['content'] ?? ''),
        'published_at' => (string) ($entry['updated'] ?? ''),
        'html_url' => (string) ($entry['link'] ?? ('https://github.com/fubiwangluo/fubiyun-theme/releases/tag/' . rawurlencode($tag))),
        'download_url' => 'https://github.com/fubiwangluo/fubiyun-theme/releases/download/' . rawurlencode($tag) . '/' . rawurlencode($assetName),
        'asset_name' => $assetName,
        'asset_size' => 0,
    ];
    $info['has_update'] = version_compare($latest, (string) $current, '>');
    $info['is_current'] = version_compare($latest, (string) $current, '==');
    return $info;
}

function fb_update_atom_latest($current = null)
{
    $feed = fb_update_atom_feed();
    if (empty($feed['ok'])) {
        return ['error' => '无法连接 GitHub 获取版本信息' . (!empty($feed['msg']) ? '：' . $feed['msg'] : '')];
    }
    $info = fb_update_atom_info($feed['entries'][0], $current);
    if (!$info) {
        return ['error' => 'GitHub 发布信息格式异常'];
    }
    return $info;
}

function fb_update_atom_releases($current = null)
{
    $feed = fb_update_atom_feed();
    if (empty($feed['ok'])) {
        return ['error' => '无法连接 GitHub 获取版本列表' . (!empty($feed['msg']) ? '：' . $feed['msg'] : '')];
    }
    $list = [];
    foreach ($feed['entries'] as $entry) {
        $info = fb_update_atom_info($entry, $current);
        if ($info) {
            $list[] = $info;
        }
    }
    usort($list, function ($a, $b) {
        return version_compare((string) ($b['latest'] ?? '0'), (string) ($a['latest'] ?? '0'));
    });
    return ['current' => (string) ($current === null ? fb_theme_version() : $current), 'list' => $list];
}

function fb_update_jsdelivr_latest($current = null)
{
    if ($current === null) {
        $current = fb_theme_version();
    }
    $urls = [
        'https://cdn.jsdelivr.net/gh/fubiwangluo/fubiyun-theme@main/public/fubiyun/version.txt',
        'https://fastly.jsdelivr.net/gh/fubiwangluo/fubiyun-theme@main/public/fubiyun/version.txt',
    ];
    $version = '';
    $lastError = '';
    foreach ($urls as $url) {
        list($body, $status, $error) = fb_curl_request($url, 10, 5, []);
        if ($status === 200 && is_string($body) && preg_match('/^\d+\.\d+\.\d+/', trim($body), $m)) {
            $version = $m[0];
            break;
        }
        if ($error !== '') {
            $lastError = $error;
        } elseif ($status > 0) {
            $lastError = 'HTTP ' . $status;
        }
    }
    if ($version === '') {
        return ['error' => '无法连接 GitHub 获取版本信息' . ($lastError !== '' ? '：' . $lastError : '')];
    }
    $tag = 'v' . $version;
    $assetName = 'fubiyun-theme-' . $version . '.zip';
    $info = [
        '_time' => time(),
        'current' => (string) $current,
        'latest' => $version,
        'tag' => $tag,
        'name' => 'Fubiyun 主题 ' . $tag,
        'body' => '',
        'published_at' => '',
        'html_url' => 'https://github.com/fubiwangluo/fubiyun-theme/releases/tag/' . $tag,
        'download_url' => 'https://github.com/fubiwangluo/fubiyun-theme/releases/download/' . $tag . '/' . $assetName,
        'asset_name' => $assetName,
        'asset_size' => 0,
    ];
    $info['has_update'] = version_compare($version, (string) $current, '>');
    $info['is_current'] = version_compare($version, (string) $current, '==');
    return $info;
}

function fb_curl_download_range_single($url, $start, $end, $timeout = 30)
{
    if (!function_exists('curl_init')) {
        return [false, 0, 'PHP 未启用 curl 扩展'];
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_USERAGENT => 'Fubiyun-Console-Updater/1.0',
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_RANGE => $start . '-' . $end,
    ]);
    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    return [$body, $status, $error];
}

function fb_curl_download_range($url, $start, $end, $timeout = 30)
{
    $last = [false, 0, '下载地址为空'];
    foreach (fb_update_http_candidates($url) as $candidate) {
        list($body, $status, $error) = fb_curl_download_range_single($candidate, $start, $end, $timeout);
        $ok = ($status === 206 || $status === 200) && is_string($body) && $body !== '';
        if ($ok) {
            if ((int) $start === 0) {
                if (substr($body, 0, 2) !== 'PK') {
                    $last = [false, 200, '下载地址返回的不是安装包'];
                    continue;
                }
            } elseif ($status === 200 && substr($body, 0, 2) !== 'PK') {
                $last = [false, 200, '下载地址返回的不是安装包'];
                continue;
            }
            return [$body, $status, $error];
        }
        $last = [$body, $status, $error];
    }
    return $last;
}

function fb_remote_file_size($url)
{
    if (!function_exists('curl_init')) {
        return 0;
    }
    foreach (fb_update_http_candidates($url) as $candidate) {
        $ch = curl_init($candidate);
        curl_setopt_array($ch, [
            CURLOPT_NOBODY => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_USERAGENT => 'Fubiyun-Console-Updater/1.0',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        curl_exec($ch);
        $size = (int) curl_getinfo($ch, CURLINFO_CONTENT_LENGTH_DOWNLOAD);
        curl_close($ch);
        if ($size > 0) {
            return $size;
        }
    }
    return 0;
}

function fb_update_parse_release($data, $current = null)
{
    if (!is_array($data) || empty($data['tag_name'])) {
        return null;
    }
    if ($current === null) {
        $current = fb_theme_version();
    }
    $latest = ltrim((string) $data['tag_name'], 'vV');
    $asset = null;
    foreach ((array) ($data['assets'] ?? []) as $a) {
        if (!preg_match('/\.zip$/i', (string) ($a['name'] ?? ''))) {
            continue;
        }
        $asset = $a;
        if (stripos((string) $a['name'], 'fubiyun') !== false) {
            break;
        }
    }
    $info = [
        '_time' => time(),
        'current' => (string) $current,
        'latest' => $latest,
        'tag' => (string) $data['tag_name'],
        'name' => (string) ($data['name'] ?? $data['tag_name']),
        'body' => (string) ($data['body'] ?? ''),
        'published_at' => (string) ($data['published_at'] ?? ''),
        'html_url' => (string) ($data['html_url'] ?? ''),
        'download_url' => $asset ? (string) ($asset['browser_download_url'] ?? '') : '',
        'asset_name' => $asset ? (string) ($asset['name'] ?? '') : '',
        'asset_size' => $asset ? (int) ($asset['size'] ?? 0) : 0,
    ];
    $info['has_update'] = version_compare($latest, (string) $current, '>');
    $info['is_current'] = version_compare($latest, (string) $current, '==');
    return $info;
}

function fb_update_release_info($force = false)
{
    $dir = fb_update_dir();
    $cacheFile = $dir . '/release.json';
    $current = fb_theme_version();
    if (!$force && is_file($cacheFile)) {
        $cache = json_decode((string) @file_get_contents($cacheFile), true);
        if (is_array($cache) && (time() - (int) ($cache['_time'] ?? 0)) < 600) {
            $cache['current'] = $current;
            $cache['has_update'] = version_compare((string) ($cache['latest'] ?? '0'), (string) $current, '>');
            $cache['is_current'] = version_compare((string) ($cache['latest'] ?? '0'), (string) $current, '==');
            return $cache;
        }
    }
    $api = fb_update_api_get('/repos/fubiwangluo/fubiyun-theme/releases/latest', 15);
    if (!empty($api['ok'])) {
        $info = fb_update_parse_release($api['data'], $current);
        if ($info) {
            @file_put_contents($cacheFile, json_encode($info, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            return $info;
        }
    }
    $atom = fb_update_atom_latest($current);
    if (empty($atom['error'])) {
        @file_put_contents($cacheFile, json_encode($atom, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        return $atom;
    }
    $jsdelivr = fb_update_jsdelivr_latest($current);
    if (empty($jsdelivr['error'])) {
        @file_put_contents($cacheFile, json_encode($jsdelivr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        return $jsdelivr;
    }
    $detail = '';
    if (!empty($atom['error'])) {
        $detail = $atom['error'];
    } elseif (!empty($api['msg'])) {
        $detail = $api['msg'];
    }
    return ['error' => '无法连接 GitHub 获取版本信息' . ($detail !== '' ? '：' . $detail : '')];
}

function fb_update_release_by_tag($tag)
{
    $tag = trim((string) $tag);
    if ($tag === '') {
        return ['error' => '版本参数为空'];
    }
    $api = fb_update_api_get('/repos/fubiwangluo/fubiyun-theme/releases/tags/' . rawurlencode($tag), 15);
    if (!empty($api['ok'])) {
        $info = fb_update_parse_release($api['data'], fb_theme_version());
        if ($info) {
            return $info;
        }
    }
    $feed = fb_update_atom_feed();
    if (!empty($feed['ok'])) {
        foreach ($feed['entries'] as $entry) {
            if (strcasecmp((string) $entry['tag'], $tag) === 0) {
                $info = fb_update_atom_info($entry, fb_theme_version());
                if ($info) {
                    return $info;
                }
            }
        }
    }
    return ['error' => '无法获取该版本信息' . (!empty($api['msg']) ? '：' . $api['msg'] : '')];
}

function fb_update_releases($force = false)
{
    $dir = fb_update_dir();
    $cacheFile = $dir . '/releases.json';
    $current = fb_theme_version();
    if (!$force && is_file($cacheFile)) {
        $cache = json_decode((string) @file_get_contents($cacheFile), true);
        if (is_array($cache) && (time() - (int) ($cache['_time'] ?? 0)) < 600 && isset($cache['list']) && is_array($cache['list'])) {
            $list = [];
            foreach ($cache['list'] as $item) {
                $item['current'] = $current;
                $item['is_current'] = version_compare((string) ($item['latest'] ?? '0'), (string) $current, '==');
                $item['has_update'] = version_compare((string) ($item['latest'] ?? '0'), (string) $current, '>');
                $list[] = $item;
            }
            return ['current' => $current, 'list' => $list];
        }
    }
    $api = fb_update_api_get('/repos/fubiwangluo/fubiyun-theme/releases?per_page=30', 15);
    $list = [];
    if (!empty($api['ok']) && is_array($api['data'])) {
        foreach ($api['data'] as $release) {
            if (!is_array($release) || !empty($release['draft'])) {
                continue;
            }
            $info = fb_update_parse_release($release, $current);
            if (!$info) {
                continue;
            }
            $info['prerelease'] = !empty($release['prerelease']);
            $list[] = $info;
        }
    }
    if (!$list) {
        $atom = fb_update_atom_releases($current);
        if (empty($atom['error']) && !empty($atom['list'])) {
            $list = $atom['list'];
        }
    }
    if (!$list) {
        $latest = fb_update_jsdelivr_latest($current);
        if (empty($latest['error'])) {
            $list = [$latest];
        }
    }
    if (!$list) {
        $detail = '';
        if (!empty($api['msg'])) {
            $detail = $api['msg'];
        }
        return ['error' => '无法连接 GitHub 获取版本列表' . ($detail !== '' ? '：' . $detail : '')];
    }
    usort($list, function ($a, $b) {
        return version_compare((string) ($b['latest'] ?? '0'), (string) ($a['latest'] ?? '0'));
    });
    $result = ['_time' => time(), 'current' => $current, 'list' => $list];
    @file_put_contents($cacheFile, json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    return ['current' => $current, 'list' => $list];
}

function fb_update_download($params)
{
    $dir = fb_update_dir();
    $taskFile = $dir . '/task.json';
    $zipFile = $dir . '/update.zip';
    $restart = !empty($params['restart']) || !is_file($taskFile) || !is_file($zipFile);

    if ($restart) {
        $force = !empty($params['force']);
        $tag = trim((string) fb_param($params, 'tag', ''));
        if ($tag !== '') {
            $info = fb_update_release_by_tag($tag);
        } else {
            $info = fb_update_release_info(true);
        }
        if (!empty($info['error'])) {
            fb_json(400, $info['error']);
        }
        if ($tag !== '') {
            if (!empty($info['is_current']) && !$force) {
                fb_json(400, '当前已是该版本');
            }
            if (empty($info['download_url'])) {
                fb_json(400, '该版本发布页没有找到 zip 安装包');
            }
        } else {
            if (empty($info['has_update']) && !$force) {
                fb_json(400, '当前已是最新版本');
            }
            if (empty($info['download_url'])) {
                fb_json(400, '发布页没有找到 zip 安装包');
            }
        }
        if (!is_dir($dir) || !is_writable($dir)) {
            fb_json(500, '升级目录不可写：runtime/fubiyun_update');
        }
        $total = (int) ($info['asset_size'] ?? 0);
        if ($total <= 0) {
            $total = fb_remote_file_size($info['download_url']);
        }
        if ($total <= 0) {
            fb_json(400, '无法获取安装包大小');
        }
        @file_put_contents($zipFile, '');
        @file_put_contents($taskFile, json_encode([
            'version' => (string) $info['latest'],
            'tag' => (string) ($info['tag'] ?? ''),
            'url' => (string) $info['download_url'],
            'total' => $total,
            'downloaded' => 0,
            '_time' => time(),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    $task = json_decode((string) @file_get_contents($taskFile), true);
    if (!is_array($task) || empty($task['url']) || empty($task['total'])) {
        fb_json(400, '下载任务不存在，请重新开始更新');
    }
    $total = (int) $task['total'];
    clearstatcache(true, $zipFile);
    $offset = is_file($zipFile) ? (int) filesize($zipFile) : 0;
    if ($offset > $total) {
        $offset = 0;
        @file_put_contents($zipFile, '');
    }
    $done = $offset >= $total;
    if (!$done) {
        $chunkSize = 262144;
        $end = min($offset + $chunkSize - 1, $total - 1);
        list($body, $status, $error) = fb_curl_download_range((string) $task['url'], $offset, $end, 40);
        if (($status !== 206 && $status !== 200) || !is_string($body) || $body === '') {
            fb_json(400, '下载安装包失败' . ($error !== '' ? '：' . $error : ''));
        }
        if ($status === 200 && $offset > 0) {
            /* 服务端未按 Range 返回：重置文件，避免拼接错位 */
            @file_put_contents($zipFile, $body);
            $downloaded = strlen($body);
        } else {
            $fp = @fopen($zipFile, 'ab');
            if (!$fp) {
                fb_json(500, '写入安装包失败');
            }
            fwrite($fp, $body);
            fclose($fp);
            $downloaded = $offset + strlen($body);
        }
        if ($downloaded > $total) {
            $downloaded = $total;
        }
        $task['downloaded'] = $downloaded;
        @file_put_contents($taskFile, json_encode($task, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $done = $downloaded >= $total;
        if ($done) {
            if (!class_exists('ZipArchive')) {
                @unlink($zipFile);
                @unlink($taskFile);
                fb_json(500, 'PHP 未启用 zip 扩展');
            }
            $zip = new ZipArchive();
            if ($zip->open($zipFile) !== true) {
                @unlink($zipFile);
                @unlink($taskFile);
                fb_json(400, '安装包不是有效的 zip 文件');
            }
            $zip->close();
        }
    }
    $downloaded = min($total, (int) ($task['downloaded'] ?? $offset));
    $progress = $done ? 35 : (10 + (int) floor(($downloaded / max(1, $total)) * 25));
    fb_json(200, $done ? '安装包下载完成' : '正在下载安装包', [
        'progress' => $progress,
        'downloaded' => $downloaded,
        'total' => $total,
        'done' => $done,
        'version' => (string) ($task['version'] ?? ''),
        'tag' => (string) ($task['tag'] ?? ''),
    ]);
}

function fb_update_extract()
{
    $dir = fb_update_dir();
    $zipFile = $dir . '/update.zip';
    if (!is_file($zipFile)) {
        fb_json(400, '请先下载安装包');
    }
    if (!class_exists('ZipArchive')) {
        fb_json(500, 'PHP 未启用 zip 扩展');
    }
    $extractDir = $dir . '/extract';
    fb_remove_dir($extractDir);
    if (!@mkdir($extractDir, 0755, true) && !is_dir($extractDir)) {
        fb_json(500, '创建解压目录失败');
    }
    $zip = new ZipArchive();
    if ($zip->open($zipFile) !== true) {
        fb_json(400, '安装包无法打开');
    }
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = (string) $zip->getNameIndex($i);
        $norm = str_replace('\\', '/', $name);
        if ($norm === '' || $norm[0] === '/' || preg_match('#(^|/)\.\.(/|$)#', $norm)) {
            $zip->close();
            fb_remove_dir($extractDir);
            fb_json(400, '安装包包含不安全路径');
        }
    }
    if (!$zip->extractTo($extractDir)) {
        $zip->close();
        fb_remove_dir($extractDir);
        fb_json(500, '解压安装包失败');
    }
    $zip->close();
    if (!is_dir($extractDir . '/public')) {
        fb_remove_dir($extractDir);
        fb_json(400, '安装包结构不正确，缺少 public 目录');
    }
    fb_json(200, '安装包解压完成', ['progress' => 68]);
}

function fb_remove_dir($dir)
{
    if (!is_dir($dir)) {
        return;
    }
    $items = @scandir($dir);
    if (!is_array($items)) {
        return;
    }
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $path = $dir . '/' . $item;
        if (is_dir($path) && !is_link($path)) {
            fb_remove_dir($path);
        } else {
            @unlink($path);
        }
    }
    @rmdir($dir);
}

function fb_copy_theme_tree($src, $dst)
{
    if (!is_dir($dst) && !@mkdir($dst, 0755, true) && !is_dir($dst)) {
        throw new \RuntimeException('无法创建目录：' . $dst);
    }
    $items = @scandir($src);
    if (!is_array($items)) {
        throw new \RuntimeException('无法读取目录：' . $src);
    }
    foreach ($items as $item) {
        if ($item === '.' || $item === '..' || $item === '.gitkeep') {
            continue;
        }
        $from = $src . '/' . $item;
        $to = $dst . '/' . $item;
        if (is_dir($from)) {
            fb_copy_theme_tree($from, $to);
        } else {
            if (!fb_copy_theme_file($from, $to)) {
                throw new \RuntimeException('写入文件失败：' . $to);
            }
        }
    }
}

function fb_copy_theme_file($from, $to)
{
    /*
     * 安装包里的 .gitkeep 等占位文件可能由 root 创建且不可写，
     * 直接 copy 覆盖会失败。先尝试覆盖，再尝试移除旧文件后重写。
     */
    if (is_file($to)) {
        if (@copy($from, $to)) {
            @chmod($to, 0644);
            return true;
        }
        $content = @file_get_contents($from);
        if ($content !== false) {
            if (@file_put_contents($to, $content) !== false) {
                @chmod($to, 0644);
                return true;
            }
        }
        if (@unlink($to) && @copy($from, $to)) {
            @chmod($to, 0644);
            return true;
        }
        return false;
    }
    if (@copy($from, $to)) {
        @chmod($to, 0644);
        return true;
    }
    $content = @file_get_contents($from);
    if ($content !== false && @file_put_contents($to, $content) !== false) {
        @chmod($to, 0644);
        return true;
    }
    return false;
}

function fb_update_apply()
{
    global $FB_ROOT;
    $dir = fb_update_dir();
    $extractDir = $dir . '/extract';
    $srcPublic = $extractDir . '/public';
    if (!is_dir($srcPublic)) {
        fb_json(400, '请先下载并解压安装包');
    }
    $dstPublic = $FB_ROOT . '/public';
    if (!is_dir($dstPublic) || !is_writable($dstPublic)) {
        fb_json(500, '站点 public 目录不可写');
    }
    try {
        fb_copy_theme_tree($srcPublic, $dstPublic);
    } catch (\Throwable $e) {
        fb_json(500, '写入主题文件失败：' . $e->getMessage());
    }
    /* 清理模板编译缓存，让新模板立即生效 */
    foreach ((array) glob($FB_ROOT . '/runtime/temp/*.php') as $tmp) {
        if (is_file($tmp)) {
            @unlink($tmp);
        }
    }
    fb_clear_config_cache();
    if (function_exists('opcache_reset')) {
        @opcache_reset();
    }
    @unlink($dir . '/update.zip');
    @unlink($dir . '/task.json');
    fb_remove_dir($extractDir);
    @unlink($dir . '/release.json');
    fb_json(200, '主题更新完成', [
        'progress' => 100,
        'version' => fb_theme_version(),
    ]);
}

/* ------------------------------------------------------------------ */
/* 路由分发                                                           */
/* ------------------------------------------------------------------ */

list($FB_PARAMS, $FB_JSON) = fb_parse_request();
$FB_PATH = isset($_GET['__path']) ? $_GET['__path'] : (isset($_SERVER['PATH_INFO']) ? $_SERVER['PATH_INFO'] : '');
if (is_array($FB_PATH)) {
    $FB_PATH = '';
}
$FB_PATH = '/' . ltrim((string) $FB_PATH, '/');
$qpos = strpos($FB_PATH, '?');
if ($qpos !== false) {
    $extraQuery = substr($FB_PATH, $qpos + 1);
    $FB_PATH = substr($FB_PATH, 0, $qpos);
    parse_str($extraQuery, $extraParams);
    if (is_array($extraParams)) {
        $FB_PARAMS = array_merge($extraParams, $FB_PARAMS);
    }
}
$FB_PATH = rtrim($FB_PATH, '/');
if ($FB_PATH === '') {
    $FB_PATH = '/';
}
if (strpos($FB_PATH, '..') !== false) {
    fb_json(400, '非法请求路径');
}
$FB_METHOD = strtoupper(isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET');
$FB_ADMIN = null;
$FB_PUBLIC = (
    ($FB_PATH === '/login' && ($FB_METHOD === 'GET' || $FB_METHOD === 'POST')) ||
    ($FB_PATH === '/fubi_console/config' && $FB_METHOD === 'GET') ||
    ($FB_PATH === '/fubi_console/theme_info' && $FB_METHOD === 'GET')
);

if (!$FB_PUBLIC) {
    $FB_ADMIN = fb_require_admin();
}

try {
    /* ---- 登录 ---- */
    if ($FB_PATH === '/login' && $FB_METHOD === 'GET') {
        fb_login_get();
    }
    if ($FB_PATH === '/login' && $FB_METHOD === 'POST') {
        fb_login_post($FB_PARAMS);
    }
    if ($FB_PATH === '/login_info' && $FB_METHOD === 'GET') {
        fb_login_info();
    }

    /* ---- Fubiyun 控制台接口 ---- */
    if ($FB_PATH === '/fubi_console/config' && $FB_METHOD === 'GET') {
        fb_json(200, 'success', ['seo' => fb_seo_map()]);
    }
    if ($FB_PATH === '/fubi_console/theme_info' && $FB_METHOD === 'GET') {
        fb_json(200, 'success', [
            'name' => 'Fubiyun 管理控制台',
            'theme' => 'Fubiyun',
            'version' => fb_theme_version(),
            'list' => [
                ['id' => 17, 'title' => 'Fubiyun 主题 v1.2.3 正式发布：修复在线更新写入 .gitkeep 占位文件失败，移除安装包占位文件', 'create_time' => strtotime('2026-12-31 11:00:00')],
                ['id' => 16, 'title' => 'Fubiyun 主题 v1.2.2 正式发布：新增身份证二要素实名认证接口插件，支持 VerifyIdcardv2 签名校验与自动重试', 'create_time' => strtotime('2026-12-31 10:00:00')],
                ['id' => 15, 'title' => 'Fubiyun 主题 v1.2.1 正式发布：阿里云短信接口支持签名查询、模板查询与一键导入、发送记录查询', 'create_time' => strtotime('2026-12-30 00:30:00')],
                ['id' => 14, 'title' => 'Fubiyun 主题 v1.2.0 正式发布：新增阿里云短信接口插件，支持新版 OpenAPI 签名与模板管理', 'create_time' => strtotime('2026-12-29 21:00:00')],
                ['id' => 13, 'title' => 'Fubiyun 主题 v1.1.9 正式发布：独立控制台新增接口管理，支持实名认证接口与短信接口配置', 'create_time' => strtotime('2026-12-29 18:00:00')],
                ['id' => 12, 'title' => 'Fubiyun 主题 v1.1.8 正式发布：修复 GitHub 连接失败，更新检测与下载支持镜像回退', 'create_time' => strtotime('2026-12-23 19:00:00')],
                ['id' => 11, 'title' => 'Fubiyun 主题 v1.1.7 正式发布：新增上游已购主机同步到本站用户', 'create_time' => strtotime('2026-12-23 18:00:00')],
                ['id' => 10, 'title' => 'Fubiyun 主题 v1.1.6 正式发布：修复上游产品列表与详情页 IP 显示', 'create_time' => strtotime('2026-12-23 12:00:00')],
                ['id' => 9, 'title' => 'Fubiyun 主题 v1.1.5 正式发布：修复产品分组描述展示与登录注册验证码问题', 'create_time' => strtotime('2026-12-17 15:00:00')],
                ['id' => 8, 'title' => 'Fubiyun 主题 v1.1.4 正式发布：支持版本回退，修复加价规则与更新页面布局', 'create_time' => strtotime('2026-12-17 11:00:00')],
                ['id' => 7, 'title' => 'Fubiyun 主题 v1.1.3 正式发布：上游商品按分组展示，支持批量优化描述与加价', 'create_time' => strtotime('2026-12-16 19:00:00')],
                ['id' => 6, 'title' => 'Fubiyun 主题 v1.1.2 正式发布：修复上游商品对接与旧财务商品算价超时', 'create_time' => strtotime('2026-12-16 17:00:00')],
                ['id' => 5, 'title' => 'Fubiyun 主题 v1.1.0 正式发布', 'create_time' => strtotime('2026-12-16 10:00:00')],
                ['id' => 4, 'title' => '新增主题在线升级与更新进度显示', 'create_time' => strtotime('2026-12-16 09:30:00')],
                ['id' => 3, 'title' => '新增默认导航、轮播图、六宫格与分类数据自动初始化', 'create_time' => strtotime('2026-12-15 09:30:00')],
                ['id' => 2, 'title' => '独立控制台升级为直连数据库登录', 'create_time' => strtotime('2026-12-15 09:00:00')],
                ['id' => 1, 'title' => '新闻与公告默认内容、分类筛选功能上线', 'create_time' => strtotime('2026-12-15 08:30:00')],
            ],
        ]);
    }
    if ($FB_PATH === '/fubi_console/update/releases' && $FB_METHOD === 'GET') {
        $result = fb_update_releases(!empty($FB_PARAMS['force']));
        if (!empty($result['error'])) {
            fb_json(400, $result['error'], ['current' => fb_theme_version()]);
        }
        fb_json(200, 'success', $result);
    }
    if ($FB_PATH === '/fubi_console/update/check' && $FB_METHOD === 'GET') {
        $info = fb_update_release_info(!empty($FB_PARAMS['force']));
        if (!empty($info['error'])) {
            fb_json(400, $info['error'], ['current' => fb_theme_version()]);
        }
        fb_json(200, 'success', $info);
    }
    if ($FB_PATH === '/fubi_console/update/download' && $FB_METHOD === 'POST') {
        fb_update_download($FB_PARAMS);
    }
    if ($FB_PATH === '/fubi_console/update/extract' && $FB_METHOD === 'POST') {
        fb_update_extract();
    }
    if ($FB_PATH === '/fubi_console/update/apply' && $FB_METHOD === 'POST') {
        fb_update_apply();
    }
    if ($FB_PATH === '/fubi_console/seo' && $FB_METHOD === 'PUT') {
        fb_save_seo($FB_PARAMS);
    }
    if ($FB_PATH === '/fubi_console/carousel' && $FB_METHOD === 'GET') {
        fb_json(200, 'success', ['list' => fb_carousel_list(false), 'home_template' => 'fubiyun']);
    }
    if ($FB_PATH === '/fubi_console/carousel' && $FB_METHOD === 'PUT') {
        fb_save_carousel($FB_PARAMS);
    }
    if ($FB_PATH === '/fubi_console/grid' && $FB_METHOD === 'GET') {
        fb_json(200, 'success', ['list' => fb_grid_list(false)]);
    }
    if ($FB_PATH === '/fubi_console/grid' && $FB_METHOD === 'PUT') {
        fb_save_grid($FB_PARAMS);
    }
    if ($FB_PATH === '/fubi_console/notice' && $FB_METHOD === 'GET') {
        fb_json(200, 'success', fb_notice());
    }
    if ($FB_PATH === '/fubi_console/notice' && $FB_METHOD === 'POST') {
        fb_save_notice($FB_PARAMS);
    }
    if ($FB_PATH === '/fubi_console/site_settings' && $FB_METHOD === 'GET') {
        fb_json(200, 'success', fb_site_settings_all());
    }
    if ($FB_PATH === '/fubi_console/site_settings' && $FB_METHOD === 'POST') {
        fb_save_site_settings(fb_param($FB_PARAMS, 'settings', []));
    }
    if ($FB_PATH === '/fubi_console/honors' && $FB_METHOD === 'GET') {
        fb_json(200, 'success', ['list' => fb_honor_list(false)]);
    }
    if ($FB_PATH === '/fubi_console/honors' && $FB_METHOD === 'POST') {
        fb_save_honors($FB_PARAMS);
    }
    if (preg_match('#^/fubi_console/content/(news|announcement)(/detail|/type)?$#', $FB_PATH, $m)) {
        $kind = $m[1];
        $sub = isset($m[2]) ? $m[2] : '';
        if ($sub === '/type') {
            if ($FB_METHOD === 'POST') {
                fb_content_type_save($kind, $FB_PARAMS, $FB_ADMIN);
            }
            if ($FB_METHOD === 'DELETE') {
                fb_content_type_delete($kind, $FB_PARAMS);
            }
        } elseif ($sub === '/detail') {
            if ($FB_METHOD === 'GET') {
                fb_json(200, 'success', fb_content_detail($kind, $FB_PARAMS));
            }
        } else {
            if ($FB_METHOD === 'GET') {
                fb_json(200, 'success', fb_content_list($kind, $FB_PARAMS));
            }
            if ($FB_METHOD === 'POST') {
                fb_content_save($kind, $FB_PARAMS, $FB_ADMIN);
            }
            if ($FB_METHOD === 'DELETE') {
                fb_content_delete($kind, $FB_PARAMS);
            }
        }
    }
    if ($FB_PATH === '/upload' && $FB_METHOD === 'POST') {
        fb_upload_image();
    }

    /* ---- 购物车提示 / 主题配置 ---- */
    if ($FB_PATH === '/configuration/theme' && $FB_METHOD === 'GET') {
        fb_json(200, 'success', fb_theme_config_get());
    }
    if ($FB_PATH === '/configuration/theme' && $FB_METHOD === 'PUT') {
        fb_theme_config_save($FB_PARAMS);
    }

    /* ---- 导航 ---- */
    if ($FB_PATH === '/web_nav' && $FB_METHOD === 'GET') {
        fb_json(200, 'success', fb_web_nav_list($FB_PARAMS));
    }
    if ($FB_PATH === '/web_nav' && $FB_METHOD === 'POST') {
        fb_web_nav_create($FB_PARAMS);
    }
    if (preg_match('#^/web_nav/(\d+)$#', $FB_PATH, $m)) {
        $id = (int) $m[1];
        if ($FB_METHOD === 'PUT') {
            fb_web_nav_update($id, $FB_PARAMS);
        }
        if ($FB_METHOD === 'DELETE') {
            fb_web_nav_delete($id);
        }
    }
    if (preg_match('#^/web_nav/(\d+)/(show|blank)$#', $FB_PATH, $m) && $FB_METHOD === 'PUT') {
        fb_web_nav_toggle((int) $m[1], $m[2], $FB_PARAMS);
    }
    if ($FB_PATH === '/first_web_nav/order' && $FB_METHOD === 'PUT') {
        fb_web_nav_order_first($FB_PARAMS);
    }
    if ($FB_PATH === '/second_web_nav/order' && $FB_METHOD === 'PUT') {
        fb_web_nav_order_second($FB_PARAMS);
    }

    /* ---- 产品分组 ---- */
    if ($FB_PATH === '/product/group/first' && $FB_METHOD === 'GET') {
        fb_json(200, 'success', fb_group_first_list());
    }
    if ($FB_PATH === '/product/group/second' && $FB_METHOD === 'GET') {
        fb_json(200, 'success', fb_group_second_list($FB_PARAMS));
    }
    if ($FB_PATH === '/product/group' && $FB_METHOD === 'POST') {
        fb_group_create($FB_PARAMS);
    }
    if (preg_match('#^/product/group/(\d+)$#', $FB_PATH, $m)) {
        $id = (int) $m[1];
        if ($FB_METHOD === 'PUT') {
            fb_group_update($id, $FB_PARAMS);
        }
        if ($FB_METHOD === 'DELETE') {
            fb_group_delete($id);
        }
    }
    if (preg_match('#^/product/group/(\d+)/(\d+)$#', $FB_PATH, $m) && $FB_METHOD === 'PUT') {
        fb_group_hidden((int) $m[1], (int) $m[2] ? 1 : 0);
    }
    if (preg_match('#^/product/group/first/order/(\d+)$#', $FB_PATH, $m) && $FB_METHOD === 'PUT') {
        $neighbor = fb_int(fb_param($FB_PARAMS, 'pre_first_product_group_id', 0));
        fb_group_swap_order(0, (int) $m[1], $neighbor);
    }
    if (preg_match('#^/product/group/order/(\d+)$#', $FB_PATH, $m) && $FB_METHOD === 'PUT') {
        $neighbor = fb_int(fb_param($FB_PARAMS, 'pre_product_group_id', 0));
        $parentId = fb_int(fb_param($FB_PARAMS, 'pre_first_product_group_id', 0));
        if ($parentId <= 0) {
            $row = fb_one('SELECT `parent_id` FROM `idcsmart_product_group` WHERE `id`=? LIMIT 1', [(int) $m[1]]);
            $parentId = $row ? (int) $row['parent_id'] : 0;
        }
        fb_group_swap_order($parentId, (int) $m[1], $neighbor);
    }

    /* ---- 公告 ---- */
    if ($FB_PATH === '/announcement' && $FB_METHOD === 'GET') {
        fb_json(200, 'success', fb_announcement_list($FB_PARAMS));
    }
    if ($FB_PATH === '/announcement' && $FB_METHOD === 'POST') {
        fb_announcement_save($FB_PARAMS, $FB_ADMIN, 0);
    }
    if ($FB_PATH === '/announcement/type' && $FB_METHOD === 'GET') {
        fb_json(200, 'success', fb_announcement_types());
    }
    if (preg_match('#^/announcement/(\d+)$#', $FB_PATH, $m)) {
        $id = (int) $m[1];
        if ($FB_METHOD === 'PUT') {
            fb_announcement_save($FB_PARAMS, $FB_ADMIN, $id);
        }
        if ($FB_METHOD === 'DELETE') {
            fb_announcement_delete($id);
        }
    }

    /* ---- 控制台首页统计 ---- */
    if ($FB_PATH === '/client' && $FB_METHOD === 'GET') {
        [$page, $limit, $offset] = fb_page($FB_PARAMS, 20);
        $keyword = trim(fb_str(fb_param($FB_PARAMS, 'keyword', '')));
        $where = '';
        $bind = [];
        if ($keyword !== '') {
            $like = fb_like($keyword);
            $where = ' WHERE (`id`=? OR `username` LIKE ? OR `email` LIKE ? OR `phone` LIKE ?)';
            $bind = [is_numeric($keyword) ? (int) $keyword : 0, $like, $like, $like];
        }
        $total = (int) (fb_one('SELECT COUNT(*) AS c FROM `idcsmart_client`' . $where, $bind)['c'] ?? 0);
        $list = fb_all('SELECT `id`,`username`,`email`,`phone`,`status`,`create_time` FROM `idcsmart_client`' . $where . ' ORDER BY `id` DESC LIMIT ' . $limit . ' OFFSET ' . $offset, $bind);
        foreach ($list as &$r) {
            $r['id'] = (int) $r['id'];
            $r['status'] = (int) $r['status'];
            $r['create_time'] = (int) $r['create_time'];
        }
        fb_json(200, 'success', ['list' => $list, 'count' => $total]);
    }
    if ($FB_PATH === '/host' && $FB_METHOD === 'GET') {
        [$page, $limit, $offset] = fb_page($FB_PARAMS, 20);
        $total = (int) (fb_one('SELECT COUNT(*) AS c FROM `idcsmart_host` WHERE `is_delete`=0')['c'] ?? 0);
        $list = fb_all('SELECT `id`,`name`,`client_id`,`product_id`,`status`,`create_time` FROM `idcsmart_host` WHERE `is_delete`=0 ORDER BY `id` DESC LIMIT ' . $limit . ' OFFSET ' . $offset);
        foreach ($list as &$r) {
            $r['id'] = (int) $r['id'];
            $r['client_id'] = (int) $r['client_id'];
            $r['product_id'] = (int) $r['product_id'];
            $r['create_time'] = (int) $r['create_time'];
        }
        fb_json(200, 'success', ['list' => $list, 'count' => $total]);
    }
    if ($FB_PATH === '/order' && $FB_METHOD === 'GET') {
        fb_json(200, 'success', fb_order_list($FB_PARAMS));
    }
    if ($FB_PATH === '/ticket' && $FB_METHOD === 'GET') {
        fb_json(200, 'success', fb_ticket_list($FB_PARAMS));
    }

    /* ---- 订单 ---- */
    if (preg_match('#^/order/(\d+)$#', $FB_PATH, $m) && $FB_METHOD === 'GET') {
        fb_json(200, 'success', fb_order_detail((int) $m[1]));
    }
    if (preg_match('#^/order/(\d+)/notes$#', $FB_PATH, $m) && $FB_METHOD === 'PUT') {
        $id = (int) $m[1];
        if (!fb_one('SELECT `id` FROM `idcsmart_order` WHERE `id`=? LIMIT 1', [$id])) {
            fb_json(404, '订单不存在');
        }
        fb_update('idcsmart_order', ['notes' => (string) fb_param($FB_PARAMS, 'notes', ''), 'update_time' => time()], '`id`=?', [$id]);
        fb_json(200, '备注已保存');
    }
    if (preg_match('#^/order/(\d+)/status/paid$#', $FB_PATH, $m) && $FB_METHOD === 'PUT') {
        $id = (int) $m[1];
        $order = fb_one('SELECT * FROM `idcsmart_order` WHERE `id`=? LIMIT 1', [$id]);
        if (!$order) {
            fb_json(404, '订单不存在');
        }
        if ($order['status'] !== 'Unpaid') {
            fb_json(400, '该订单不是未付款状态');
        }
        $now = time();
        fb_update('idcsmart_order', ['status' => 'Paid', 'pay_time' => $now, 'amount_unpaid' => '0.00', 'update_time' => $now], '`id`=?', [$id]);
        fb_json(200, '已标记为已支付');
    }

    /* ---- 工单 ---- */
    if ($FB_PATH === '/ticket/type' && $FB_METHOD === 'GET') {
        fb_json(200, 'success', fb_ticket_type_list());
    }
    if ($FB_PATH === '/ticket/status' && $FB_METHOD === 'GET') {
        fb_json(200, 'success', fb_ticket_status_list());
    }
    if (preg_match('#^/ticket/(\d+)$#', $FB_PATH, $m) && $FB_METHOD === 'GET') {
        fb_json(200, 'success', fb_ticket_detail((int) $m[1]));
    }
    if (preg_match('#^/ticket/(\d+)/(receive|resolved)$#', $FB_PATH, $m) && $FB_METHOD === 'PUT') {
        fb_ticket_action((int) $m[1], $m[2], $FB_PARAMS, $FB_ADMIN);
    }
    if (preg_match('#^/ticket/(\d+)/reply$#', $FB_PATH, $m) && $FB_METHOD === 'POST') {
        fb_ticket_action((int) $m[1], 'reply', $FB_PARAMS, $FB_ADMIN);
    }

    /* ---- 商品管理 ---- */
    if ($FB_PATH === '/product' && $FB_METHOD === 'GET') {
        fb_json(200, 'success', fb_product_list($FB_PARAMS));
    }
    if ($FB_PATH === '/product' && $FB_METHOD === 'POST') {
        fb_product_save($FB_PARAMS, 0);
    }
    if ($FB_PATH === '/product' && $FB_METHOD === 'DELETE') {
        fb_product_batch_delete($FB_PARAMS);
    }
    if (preg_match('#^/product/(\d+)$#', $FB_PATH, $m)) {
        $id = (int) $m[1];
        if ($FB_METHOD === 'GET') {
            $row = fb_product_detail_row($id);
            if (!$row) {
                fb_json(404, '商品不存在');
            }
            fb_json(200, 'success', ['product' => $row]);
        }
        if ($FB_METHOD === 'PUT') {
            fb_product_save($FB_PARAMS, $id);
        }
        if ($FB_METHOD === 'DELETE') {
            fb_product_delete($id);
        }
    }
    if (preg_match('#^/product/(\d+)/(\d+)$#', $FB_PATH, $m) && $FB_METHOD === 'PUT') {
        fb_product_hidden((int) $m[1], (int) $m[2] ? 1 : 0);
    }

    /* ---- 阿里云短信辅助接口 ---- */
    if ($FB_PATH === '/plugin/sms/Aliyunnew/signs' && $FB_METHOD === 'GET') {
        fb_plugin_aliyun_signs($FB_PARAMS);
    }
    if ($FB_PATH === '/plugin/sms/Aliyunnew/templates' && $FB_METHOD === 'GET') {
        fb_plugin_aliyun_templates($FB_PARAMS);
    }
    if ($FB_PATH === '/plugin/sms/Aliyunnew/import_templates' && $FB_METHOD === 'POST') {
        fb_plugin_aliyun_import_templates($FB_PARAMS);
    }

    /* ---- 接口管理（实名认证 / 短信接口） ---- */
    if (preg_match('#^/plugin/(certification|sms)$#', $FB_PATH, $m) && $FB_METHOD === 'GET') {
        fb_json(200, 'success', fb_plugin_list($m[1]));
    }
    if (preg_match('#^/plugin/(certification|sms)/([A-Za-z0-9_]+)/([01])$#', $FB_PATH, $m) && $FB_METHOD === 'PUT') {
        fb_plugin_set_status($m[1], $m[2], (int) $m[3]);
    }
    if (preg_match('#^/plugin/(certification|sms)/([A-Za-z0-9_]+)$#', $FB_PATH, $m)) {
        if ($FB_METHOD === 'GET') {
            fb_json(200, 'success', fb_plugin_detail($m[1], $m[2]));
        }
        if ($FB_METHOD === 'PUT') {
            fb_plugin_save_config($m[1], $m[2], $FB_PARAMS);
        }
    }

    /* ---- 供应商 / 上游 ---- */
    if ($FB_PATH === '/supplier' && $FB_METHOD === 'GET') {
        fb_json(200, 'success', fb_supplier_list());
    }
    if ($FB_PATH === '/supplier' && $FB_METHOD === 'POST') {
        fb_supplier_save($FB_PARAMS, 0);
    }
    if (preg_match('#^/supplier/(\d+)$#', $FB_PATH, $m)) {
        $id = (int) $m[1];
        if ($FB_METHOD === 'GET') {
            fb_json(200, 'success', fb_supplier_detail($id));
        }
        if ($FB_METHOD === 'PUT') {
            fb_supplier_save($FB_PARAMS, $id);
        }
        if ($FB_METHOD === 'DELETE') {
            fb_supplier_delete($id);
        }
    }
    if (preg_match('#^/supplier/(\d+)/rate$#', $FB_PATH, $m) && $FB_METHOD === 'PUT') {
        fb_supplier_rate((int) $m[1], $FB_PARAMS);
    }
    if (preg_match('#^/supplier/(\d+)/product$#', $FB_PATH, $m) && $FB_METHOD === 'GET') {
        fb_json(200, 'success', fb_supplier_products((int) $m[1], $FB_PARAMS));
    }
    if ($FB_PATH === '/upstream/recommend/product' && $FB_METHOD === 'GET') {
        fb_json(200, 'success', fb_recommend_products($FB_PARAMS));
    }
    if ($FB_PATH === '/upstream/host' && $FB_METHOD === 'GET') {
        fb_json(200, 'success', fb_upstream_host_list($FB_PARAMS));
    }
    if ($FB_PATH === '/upstream/host/import' && $FB_METHOD === 'POST') {
        fb_upstream_host_import($FB_PARAMS);
    }
    if ($FB_PATH === '/upstream/product' && $FB_METHOD === 'GET') {
        fb_json(200, 'success', fb_upstream_product_list($FB_PARAMS));
    }
    if ($FB_PATH === '/upstream/product' && $FB_METHOD === 'POST') {
        fb_upstream_product_save($FB_PARAMS);
    }
    if ($FB_PATH === '/upstream/product/batch_add' && $FB_METHOD === 'POST') {
        fb_upstream_batch_add($FB_PARAMS);
    }
    if ($FB_PATH === '/upstream/product/batch_description' && $FB_METHOD === 'POST') {
        fb_upstream_batch_description($FB_PARAMS);
    }
    if ($FB_PATH === '/upstream/product/batch_markup' && $FB_METHOD === 'POST') {
        fb_upstream_batch_markup($FB_PARAMS);
    }
    if (preg_match('#^/upstream/product/(\d+)$#', $FB_PATH, $m) && $FB_METHOD === 'PUT') {
        fb_upstream_product_update((int) $m[1], $FB_PARAMS);
    }
    if (preg_match('#^/upstream/product/(\d+)/sync$#', $FB_PATH, $m) && $FB_METHOD === 'GET') {
        fb_json(400, '直连数据库模式未启用外部上游同步');
    }

    fb_json(404, '接口不存在');
} catch (\Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    try {
        $logDir = $FB_ROOT . '/runtime/log';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        $logFile = $logDir . '/fubiyun_console_error.log';
        $line = json_encode([
            'time' => date('Y-m-d H:i:s'),
            'method' => isset($FB_METHOD) ? $FB_METHOD : '',
            'path' => isset($FB_PATH) ? $FB_PATH : '',
            'admin_id' => isset($FB_ADMIN['id']) ? (int) $FB_ADMIN['id'] : 0,
            'message' => $e->getMessage(),
            'file' => $e->getFile() . ':' . $e->getLine(),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        @file_put_contents($logFile, $line . "\n", FILE_APPEND | LOCK_EX);
    } catch (\Throwable $logError) {
    }
    $errorMsg = '服务处理失败';
    if (!empty($FB_ADMIN)) {
        $detail = trim((string) $e->getMessage());
        if ($detail !== '') {
            $errorMsg .= '：' . mb_substr($detail, 0, 180, 'UTF-8');
        }
    }
    fb_json(500, $errorMsg);
}
