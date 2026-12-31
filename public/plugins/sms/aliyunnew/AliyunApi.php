<?php
namespace sms\aliyunnew;

/**
 * 阿里云短信 API 客户端（不依赖 ZJMF 应用，可独立调用）
 */
class AliyunApi
{
    protected $config = [];

    public function __construct($config = [])
    {
        $this->config = is_array($config) ? $config : [];
    }

    public function setConfig($config)
    {
        $this->config = is_array($config) ? $config : [];
    }

    public function getConfigData()
    {
        return $this->config;
    }

    /**
     * 兼容 ZJMF 的“拉取签名”动作：返回第一个审核通过的签名。
     * 如果需要选择具体签名，可在插件配置中手动填写 sign。
     */
    public function pullSign($params = [])
    {
        $list = $this->listSigns(['config' => $params['config'] ?? [], 'page_size' => 20]);
        if (empty($list['ok'])) {
            return ['status' => 'error', 'msg' => $list['error'] ?? '获取短信签名失败'];
        }
        $frontend = $list['data']['frontend'] ?? [];
        if (empty($frontend)) {
            return ['status' => 'error', 'msg' => '阿里云账号下没有审核通过的签名，请先在阿里云控制台申请签名'];
        }
        return ['status' => 'success', 'sign' => (string) $frontend[0]['sign_name']];
    }

    /**
     * 查询阿里云短信签名列表，供控制台选择签名使用。
     */
    public function listSigns($params = [])
    {
        $config = $this->runtimeConfig($params);
        $pageIndex = max(1, (int) ($params['page_index'] ?? 1));
        $pageSize = (int) ($params['page_size'] ?? 50);
        if ($pageSize <= 0 || $pageSize > 50) {
            $pageSize = 50;
        }
        $result = $this->request('QuerySmsSignList', [
            'PageIndex' => $pageIndex,
            'PageSize'  => $pageSize,
        ], $config);
        if (empty($result['ok'])) {
            return ['ok' => false, 'error' => $result['error'] ?? '查询签名列表失败'];
        }
        $data = $result['data'] ?? [];
        $frontend = [];
        $all = [];
        foreach ((array) ($data['SmsSignList'] ?? []) as $item) {
            if (!is_array($item)) {
                continue;
            }
            $status = (string) ($item['AuditStatus'] ?? '');
            $reason = '';
            if (is_array($item['Reason'] ?? null)) {
                $reason = (string) ($item['Reason']['RejectInfo'] ?? '');
            } elseif (is_string($item['Reason'] ?? null)) {
                $reason = (string) $item['Reason'];
            }
            $row = [
                'sign_name'     => (string) ($item['SignName'] ?? ''),
                'audit_status'  => $status,
                'status_text'   => $this->mapAuditStatus($status),
                'business_type' => (string) ($item['BusinessType'] ?? ''),
                'create_date'   => (string) ($item['CreateDate'] ?? ''),
                'reason'        => $reason,
                'order_id'      => (string) ($item['OrderId'] ?? ''),
                'approved'      => $status === 'AUDIT_STATE_PASS',
                'source'        => 'aliyun',
            ];
            $all[] = $row;
            if ($row['approved']) {
                $frontend[] = $row;
            }
        }
        return [
            'ok' => true,
            'data' => [
                'frontend' => $frontend,
                'all'      => $all,
                'total'    => (int) ($data['TotalCount'] ?? count($all)),
            ],
        ];
    }

