<?php
/*
 * 身份证二要素实名认证接口配置
 * 接口：VerifyIdcardv2（POST 表单 cardNo + realName，Authorization 使用 x-date + HMAC-SHA1 签名）
 */
return [
    'module_name' => [
        'title' => '名称',
        'type'  => 'text',
        'value' => '身份证二要素实名认证',
        'tip'   => '实名认证接口显示名称',
        'size'  => 200,
    ],
    'secret_id' => [
        'title' => 'API ID',
        'type'  => 'text',
        'value' => '',
        'tip'   => '云市场接口的 id，用于生成 Authorization 请求头',
        'size'  => 200,
    ],
    'secret_key' => [
        'title' => 'API 密钥',
        'type'  => 'password',
        'value' => '',
        'tip'   => '云市场接口的密钥，仅用于本地 HMAC-SHA1 签名，不会回显',
        'write_only' => 1,
    ],
    'verify_url' => [
        'title' => '接口地址',
        'type'  => 'text',
        'value' => 'https://ap-beijing.cloudmarket-apigw.com/service-18c38npd/idcard/VerifyIdcardv2',
        'tip'   => '实名认证接口地址，一般不需要修改',
        'size'  => 200,
    ],
    'free' => [
        'title' => '免费认证次数',
        'type'  => 'text',
        'value' => 0,
        'tip'   => '免费认证次数，默认 0',
    ],
    'amount' => [
        'title' => '认证手续费',
        'type'  => 'text',
        'value' => 0,
        'tip'   => '超过免费认证次数后每次需支付的金额，默认 0',
    ],
];
