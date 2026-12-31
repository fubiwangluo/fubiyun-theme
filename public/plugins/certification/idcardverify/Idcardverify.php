<?php
namespace certification\idcardverify;

use app\common\lib\Plugin;

/**
 * 身份证二要素实名认证接口（VerifyIdcardv2）
 * 同步调用接口：POST cardNo + realName，按 x-date + HMAC-SHA1 生成 Authorization。
 */
class Idcardverify extends Plugin
{
    public $info = [
        'name'        => 'Idcardverify',
        'title'       => '身份证二要素实名认证',
        'description' => '使用云市场 VerifyIdcardv2 接口同步校验姓名与身份证号，支持个人实名认证',
        'status'      => 1,
        'author'      => 'Fubiyun',
        'version'     => '1.0.0',
        'help_url'    => '',
    ];

    public function install()
    {
        return true;
    }

    public function uninstall()
    {
        return true;
    }

    /**
     * 个人实名认证
     * @param array $certifi 实名资料 card_type/name/card/phone/company_name/company_organ_code/special
     * @return array|string
     */
    public function IdcardverifyPerson($certifi)
    {
        $special = !empty($certifi['special']);
        $clientId = $special ? 0 : (int) get_client_id();
        $cardType = isset($certifi['card_type']) ? (int) $certifi['card_type'] : 1;

        if ($cardType !== 1) {
            $message = '当前实名接口仅支持中国大陆居民身份证';
            if ($special) {
                return [];
            }
            $this->savePersonResult($clientId, 2, $message, '', '');
            return $this->renderResult(false, $message);
        }

        $name = trim((string) ($certifi['name'] ?? ''));
        $card = strtoupper(trim((string) ($certifi['card'] ?? '')));
        if ($name === '' || $card === '') {
            $message = '姓名或身份证号码不能为空';
            if ($special) {
                return [];
            }
            $this->savePersonResult($clientId, 2, $message, '', '');
            return $this->renderResult(false, $message);
        }

        $result = $this->verify($name, $card);

        if ($special) {
            if (empty($result['success'])) {
                return [];
            }
            return [
                'certify_id' => $result['certify_id'],
                'url'        => '',
            ];
        }

        $status = !empty($result['success']) ? 1 : 2;
        $message = !empty($result['success']) ? '' : (string) ($result['message'] ?? '实名认证未通过');
        $this->savePersonResult($clientId, $status, $message, $result['certify_id'] ?? '', $result['notes'] ?? '');

        return $this->renderResult(!empty($result['success']), $message);
    }

    /**
     * 判断认证凭据状态（用于特殊验证场景）
     * 同步接口在创建时已返回结果，仅通过时才会下发 idcardv_ 凭据。
     */
    public function IdcardverifyStatus($certify)
    {
        $certifyId = (string) ($certify['certify_id'] ?? '');
        return ['code' => strpos($certifyId, 'idcardv_') === 0 ? 1 : 2];
    }

    /**
     * 自定义字段（本接口无需额外字段）
     */
    public function IdcardverifyCollectionInfo($type)
    {
        return [];
    }

    /**
     * 调用实名认证接口
     */
    protected function verify($name, $card)
    {
        $config = $this->getConfig();
        if (!is_array($config)) {
            $config = [];
        }

        $secretId = trim((string) ($config['secret_id'] ?? ''));
        $secretKey = trim((string) ($config['secret_key'] ?? ''));
        $url = trim((string) ($config['verify_url'] ?? ''));
        if ($url === '') {
            $url = 'https://ap-beijing.cloudmarket-apigw.com/service-18c38npd/idcard/VerifyIdcardv2';
        }

        if ($secretId === '' || $secretKey === '') {
            return $this->fail('实名认证接口未配置 API ID 或 API 密钥');
        }

        $body = http_build_query([
            'cardNo'   => $card,
            'realName' => $name,
        ]);

        // 云市场网关偶发连接超时，最多重试 3 次；强制 IPv4 避免 IPv6 解析卡顿，每次重新生成签名
        $response = false;
        $curlError = '';
        $httpCode = 0;
        $attempts = 3;
        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            $datetime = gmdate('D, d M Y H:i:s T');
            $signStr = sprintf('x-date: %s', $datetime);
            $signature = base64_encode(hash_hmac('sha1', $signStr, $secretKey, true));
            $authorization = json_encode([
                'id'        => $secretId,
                'x-date'    => $datetime,
                'signature' => $signature,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $body,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 6,
                CURLOPT_TIMEOUT        => 15,
                CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/x-www-form-urlencoded',
                    'Accept: application/json',
                    'Authorization: ' . $authorization,
                ],
            ]);
            $response = curl_exec($ch);
            $curlError = curl_error($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($response !== false && $httpCode >= 200 && $httpCode < 300) {
                break;
            }
        }

        $time = date('Y-m-d H:i:s');
        $notesHead = "实名认证方式:{$this->info['title']};\r\n接口请求时间:{$time};\r\n";

        if ($response === false) {
            return $this->fail('实名认证接口请求失败：' . ($curlError ?: '网络异常'), $notesHead);
        }
        if ($httpCode < 200 || $httpCode >= 300) {
            return $this->fail('实名认证接口请求失败（HTTP ' . $httpCode . '）', $notesHead);
        }

