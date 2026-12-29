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
        'version'     => '1.1.0',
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

    protected function api()
    {
        require_once __DIR__ . '/AliyunApi.php';
        return new AliyunApi($this->getConfig() ?: []);
    }

    public function pullSign($params = [])
    {
        return $this->api()->pullSign($params);
    }

    public function listSigns($params = [])
    {
        return $this->api()->listSigns($params);
    }

    public function queryAliyunTemplates($params = [])
    {
        return $this->api()->queryAliyunTemplates($params);
    }

    public function querySendDetails($params = [])
    {
        return $this->api()->querySendDetails($params);
    }

    public function sendCnSms($params)
    {
        return $this->api()->sendCnSms($params);
    }

    public function sendGlobalSms($params)
    {
        return $this->api()->sendGlobalSms($params);
    }

    public function getCnTemplate($params)
    {
        return $this->api()->getCnTemplate($params);
    }

    public function getGlobalTemplate($params)
    {
        return $this->api()->getGlobalTemplate($params);
    }

    public function createCnTemplate($params)
    {
        return $this->api()->createCnTemplate($params);
    }

    public function createGlobalTemplate($params)
    {
        return $this->api()->createGlobalTemplate($params);
    }

    public function putCnTemplate($params)
    {
        return $this->api()->putCnTemplate($params);
    }

    public function putGlobalTemplate($params)
    {
        return $this->api()->putGlobalTemplate($params);
    }

    public function deleteCnTemplate($params)
    {
        return $this->api()->deleteCnTemplate($params);
    }

    public function deleteGlobalTemplate($params)
    {
        return $this->api()->deleteGlobalTemplate($params);
    }
}
