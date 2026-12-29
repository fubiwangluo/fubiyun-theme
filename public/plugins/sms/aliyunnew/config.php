<?php
/*
 * 阿里云短信接口配置
 * 使用 ACS3-HMAC-SHA256 签名，适用于阿里云新版 OpenAPI（RPC 风格）。
 */
return [
    'access_key_id' => [
        'title' => 'AccessKey ID',
        'type'  => 'text',
        'value' => '',
        'tip'   => 'RAM 用户或账号的 AccessKey ID',
    ],
    'access_key_secret' => [
        'title' => 'AccessKey Secret',
        'type'  => 'password',
        'value' => '',
        'tip'   => 'AccessKey Secret，仅在保存时提交，不会回显',
        'write_only' => 1,
    ],
    'sign' => [
        'title' => '国内短信签名',
        'type'  => 'text',
        'value' => '',
        'tip'   => '阿里云短信控制台已审核通过的签名，例如：伏笔云',
    ],
    'global_sign' => [
        'title' => '国际短信签名',
        'type'  => 'text',
        'value' => '',
        'tip'   => '可选；国际/港澳台短信签名，留空时使用国内短信签名',
    ],
    'template_code_map' => [
        'title' => '模板映射',
        'type'  => 'textarea',
        'value' => '',
        'tip'   => '可选。JSON 格式，把站内模板 ID 映射到阿里云 TemplateCode，例如 {"1":"SMS_123456"}。留空时直接使用短信模板 ID。',
    ],
    'endpoint' => [
        'title' => '接口地址',
        'type'  => 'text',
        'value' => 'https://dysmsapi.aliyuncs.com',
        'tip'   => '默认即可，一般不需要修改',
    ],
    'region_id' => [
        'title' => '地域',
        'type'  => 'text',
        'value' => 'cn-hangzhou',
        'tip'   => '默认 cn-hangzhou',
    ],
];