    /**
     * 查询阿里云模板列表，供本地“一键导入模板”使用。
     */
    public function queryAliyunTemplates($params = [])
    {
        $config = $this->runtimeConfig($params);
        $pageIndex = max(1, (int) ($params['page_index'] ?? 1));
        $pageSize = (int) ($params['page_size'] ?? 50);
        if ($pageSize <= 0 || $pageSize > 50) {
            $pageSize = 50;
        }
        $typeFilter = isset($params['type']) ? (int) $params['type'] : -1;
        $keyword = trim((string) ($params['keyword'] ?? ''));
        $result = $this->request('QuerySmsTemplateList', [
            'PageIndex' => $pageIndex,
            'PageSize'  => $pageSize,
        ], $config);
        if (empty($result['ok'])) {
            return ['ok' => false, 'error' => $result['error'] ?? '查询模板列表失败'];
        }
        $data = $result['data'] ?? [];
        $list = [];
        foreach ((array) ($data['SmsTemplateList'] ?? []) as $item) {
            if (!is_array($item)) {
                continue;
            }
            $templateCode = (string) ($item['TemplateCode'] ?? '');
            $name = (string) ($item['TemplateName'] ?? '');
            $content = (string) ($item['TemplateContent'] ?? '');
            if ($keyword !== '' && stripos($name . ' ' . $templateCode . ' ' . $content, $keyword) === false) {
                continue;
            }
            $outerType = (int) ($item['OuterTemplateType'] ?? 0);
            $type = $outerType === 3 ? 1 : 0;
            if ($typeFilter >= 0 && $typeFilter !== $type) {
                continue;
            }
            $status = (string) ($item['AuditStatus'] ?? '');
            $reason = '';
            if (is_array($item['Reason'] ?? null)) {
                $reason = (string) ($item['Reason']['RejectInfo'] ?? '');
            } elseif (is_string($item['Reason'] ?? null)) {
                $reason = (string) $item['Reason'];
            }
            $list[] = [
                'template_id'     => $templateCode,
                'title'           => $name,
                'content'         => $content,
                'type'            => $type,
                'type_text'       => $type === 1 ? '国际/港澳台' : '国内',
                'audit_status'    => $status,
                'status'          => $this->mapTemplateAuditStatus($status),
                'status_text'     => $this->mapAuditStatus($status),
                'reason'          => $reason,
                'sign_name'       => (string) ($item['SignatureName'] ?? ''),
                'outer_type'      => $outerType,
                'create_date'     => (string) ($item['CreateDate'] ?? ''),
            ];
        }
        return [
            'ok' => true,
            'data' => [
                'list'  => $list,
                'total' => (int) ($data['TotalCount'] ?? count($list)),
            ],
        ];
    }

    /**
     * 查询发送记录，用于后台日志或用户自查。
     */
    public function querySendDetails($params = [])
    {
        $config = $this->runtimeConfig($params);
        $phone = trim((string) ($params['phone_number'] ?? ($params['mobile'] ?? '')));
        if ($phone === '') {
            return ['ok' => false, 'error' => '手机号不能为空'];
        }
        $date = trim((string) ($params['send_date'] ?? date('Ymd')));
        $payload = [
            'PhoneNumber' => $phone,
            'SendDate'    => $date,
            'PageSize'    => max(1, min(50, (int) ($params['page_size'] ?? 20))),
            'CurrentPage' => max(1, (int) ($params['page_index'] ?? 1)),
        ];
        if (!empty($params['biz_id'])) {
            $payload['BizId'] = (string) $params['biz_id'];
        }
        $result = $this->request('QuerySendDetails', $payload, $config);
        if (empty($result['ok'])) {
            return ['ok' => false, 'error' => $result['error'] ?? '查询发送记录失败'];
        }
        return ['ok' => true, 'data' => $result['data'] ?? []];
    }

    protected function mapAuditStatus($status)
    {
        $status = (string) $status;
        if ($status === 'AUDIT_STATE_PASS' || $status === '1') {
            return '审核通过';
        }
        if ($status === 'AUDIT_STATE_NOT_PASS' || $status === '2') {
            return '审核未通过';
        }
        if ($status === 'AUDIT_SATE_CANCEL' || $status === '10') {
            return '取消审核';
        }
        if ($status === 'AUDIT_STATE_INIT' || $status === '0') {
            return '审核中';
        }
        return $status !== '' ? $status : '未知';
    }

