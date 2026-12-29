<?php
namespace sms\aliyunnew;

use app\common\lib\Plugin;

/**
 * 阿里云短信（新版 OpenAPI，ACS3-HMAC-SHA256 签名）
 */
class Aliyunnew extends Plugin
{
    public $info = [
        'name'        => 'Aliyunnew',
        'title'       => '阿里云短信（新版）',
        'description' => '阿里云短信服务新版 OpenAPI，支持模板申请、查询、修改、删除和短信发送',
        'status'      => 1,
        'author'      => 'Fubiyun',
        'version'     => '1.0.0',
        'help_url'    => 'https://dysms.console.aliyun.com/',
    ];

    public function install()
    {
        $file = __DIR__ . '/config/smsTemplate.php';
        if (is_file($file)) {
            return require $file;
        }
        return [];
    }

    public function uninstall()
    {
        return true;
    }

    public function sendCnSms($params)
    {
        return $this->sendSms($params, false);
    }

    public function sendGlobalSms($params)
    {
        return $this->sendSms($params, true);
    }

    public function getCnTemplate($params)
    {
        return $this->getTemplate($params, false);
    }

    public function getGlobalTemplate($params)
    {
        return $this->getTemplate($params, true);
    }

    public function createCnTemplate($params)
    {
        return $this->createTemplate($params, false);
    }

    public function createGlobalTemplate($params)
    {
        return $this->createTemplate($params, true);
    }

    public function putCnTemplate($params)
    {
        return $this->putTemplate($params, false);
    }

    public function putGlobalTemplate($params)
    {
        return $this->putTemplate($params, true);
    }

    public function deleteCnTemplate($params)
    {
        return $this->deleteTemplate($params);
    }

    public function deleteGlobalTemplate($params)
    {
        return $this->deleteTemplate($params);
    }