        $json = json_decode((string) $response, true);
        // 云市场网关可能返回被 JSON 二次编码的字符串，需要再解一次
        if (is_string($json)) {
            $decoded = json_decode($json, true);
            if (is_array($decoded)) {
                $json = $decoded;
            }
        }
        if (!is_array($json)) {
            return $this->fail('实名认证接口返回数据格式异常', $notesHead);
        }

        $errorCode = $json['error_code'] ?? ($json['errorCode'] ?? null);
        $errorMessage = (string) ($json['error_message'] ?? ($json['errorMessage'] ?? ($json['message'] ?? '')));
        $notes = $notesHead . "接口返回: error_code={$errorCode}";
        if ($errorMessage !== '') {
            $notes .= "; error_message={$errorMessage}";
        }
        $notes .= ";\r\n";

        if ($errorCode === null || (!is_numeric($errorCode) || (int) $errorCode !== 0)) {
            if ((string) $errorCode === '206501') {
                $message = '身份证库无此记录，请确认姓名与身份证号码是否一致';
            } elseif ($errorMessage !== '') {
                $message = '实名认证失败：' . $errorMessage;
            } else {
                $message = '实名认证接口返回错误（错误码 ' . (string) $errorCode . '）';
            }
            return $this->fail($message, $notes);
        }

        $result = $json['result'] ?? [];
        if (is_string($result)) {
            $decoded = json_decode($result, true);
            $result = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($result)) {
            $result = [];
        }

        $isok = $result['isok'] ?? ($result['isOk'] ?? ($result['is_ok'] ?? false));
        $passed = ($isok === true || $isok === 1 || in_array(strtolower((string) $isok), ['1', 'true', 'yes', 'ok'], true));

        if ($passed) {
            $certifyId = $this->makeCertifyId();
            $notes .= "认证结果: isok=true;\r\n认证凭据:{$certifyId};\r\n";
            return [
                'success'    => true,
                'message'    => '',
                'certify_id' => $certifyId,
                'notes'      => $notes,
            ];
        }

        $reason = '';
        $reasonCandidates = [
            $json['reason'] ?? '', $json['error_message'] ?? '', $json['message'] ?? '',
            $result['reason'] ?? '', $result['message'] ?? '', $result['msg'] ?? '', $result['info'] ?? '', $result['description'] ?? '',
        ];
        foreach ($reasonCandidates as $candidate) {
            if (is_scalar($candidate) && trim((string) $candidate) !== '') {
                $reason = trim((string) $candidate);
                break;
            }
        }
        if ($reason === '') {
            $reason = '姓名与身份证号码不一致';
        }
        $notes .= "认证结果: isok=false; 原因:{$reason};\r\n";
        return $this->fail($reason, $notes);
    }

    protected function fail($message, $notes = '')
    {
        return [
            'success'    => false,
            'message'    => $message,
            'certify_id' => '',
            'notes'      => $notes,
        ];
    }

    protected function makeCertifyId()
    {
        try {
            $random = bin2hex(random_bytes(4));
        } catch (\Throwable $e) {
            $random = substr(md5(uniqid('', true)), 0, 8);
        }
        return 'idcardv_' . date('YmdHis') . '_' . $random;
    }

    protected function savePersonResult($clientId, $status, $message, $certifyId = '', $notes = '')
    {
        if ($clientId <= 0) {
            return;
        }
        if (function_exists('mb_substr')) {
            $message = mb_substr($message, 0, 200, 'UTF-8');
        } else {
            $message = substr($message, 0, 200);
        }
        try {
            hook('update_certification_person', [
                'client_id'  => $clientId,
                'status'     => $status,
                'auth_fail'  => $message,
                'certify_id' => $certifyId,
                'notes'      => $notes,
                'refresh'    => 1,
            ]);
        } catch (\Throwable $e) {
            // 实名状态更新失败不阻塞页面返回
        }
    }

    protected function renderResult($success, $message = '')
    {
        if ($success) {
            $title = '实名认证通过';
            $desc = '您的姓名与身份证号码已验证一致，正在跳转认证结果页面...';
            $color = '#16a34a';
            $bg = '#f0fdf4';
            $border = '#bbf7d0';
        } else {
            $title = '实名认证未通过';
            $desc = $message !== '' ? $message : '实名认证未通过，请核对姓名与身份证号码后重试';
            $color = '#dc2626';
            $bg = '#fef2f2';
            $border = '#fecaca';
        }
        $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
        $safeDesc = htmlspecialchars($desc, ENT_QUOTES, 'UTF-8');
        return "<div style=\"padding:36px 24px;text-align:center;background:{$bg};border:1px solid {$border};border-radius:10px;margin:20px 0;\">"
            . "<div style=\"font-size:20px;font-weight:600;color:{$color};margin-bottom:10px;\">{$safeTitle}</div>"
            . "<div style=\"font-size:14px;color:#4b5563;line-height:1.7;\">{$safeDesc}</div>"
            . "</div>"
            . "<script>window.isCodeFinshed = true;</script>";
    }
}