    protected function mapTemplateAuditStatus($status)
    {
        $status = (string) $status;
        if ($status === 'AUDIT_STATE_PASS') {
            return 2;
        }
        if ($status === 'AUDIT_STATE_NOT_PASS' || $status === 'AUDIT_SATE_CANCEL') {
            return 3;
        }
        if ($status === 'AUDIT_STATE_INIT') {
            return 1;
        }
        return 1;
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
        if ($isGlobal) {
            $globalSign = trim((string) ($config['global_sign'] ?? ''));
            if ($globalSign !== '') {
                $sign = $globalSign;
            }
        }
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
        // 阿里云要求 TemplateParam 的变量集合与模板内容严格一致：
        // 去掉多余变量，并为模板中缺少的变量补默认值（尤其是后台“测试模板”只传 code 的场景）。
        $expectedVars = $this->extractTemplateVariables((string) ($params['content'] ?? ''));
        if (!empty($expectedVars)) {
            $filtered = [];
            $defaults = $this->defaultTemplateParamValues();
            $isTest = !empty($params['test']);
            foreach ($expectedVars as $var) {
                if (array_key_exists($var, $templateParam)) {
                    $filtered[$var] = $templateParam[$var];
                } elseif ($isTest) {
                    $filtered[$var] = $defaults[$var] ?? '测试';
                } else {
                    $filtered[$var] = $defaults[$var] ?? '';
                }
            }
            $templateParam = $filtered;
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
        $config = $this->config;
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
            $config = $this->config;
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
        $port = isset($parts['port']) ? (int) $parts['port'] : 0;
        $hostHeader = $host;
        if ($port > 0 && !(($scheme === 'https' && $port === 443) || ($scheme === 'http' && $port === 80))) {
            $hostHeader = $host . ':' . $port;
        }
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
            'host'                   => $hostHeader,
            'x-acs-action'           => $action,
            'x-acs-version'          => $version,
            'x-acs-date'             => gmdate('Y-m-d\TH:i:s\Z'),
            'x-acs-signature-nonce'  => bin2hex(random_bytes(16)),
            'x-acs-content-sha256'   => hash('sha256', ''),
        ];
        $authorization = $this->buildAuthorization('POST', '/', $headers, $query, $accessKeyId, $accessKeySecret);
        $headers['Authorization'] = $authorization;
        $queryString = $this->buildCanonicalQueryString($query);
        $url = $scheme . '://' . $hostHeader . '/' . ($queryString !== '' ? '?' . $queryString : '');
        $headerLines = [];
        foreach ($headers as $key => $value) {
            $headerLines[] = $key . ': ' . $value;
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => '',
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

    protected function extractTemplateVariables($content)
    {
        $content = (string) $content;
        $vars = [];
        if (preg_match_all('/\$\{(\w+)\}/', $content, $m)) {
            $vars = array_merge($vars, $m[1]);
        }
        if (preg_match_all('/@var\((\w+)\)/i', $content, $m)) {
            $vars = array_merge($vars, $m[1]);
        }
        return array_values(array_unique(array_filter($vars, function ($v) {
            return $v !== '';
        })));
    }

    protected function defaultTemplateParamValues()
    {
        return [
            'code' => '123456',
            'verify_code' => '123456',
            'captcha' => '123456',
            'account' => 'testuser',
            'username' => 'testuser',
            'system_website_name' => '伏笔云',
            'product_name' => '测试产品',
            'order_id' => '10001',
            'order_amount' => '10.00',
            'client_phone' => '13800138000',
            'client_password' => '******',
            'product_suspend_reason' => '到期',
            'renewal_first' => '3',
            'renewal_second' => '1',
            'send_time' => date('Y-m-d H:i:s'),
            'time' => date('Y-m-d H:i:s'),
        ];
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