    protected function sendSms($params, $isGlobal)
    {
        $config = $this->runtimeConfig($params);
        $sign = trim((string) ($config['sign'] ?? ''));
        $content = $this->renderContent((string) ($params['content'] ?? ''), $params['templateParam'] ?? []);
        if ($sign === '') {
            return ['status' => 'error', 'content' => $content, 'msg' => '短信签名不能为空'];
        }
        $mobile = trim((string) ($params['mobile'] ?? ''));
        if ($mobile === '') {
            return ['status' => 'error', 'content' => $content, 'msg' => '手机号不能为空'];
        }
        $templateCode = trim((string) ($params['template_id'] ?? ''));
        if ($templateCode === '') {
            return ['status' => 'error', 'content' => $content, 'msg' => '短信模板 Code 不能为空'];
        }
        $templateCode = $this->mapTemplateCode($templateCode, $config);
        $templateParam = [];
        if (is_array($params['templateParam'] ?? null)) {
            foreach ($params['templateParam'] as $key => $value) {
                if (is_array($value) || is_object($value)) {
                    $value = json_encode($value, JSON_UNESCAPED_UNICODE);
                }
                $templateParam[(string) $key] = (string) $value;
            }
        }
        $payload = [
            'PhoneNumbers' => $this->normalizePhone($mobile, $isGlobal),
            'SignName'     => $sign,
            'TemplateCode' => $templateCode,
        ];
        if (!empty($templateParam)) {
            $payload['TemplateParam'] = json_encode($templateParam, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        $result = $this->request('SendSms', $payload, $config);
        if (!empty($result['ok'])) {
            return ['status' => 'success', 'content' => $content, 'msg' => 'OK'];
        }
        return ['status' => 'error', 'content' => $content, 'msg' => $result['error'] ?? '短信发送失败'];
    }

    protected function getTemplate($params, $isGlobal)
    {
        $templateCode = trim((string) ($params['template_id'] ?? ''));
        if ($templateCode === '') {
            return ['status' => 'error', 'msg' => '模板 Code 不能为空'];
        }
        $result = $this->request('GetSmsTemplate', ['TemplateCode' => $templateCode], $this->runtimeConfig($params));
        if (empty($result['ok'])) {
            return ['status' => 'error', 'msg' => $result['error'] ?? '查询模板失败'];
        }
        $data = $result['data'] ?? [];
        $mappedStatus = $this->mapTemplateStatus($data['TemplateStatus'] ?? '');
        $msg = '';
        if (!empty($data['AuditInfo']['RejectInfo'])) {
            $msg = (string) $data['AuditInfo']['RejectInfo'];
        }
        return [
            'status'   => 'success',
            'msg'      => $msg,
            'template' => [
                'template_id'     => (string) ($data['TemplateCode'] ?? $templateCode),
                'template_status' => $mappedStatus,
            ],
        ];
    }

    protected function createTemplate($params, $isGlobal)
    {
        $config = $this->runtimeConfig($params);
        $sign = trim((string) ($config['sign'] ?? ''));
        if ($sign === '') {
            return ['status' => 'error', 'msg' => '短信签名不能为空'];
        }
        $title = trim((string) ($params['title'] ?? ''));
        if ($title === '') {
            $title = '短信模板';
        }
        $title = mb_substr($title, 0, 30, 'UTF-8');
        $content = $this->prepareContent((string) ($params['content'] ?? ''));
        if ($content === '') {
            return ['status' => 'error', 'msg' => '模板内容不能为空'];
        }
        $payload = [
            'TemplateName'    => $title,
            'TemplateContent' => $content,
            'TemplateType'    => $isGlobal ? 3 : $this->inferTemplateType($title, $content),
            'RelatedSignName' => $sign,
        ];
        $remark = trim((string) ($params['remark'] ?? ''));
        if ($remark === '') {
            $remark = trim((string) ($params['notes'] ?? ''));
        }
        if ($remark !== '') {
            $payload['Remark'] = $remark;
        }
        $productUrl = trim((string) ($params['product_url'] ?? ''));
        if ($productUrl !== '') {
            $payload['ApplySceneContent'] = $productUrl;
        }
        if ($isGlobal) {
            $payload['IntlType'] = strpos($title, '验证码') !== false ? 2 : 0;
        }
        $rule = $this->buildTemplateRule($content, $params['template_rule'] ?? '');
        if (!empty($rule)) {
            $payload['TemplateRule'] = json_encode($rule, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        $result = $this->request('CreateSmsTemplate', $payload, $config);
        if (empty($result['ok'])) {
            return ['status' => 'error', 'msg' => $result['error'] ?? '申请模板失败'];
        }
        $data = $result['data'] ?? [];
        $templateCode = (string) ($data['TemplateCode'] ?? '');
        if ($templateCode === '') {
            return ['status' => 'error', 'msg' => '阿里云未返回模板 Code'];
        }
        return [
            'status'   => 'success',
            'template' => [
                'template_id'     => $templateCode,
                'template_status' => 1,
            ],
        ];
    }

    protected function putTemplate($params, $isGlobal)
    {
        $config = $this->runtimeConfig($params);
        $sign = trim((string) ($config['sign'] ?? ''));
        if ($sign === '') {
            return ['status' => 'error', 'msg' => '短信签名不能为空'];
        }
        $templateCode = trim((string) ($params['template_id'] ?? ''));
        if ($templateCode === '') {
            return ['status' => 'error', 'msg' => '模板 Code 不能为空'];
        }
        $title = trim((string) ($params['title'] ?? ''));
        if ($title === '') {
            $title = '短信模板';
        }
        $title = mb_substr($title, 0, 30, 'UTF-8');
        $content = $this->prepareContent((string) ($params['content'] ?? ''));
        if ($content === '') {
            return ['status' => 'error', 'msg' => '模板内容不能为空'];
        }
        $payload = [
            'TemplateCode'    => $templateCode,
            'TemplateName'    => $title,
            'TemplateContent' => $content,
            'TemplateType'    => $isGlobal ? 3 : $this->inferTemplateType($title, $content),
            'RelatedSignName' => $sign,
        ];
        $remark = trim((string) ($params['remark'] ?? ''));
        if ($remark === '') {
            $remark = trim((string) ($params['notes'] ?? ''));
        }
        if ($remark !== '') {
            $payload['Remark'] = $remark;
        }
        $productUrl = trim((string) ($params['product_url'] ?? ''));
        if ($productUrl !== '') {
            $payload['ApplySceneContent'] = $productUrl;
        }
        if ($isGlobal) {
            $payload['IntlType'] = strpos($title, '验证码') !== false ? 2 : 0;
        }
        $rule = $this->buildTemplateRule($content, $params['template_rule'] ?? '');
        if (!empty($rule)) {
            $payload['TemplateRule'] = json_encode($rule, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        $result = $this->request('UpdateSmsTemplate', $payload, $config);
        if (empty($result['ok'])) {
            return ['status' => 'error', 'msg' => $result['error'] ?? '修改模板失败'];
        }
        return [
            'status'   => 'success',
            'template' => [
                'template_id'     => $templateCode,
                'template_status' => 1,
            ],
        ];
    }

    protected function deleteTemplate($params)
    {
        $templateCode = trim((string) ($params['template_id'] ?? ''));
        if ($templateCode === '') {
            return ['status' => 'error', 'msg' => '模板 Code 不能为空'];
        }
        $result = $this->request('DeleteSmsTemplate', ['TemplateCode' => $templateCode], $this->runtimeConfig($params));
        if (empty($result['ok'])) {
            return ['status' => 'error', 'msg' => $result['error'] ?? '删除模板失败'];
        }
        return ['status' => 'success'];
    }

    protected function runtimeConfig($params)
    {
        $config = $this->getConfig();
        if (!is_array($config)) {
            $config = [];
        }
        if (isset($params['config']) && is_array($params['config'])) {
            foreach ($params['config'] as $key => $value) {
                if ($key === 'access_key_secret' && ($value === '' || $value === null)) {
                    continue;
                }
                $config[$key] = $value;
            }
        }
        return $config;
    }

    protected function request($action, array $params = [], $config = null)
    {
        if (!is_array($config)) {
            $config = $this->getConfig();
        }
        if (!is_array($config)) {
            $config = [];
        }
        $accessKeyId = trim((string) ($config['access_key_id'] ?? ''));
        $accessKeySecret = trim((string) ($config['access_key_secret'] ?? ''));
        if ($accessKeyId === '' || $accessKeySecret === '') {
            return ['ok' => false, 'error' => '请先配置阿里云 AccessKey ID 和 AccessKey Secret'];
        }
        $endpoint = trim((string) ($config['endpoint'] ?? ''));
        if ($endpoint === '') {
            $endpoint = 'https://dysmsapi.aliyuncs.com';
        }
        $parts = parse_url($endpoint);
        $host = $parts['host'] ?? preg_replace('#^https?://#i', '', rtrim($endpoint, '/'));
        $host = trim((string) $host, '/');
        $scheme = $parts['scheme'] ?? 'https';
        if ($host === '') {
            return ['ok' => false, 'error' => '阿里云接口地址无效'];
        }
        $version = '2017-05-25';
        $query = [];
        foreach ($params as $key => $value) {
            if ($value === null) {
                continue;
            }
            if (is_bool($value)) {
                $value = $value ? 'true' : 'false';
            } elseif (is_array($value) || is_object($value)) {
                $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
            $query[(string) $key] = (string) $value;
        }
        $headers = [
            'host'                   => $host,
            'x-acs-action'           => $action,
            'x-acs-version'          => $version,
            'x-acs-date'             => gmdate('Y-m-d\TH:i:s\Z'),
            'x-acs-signature-nonce'  => bin2hex(random_bytes(16)),
        ];
        $authorization = $this->buildAuthorization('GET', '/', $headers, $query, $accessKeyId, $accessKeySecret);
        $headers['Authorization'] = $authorization;
        $queryString = $this->buildCanonicalQueryString($query);
        $url = $scheme . '://' . $host . '/' . ($queryString !== '' ? '?' . $queryString : '');
        $headerLines = [];
        foreach ($headers as $key => $value) {
            $headerLines[] = $key . ': ' . $value;
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_HTTPHEADER     => $headerLines,
            CURLOPT_USERAGENT      => 'Fubiyun-AliyunSms/1.0',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        $body = curl_exec($ch);
        $error = curl_error($ch);
        $httpStatus = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($body === false || $body === '') {
            return ['ok' => false, 'error' => '阿里云接口请求失败' . ($error !== '' ? '：' . $error : '')];
        }
        $json = json_decode((string) $body, true);
        if (!is_array($json)) {
            return ['ok' => false, 'error' => '阿里云接口返回格式异常' . ($httpStatus !== 200 ? '（HTTP ' . $httpStatus . '）' : '')];
        }
        $code = (string) ($json['Code'] ?? '');
        if ($code !== 'OK') {
            $message = trim((string) ($json['Message'] ?? ''));
            $err = $message !== '' ? $message : '阿里云接口返回失败';
            if ($code !== '') {
                $err .= '（' . $code . '）';
            }
            return ['ok' => false, 'error' => $err, 'data' => $json, 'http_status' => $httpStatus];
        }
        return ['ok' => true, 'data' => $json];
    }

    protected function buildAuthorization($method, $canonicalUri, array $headers, array $query, $accessKeyId, $accessKeySecret)
    {
        $algorithm = 'ACS3-HMAC-SHA256';
        $hashedRequestPayload = hash('sha256', '');
        $headers['x-acs-content-sha256'] = $hashedRequestPayload;
        $canonicalQueryString = $this->buildCanonicalQueryString($query);
        $canonicalHeaders = $this->buildCanonicalHeaders($headers);
        $signedHeaders = $this->buildSignedHeaders($headers);
        $canonicalRequest = implode("\n", [
            strtoupper($method),
            $canonicalUri,
            $canonicalQueryString,
            $canonicalHeaders,
            $signedHeaders,
            $hashedRequestPayload,
        ]);
        $hashedCanonicalRequest = hash('sha256', $canonicalRequest);
        $stringToSign = $algorithm . "\n" . $hashedCanonicalRequest;
        $signature = strtolower(hash_hmac('sha256', $stringToSign, $accessKeySecret));
        return $algorithm . ' Credential=' . $accessKeyId . ',SignedHeaders=' . $signedHeaders . ',Signature=' . $signature;
    }

    protected function buildCanonicalQueryString(array $query)
    {
        ksort($query);
        $params = [];
        foreach ($query as $key => $value) {
            if ($value === null) {
                continue;
            }
            $str = rawurlencode((string) $key);
            $str .= '=' . rawurlencode((string) $value);
            $params[] = $str;
        }
        return implode('&', $params);
    }

    protected function buildCanonicalHeaders(array $headers)
    {
        uksort($headers, 'strcasecmp');
        $canonicalHeaders = '';
        foreach ($headers as $key => $value) {
            $canonicalHeaders .= strtolower($key) . ':' . trim((string) $value) . "\n";
        }
        return $canonicalHeaders;
    }

    protected function buildSignedHeaders(array $headers)
    {
        $signedHeaders = array_keys($headers);
        sort($signedHeaders, SORT_STRING | SORT_FLAG_CASE);
        return implode(';', array_map('strtolower', $signedHeaders));
    }

    protected function prepareContent($content)
    {
        $content = trim((string) $content);
        $content = preg_replace('/@var\(([^)]+)\)/i', '${$1}', $content);
        return trim((string) $content);
    }

    protected function renderContent($content, $params)
    {
        $content = (string) $content;
        if (!is_array($params)) {
            return preg_replace('/@var\([^)]*\)/', '', $content);
        }
        foreach ($params as $key => $value) {
            if (is_array($value) || is_object($value)) {
                $value = json_encode($value, JSON_UNESCAPED_UNICODE);
            }
            $content = str_replace('@var(' . $key . ')', (string) $value, $content);
            $content = str_replace('${' . $key . '}', (string) $value, $content);
        }
        $content = preg_replace('/@var\([^)]*\)/', '', $content);
        $content = preg_replace('/\$\{[^}]*\}/', '', $content);
        return $content;
    }

    protected function inferTemplateType($title, $content)
    {
        if (strpos($title, '验证码') !== false || preg_match('/\$\{(code|verify_code|captcha)\}/i', $content)) {
            return 0;
        }
        if (strpos($title, '推广') !== false || strpos($title, '营销') !== false) {
            return 2;
        }
        return 1;
    }

    protected function mapTemplateStatus($status)
    {
        $status = (string) $status;
        if ($status === '1') {
            return 2;
        }
        if ($status === '2' || $status === '10') {
            return 3;
        }
        return 1;
    }

    protected function buildTemplateRule($content, $templateRule)
    {
        preg_match_all('/\$\{(\w+)\}/', $content, $matches);
        $variables = !empty($matches[1]) ? array_values(array_unique($matches[1])) : [];
        $rule = [];
        if (is_string($templateRule) && trim($templateRule) !== '') {
            $decoded = json_decode($templateRule, true);
            if (is_array($decoded)) {
                $rule = $decoded;
            }
        } elseif (is_array($templateRule)) {
            $rule = $templateRule;
        }
        if (empty($variables)) {
            return [];
        }
        $defaults = [
            'code' => 'characterWithNumber2',
            'verify_code' => 'characterWithNumber2',
            'captcha' => 'characterWithNumber2',
            'phone' => 'phone_number2',
            'mobile' => 'phone_number2',
            'order_amount' => 'money',
            'amount' => 'money',
            'money' => 'money',
            'time' => 'time',
            'date' => 'time',
            'send_time' => 'time',
            'name' => 'name',
            'user_nick' => 'user_nick',
            'email' => 'email_address',
            'url' => 'link_param',
            'link' => 'link_param',
        ];
        $result = [];
        foreach ($variables as $variable) {
            $value = isset($rule[$variable]) && is_string($rule[$variable]) ? trim($rule[$variable]) : '';
            if ($value === '') {
                $value = $defaults[$variable] ?? 'others';
            }
            $result[$variable] = $value;
        }
        return $result;
    }

    protected function mapTemplateCode($templateCode, $config)
    {
        $map = $config['template_code_map'] ?? '';
        if (is_string($map)) {
            $decoded = json_decode($map, true);
            $map = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($map)) {
            $map = [];
        }
        if (isset($map[$templateCode]) && trim((string) $map[$templateCode]) !== '') {
            return trim((string) $map[$templateCode]);
        }
        return $templateCode;
    }

    protected function normalizePhone($mobile, $isGlobal)
    {
        $mobile = preg_replace('/\s+/', '', trim((string) $mobile));
        if ($isGlobal) {
            if (strpos($mobile, '+') === 0) {
                return $mobile;
            }
            if (strpos($mobile, '00') === 0) {
                return '+' . substr($mobile, 2);
            }
            return '+' . $mobile;
        }
        $mobile = preg_replace('/^\+?86/', '', $mobile);
        return $mobile;
    }
}
