{include file="header"}
<link rel="stylesheet" href="/{$template_catalog}/template/{$themes}/css/login.css?v={:time()}" />
<style>
  [v-cloak] {
    display: none !important;
  }
</style>
</head>

<body>
  <div id="mainLoading">
    <div class="ddr ddr1"></div>
    <div class="ddr ddr2"></div>
    <div class="ddr ddr3"></div>
    <div class="ddr ddr4"></div>
    <div class="ddr ddr5"></div>
  </div>

  <div class="template">
    <div id="login" v-cloak>
      <div class="fb-login">
        <!-- 3D 建筑背景插画 -->
        <svg class="fb-lg-art" viewBox="0 0 1200 900" fill="none" preserveAspectRatio="xMaxYMax slice">
          <defs>
            <linearGradient id="faW" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#ffffff"/><stop offset="1" stop-color="#e7ecf3"/></linearGradient>
            <linearGradient id="faS" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#eef1f6"/><stop offset="1" stop-color="#d8dfe9"/></linearGradient>
            <linearGradient id="faB" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#8db9ff"/><stop offset=".5" stop-color="#388bff"/><stop offset="1" stop-color="#0f5ae0"/></linearGradient>
            <filter id="faG" x="-80%" y="-80%" width="260%" height="260%"><feGaussianBlur stdDeviation="30" result="b"/><feMerge><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge></filter>
          </defs>
          <!-- 右侧巨型斜柱 -->
          <path d="M780 -50 L 1010 -50 L 1210 950 L 880 950 Z" fill="url(#faW)"/>
          <path d="M1010 -50 L 1105 -50 L 1260 950 L 1210 950 Z" fill="url(#faS)" opacity=".85"/>
          <!-- 中部横梁 -->
          <path d="M600 470 L 1260 330 L 1260 430 L 600 590 Z" fill="url(#faW)" opacity=".95"/>
          <path d="M600 590 L 1260 430 L 1260 470 L 600 640 Z" fill="url(#faS)"/>
          <!-- 底部平台（层叠板块） -->
          <path d="M420 830 L 760 740 L 1100 830 L 760 920 Z" fill="url(#faW)"/>
          <path d="M420 830 L 760 920 L 760 900 L 420 810 Z" fill="url(#faS)"/>
          <path d="M1100 830 L 760 920 L 760 900 L 1100 810 Z" fill="#c9d3e0"/>
          <!-- 悬浮蓝色六边形徽标 -->
          <g class="fb-art-badge">
            <path d="M1122 470 l 34 -19 34 19 0 38 -34 19 -34 -19 z" fill="url(#faB)" opacity=".92"/>
            <path d="M1138 486 c 6 -8 16 -8 20 0 c 8 -2 14 4 10 10 c 6 2 6 10 -2 11 l -26 0 c -8 -1 -10 -9 -4 -13 c -2 -6 2 -8 2 -8 z" fill="#fff"/>
          </g>
          <!-- 发光玻璃立方体组 -->
          <g filter="url(#faG)" class="fb-art-cube">
            <path d="M700 690 L 760 658 L 820 690 L 760 722 Z" fill="#9cc5ff" opacity=".95"/>
            <path d="M700 690 L 760 722 L 760 800 L 700 768 Z" fill="url(#faB)" opacity=".9"/>
            <path d="M820 690 L 760 722 L 760 800 L 820 768 Z" fill="#0f56d6" opacity=".92"/>
          </g>
          <g class="fb-art-cube2">
            <path d="M810 760 L 858 734 L 906 760 L 858 786 Z" fill="#b9d4ff" opacity=".9"/>
            <path d="M810 760 L 858 786 L 858 846 L 810 820 Z" fill="url(#faB)" opacity=".8"/>
            <path d="M906 760 L 858 786 L 858 846 L 906 820 Z" fill="#1257cf" opacity=".85"/>
          </g>
          <g class="fb-art-cube3">
            <path d="M640 780 L 676 760 L 712 780 L 676 800 Z" fill="#c7dcff" opacity=".85"/>
            <path d="M640 780 L 676 800 L 676 840 L 640 820 Z" fill="url(#faB)" opacity=".7"/>
            <path d="M712 780 L 676 800 L 676 840 L 712 820 Z" fill="#1a63e8" opacity=".75"/>
          </g>
        </svg>

        <!-- 顶栏 -->
        <header class="fb-lg-head">
          <a class="fb-lg-logo" href="/">
            <img v-if="commonData.auth_logo" :src="commonData.auth_logo" alt="" class="fb-lg-logo-img">
          </a>
          <div class="fb-lg-right">
            <div class="lang-box">
              <span v-for="item in commonData.lang_list" :key="item.display_lang"
                :class="{active: item.display_lang == seletcLang}" @click="changeLang(item.display_lang)">
                {{item.display_name}}
              </span>
            </div>
          </div>
        </header>

        <!-- 主区：左卡片 + 右宣传 -->
        <main class="fb-lg-main">
          <section class="fb-lg-card">
          <div class="qr-code" @click="handleQrCode" v-if="isShowWxScanLogin">
                    <template v-if="!isShowQrCode">
                      <svg t="1745561758296" class="login-icon" viewBox="0 0 1024 1024" version="1.1"
                        xmlns="http://www.w3.org/2000/svg" p-id="11650" width="44" height="44">
                        <path d="M92.16 92.16h276.48v275.626667h-0.853333L460.8 460.8V0H0l92.16 92.16z" p-id="11651"
                          fill="var(--color-primary)"></path>
                        <path
                          d="M294.4 166.4H166.4l128 128zM1024 0H563.2v460.8h460.8V0z m-92.16 367.786667h-276.48V92.16h276.48v275.626667z"
                          p-id="11652" fill="var(--color-primary)"></path>
                        <path
                          d="M729.6 166.4h128v128h-128zM1024 1024v-88.746667h-88.746667L1024 1024zM834.986667 756.053333v-100.266666H942.933333V563.2h-183.893333v96.853333h-98.986667l96 96zM655.36 563.2H563.2l92.16 92.16z"
                          p-id="11653" fill="var(--color-primary)"></path>
                        <path
                          d="M1024 834.133333v-178.346666h-81.066667v100.266666h-107.946666v78.933334l79.786666 79.786666v-80.64z"
                          p-id="11654" fill="var(--color-primary)"></path>
                      </svg>
                    </template>
                    <template v-if="isShowQrCode">
                      <svg t="1745563177451" class="icon" viewBox="0 0 1141 1024" version="1.1"
                        xmlns="http://www.w3.org/2000/svg" p-id="15106" width="44" height="44">
                        <path
                          d="M850.148514 1023.73048L569.750004 745.642967h504.595118V66.004155H66.909883v181.100683L0 180.808954V62.493161c0-16.617971 6.669988-32.474943 18.519968-44.235923A63.19489 63.19489 0 0 1 63.13689 0.00027h1014.748226c16.763971 0 32.767943 6.494989 44.616922 18.256968 11.848979 11.731979 18.519968 27.617952 18.519967 44.235923V749.38896c0 34.52394-28.37995 62.492891-63.136889 62.492891h-280.779509v118.373793h154.12573a47.249917 47.249917 0 0 1 41.456928 23.229959c8.572985 14.628974 8.572985 32.621943 0 47.249918s-24.458957 23.493959-41.456928 23.259959H850.148514v-0.264z"
                          fill="var(--color-primary)" p-id="15107"></path>
                        <path d="M455.559204 672.764094l-280.017511-304.769467V175.541963h760.68067v497.369131H455.560204z"
                          fill="var(--color-primary)" p-id="15108"></path>
                      </svg>
                    </template>
                  </div>
            <span class="fb-lg-forget" @click="toForget">忘记密码?</span>
            <div class="login-text">
              <div class="login-text-title">{{ lang.login }}</div>
              <div class="login-text-regist" v-if="commonData.register_email == 1 || commonData.register_phone == 1">
                没有账户？
                <a @click="toRegist">立即注册</a><a class="fb-m-forget" @click="toForget">忘记密码?</a>
              </div>
            </div>

            <div class="login-form" v-show="isLoadingFinish">
              <div class="login-top" v-if="!isShowQrCode && (isShowEmailType || isShowPhoneType)">
                <div v-if="isShowEmailType" class="login-email" :class="isEmailOrPhone ? 'active' : null"
                  @click="selectAccountType(true)">
                  邮箱登录
                </div>
                <div v-if="isShowPhoneType" class="login-phone" :class="!isEmailOrPhone ? 'active' : null"
                  @click="selectAccountType(false)">
                  手机登录
                </div>
              </div>
              <div class="form-main">
                <template v-if="!isShowQrCode">
                  <div class="form-item">
                    <el-input v-if="isEmailOrPhone" v-model="formData.email"
                      :placeholder="lang.login_placeholder_pre + lang.login_email">
                    </el-input>
                    <el-input v-else class="input-with-select select-input" v-model="formData.phone"
                      :placeholder="lang.login_placeholder_pre + lang.login_phone">
                      <el-select filterable slot="prepend" v-model="formData.countryCode">
                        <el-option v-for="item in countryList" :key="item.name" :value="item.phone_code"
                          :label="'+' + item.phone_code">
                          +{{item.phone_code}} {{item.name_zh}}
                        </el-option>
                      </el-select>
                    </el-input>
                  </div>
                  <div v-if="isShowPassLogin" class="form-item">
                    <el-input :placeholder="lang.login_pass" v-model="formData.password" type="password"></el-input>
                  </div>
                  <div v-if="isShowCodeLogin" class="form-item code-item">
                    <el-input v-if="isEmailOrPhone" v-model="formData.emailCode" :placeholder="lang.email_code"></el-input>
                    <el-input v-else v-model="formData.phoneCode" :placeholder="lang.login_phone_code"></el-input>
                    <count-down-button v-if="isEmailOrPhone" ref="emailCodebtn" @click.native="sendEmailCode"
                      my-class="code-btn" :loading="emailCodeLoading">
                    </count-down-button>
                    <count-down-button v-else ref="phoneCodebtn" @click.native="sendPhoneCode" my-class="code-btn"
                      :loading="phoneCodeLoading">
                    </count-down-button>
                  </div>
                  <div v-if="isShowChangeTpyeBtn" class="form-item" style="text-align:right;margin-top:-4px;">
                    <a href="javascript:;" @click.prevent="changeLoginType">
                      {{ isPassOrCode ? lang.login_code_login : lang.login_pass_login }}
                    </a>
                  </div>
                </template>
                <template v-if="isShowQrCode">
                  <div class="qr-box" v-if="!isShowWxSelectAccount">
                    <div class="qr-box-img" v-loading="qrLoading">
                      <img @click="handelRefreshQrCode" v-if="qrCodeData.img_url" :src="qrCodeData.img_url" alt="">
                      <div class="qr-expire-time" v-if="qrCodeData.is_refresh" @click="getQrcode">
                        <i class="el-icon-refresh-right"></i>
                        <span>{{lang.login_text12 }}</span>
                      </div>
                    </div>
                    <div class="qr-box-tips">{{ lang.login_text11 }}</div>
                  </div>
                  <div class="qr-box-select-account" v-if="isShowWxSelectAccount">
                    <div class="qr-box-back" @click="handelBackQr">
                      <i class="el-icon-back"></i>
                      {{lang.status_text2}}
                    </div>
                    <div class="qr-box-select-account-title">
                      {{ lang.login_text13 }}
                    </div>
                    <el-radio-group v-model="selectClient" style="display: inline-flex;flex-wrap: wrap;row-gap: 15px;">
                      <el-radio :disabled="item.status !== 1" v-for="item in clientList" :key="item.id"
                        :label="item.id">
                        {{item.username}}
                      </el-radio>
                    </el-radio-group>
                    <el-button type="primary" style="width: 100%;" :loading="selectClientLoading" class="login-btn"
                      @click="handleSelectClientLogin">{{ lang.login_text14 }}
                    </el-button>
                  </div>
                </template>
                <div class="form-item rember-item" v-show="!isShowQrCode">
                  <el-checkbox v-model="checked"></el-checkbox>
                  <span class="read-text" @click="checked = !checked"> {{ lang.login_read}}
                    <a @click="goHelpUrl('terms_service_url')">{{lang.read_service}}</a>
                    {{ lang.read_and}}<a @click="goHelpUrl('terms_privacy_url')">{{ lang.read_privacy}}</a>
                  </span>
                </div>
                <div class="read-item" v-if="errorText.length !== 0 && !isShowQrCode">
                  <el-alert :title="errorText" type="error" show-icon :closable="false"></el-alert>
                </div>
                <div class="form-item" v-if="!isShowQrCode">
                  <el-button type="primary" :loading="loginLoading" class="login-btn" @click="doLogin">{{ lang.login }}
                  </el-button>
                </div>
                <template v-if="commonData.oauth && commonData.oauth?.length > 0">
                  <div class="form-item line-item">
                    <el-divider><span class="text">or</span></el-divider>
                  </div>
                  <div class="form-item login-type">
                    <div class="oauth-item" v-for="(item,index) in commonData.oauth" :key="index"
                      @click="oauthLogin(item)">
                      <img :src="item.img" alt="" class="oauth-img" />
                    </div>
                  </div>
                </template>
              </div>
            </div>
          </section>

          <!-- 右侧宣传区 -->
          <section class="fb-lg-promo">
            <h2>{{ lang.login_welcome }}{{ commonData.website_name }}</h2>
            <p class="fb-lg-promo-line"></p>
            <p class="fb-lg-promo-desc">专业云计算服务 · 弹性伸缩 · 安全可靠 · 7×24 小时技术保障</p>
            <a class="fb-lg-promo-btn" v-if="commonData.login_register_redirect_show"
              :href="commonData.login_register_redirect_url"
              :target="commonData.login_register_redirect_blank ? '_blank' : '_self'">
              {{commonData.login_register_redirect_text}}
            </a>
          </section>
        </main>

        <!-- 底部备案 -->
        <footer class="fb-lg-foot">
          <span v-if="commonData.icp_info">{{ commonData.icp_info }}</span>
          <span>Copyright © {{ new Date().getFullYear() }} {{ commonData.website_name }}</span>
        </footer>

        <div class="qr-code" @click="handleQrCode" v-if="isShowWxScanLogin">
          <template v-if="!isShowQrCode">
            <svg t="1745561758296" class="login-icon" viewBox="0 0 1024 1024" version="1.1"
              xmlns="http://www.w3.org/2000/svg" p-id="11650" width="44" height="44">
              <path d="M92.16 92.16h276.48v275.626667h-0.853333L460.8 460.8V0H0l92.16 92.16z" p-id="11651"
                fill="var(--color-primary)"></path>
              <path
                d="M294.4 166.4H166.4l128 128zM1024 0H563.2v460.8h460.8V0z m-92.16 367.786667h-276.48V92.16h276.48v275.626667z"
                p-id="11652" fill="var(--color-primary)"></path>
              <path
                d="M729.6 166.4h128v128h-128zM1024 1024v-88.746667h-88.746667L1024 1024zM834.986667 756.053333v-100.266666H942.933333V563.2h-183.893333v96.853333h-98.986667l96 96zM655.36 563.2H563.2l92.16 92.16z"
                p-id="11653" fill="var(--color-primary)"></path>
              <path
                d="M1024 834.133333v-178.346666h-81.066667v100.266666h-107.946666v78.933334l79.786666 79.786666v-80.64z"
                p-id="11654" fill="var(--color-primary)"></path>
            </svg>
          </template>
          <template v-if="isShowQrCode">
            <svg t="1745563177451" class="icon" viewBox="0 0 1141 1024" version="1.1"
              xmlns="http://www.w3.org/2000/svg" p-id="15106" width="44" height="44">
              <path
                d="M850.148514 1023.73048L569.750004 745.642967h504.595118V66.004155H66.909883v181.100683L0 180.808954V62.493161c0-16.617971 6.669988-32.474943 18.519968-44.235923A63.19489 63.19489 0 0 1 63.13689 0.00027h1014.748226c16.763971 0 32.767943 6.494989 44.616922 18.256968 11.848979 11.731979 18.519968 27.617952 18.519967 44.235923V749.38896c0 34.52394-28.37995 62.492891-63.136889 62.492891h-280.779509v118.373793h154.12573a47.249917 47.249917 0 0 1 41.456928 23.229959c8.572985 14.628974 8.572985 32.621943 0 47.249918s-24.458957 23.493959-41.456928 23.259959H850.148514v-0.264z"
                fill="var(--color-primary)" p-id="15107"></path>
              <path d="M455.559204 672.764094l-280.017511-304.769467V175.541963h760.68067v497.369131H455.560204z"
                fill="var(--color-primary)" p-id="15108"></path>
            </svg>
          </template>
        </div>
      </div>
      <!-- 安全验证 -->
      <security-verification ref="securityRef" @confirm="hadelSecurityConfirm"
        action-type="exception_login"></security-verification>
      <!-- 验证码 -->
      <captcha-dialog :is-show-captcha="isShowCaptcha" captcha-id="login-captcha" @get-captcha-data="getData"
        @captcha-cancel="captchaCancel" ref="captcha">
      </captcha-dialog>


    </div>
  </div>
  <!-- =======页面独有======= -->
  <script src="/{$template_catalog}/template/{$themes}/components/captchaDialog/captchaDialog.js"></script>
  <script src="/{$template_catalog}/template/{$themes}/components/countDownButton/countDownButton.js"></script>
  <script
    src="/{$template_catalog}/template/{$themes}/components/securityVerification/securityVerification.js"></script>
  <script src="/{$template_catalog}/template/{$themes}/js/common/crypto-js.min.js"></script>
  <script src="/{$template_catalog}/template/{$themes}/js/common/jquery.mini.js"></script>
  <script>
  (function () {
    function fbFixGroup() {
      document.querySelectorAll('.input-with-select').forEach(function (el) { el.style.setProperty('display', 'flex', 'important'); });
    }
    fbFixGroup();
    window.addEventListener('load', function () {
      fbFixGroup();
    });
    new MutationObserver(fbFixGroup).observe(document.getElementById('login'), { subtree: true, childList: true });
    if (history.scrollRestoration !== undefined) { history.scrollRestoration = 'manual'; }
    window.addEventListener('load', function () { window.scrollTo(0, 0); });
  })();
</script>
  <script>if (history.scrollRestoration !== undefined) { history.scrollRestoration = "manual"; } window.addEventListener("load", function () { window.scrollTo(0, 0); });</script>
  <script src="/{$template_catalog}/template/{$themes}/js/login.js?v=20261220v1"></script>
  {include file="footer"}
