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
    <div id="forget">
      <div class="fb-login">
        <!-- 3D 建筑背景插画 -->
        <svg class="fb-lg-art" viewBox="0 0 1200 900" fill="none" preserveAspectRatio="xMaxYMax slice">
          <defs>
            <linearGradient id="faWf" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#ffffff"/><stop offset="1" stop-color="#e7ecf3"/></linearGradient>
            <linearGradient id="faSf" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#eef1f6"/><stop offset="1" stop-color="#d8dfe9"/></linearGradient>
            <linearGradient id="faBf" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#8db9ff"/><stop offset=".5" stop-color="#388bff"/><stop offset="1" stop-color="#0f5ae0"/></linearGradient>
            <filter id="faGf" x="-80%" y="-80%" width="260%" height="260%"><feGaussianBlur stdDeviation="30" result="b"/><feMerge><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge></filter>
          </defs>
          <path d="M780 -50 L 1010 -50 L 1210 950 L 880 950 Z" fill="url(#faWf)"/>
          <path d="M1010 -50 L 1105 -50 L 1260 950 L 1210 950 Z" fill="url(#faSf)" opacity=".85"/>
          <path d="M600 470 L 1260 330 L 1260 430 L 600 590 Z" fill="url(#faWf)" opacity=".95"/>
          <path d="M600 590 L 1260 430 L 1260 470 L 600 640 Z" fill="url(#faSf)"/>
          <path d="M420 830 L 760 740 L 1100 830 L 760 920 Z" fill="url(#faWf)"/>
          <path d="M420 830 L 760 920 L 760 900 L 420 810 Z" fill="url(#faSf)"/>
          <path d="M1100 830 L 760 920 L 760 900 L 1100 810 Z" fill="#c9d3e0"/>
          <g class="fb-art-badge">
            <path d="M1122 470 l 34 -19 34 19 0 38 -34 19 -34 -19 z" fill="url(#faBf)" opacity=".92"/>
            <path d="M1138 486 c 6 -8 16 -8 20 0 c 8 -2 14 4 10 10 c 6 2 6 10 -2 11 l -26 0 c -8 -1 -10 -9 -4 -13 c -2 -6 2 -8 2 -8 z" fill="#fff"/>
          </g>
          <g filter="url(#faGf)" class="fb-art-cube">
            <path d="M700 690 L 760 658 L 820 690 L 760 722 Z" fill="#9cc5ff" opacity=".95"/>
            <path d="M700 690 L 760 722 L 760 800 L 700 768 Z" fill="url(#faBf)" opacity=".9"/>
            <path d="M820 690 L 760 722 L 760 800 L 820 768 Z" fill="#0f56d6" opacity=".92"/>
          </g>
          <g class="fb-art-cube2">
            <path d="M810 760 L 858 734 L 906 760 L 858 786 Z" fill="#b9d4ff" opacity=".9"/>
            <path d="M810 760 L 858 786 L 858 846 L 810 820 Z" fill="url(#faBf)" opacity=".8"/>
            <path d="M906 760 L 858 786 L 858 846 L 906 820 Z" fill="#1257cf" opacity=".85"/>
          </g>
        </svg>

        <!-- 顶栏 -->
        <header class="fb-lg-head">
          <a class="fb-lg-logo" href="/">
            <img v-if="commonData.auth_logo" :src="commonData.auth_logo" alt="" class="fb-lg-logo-img">
            <span>{{ commonData.website_name }}</span>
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

        <!-- 主区 -->
        <main class="fb-lg-main">
          <section class="fb-lg-card">
            <div class="login-text">
              <div class="login-text-title">忘记密码</div>
              <div class="login-text-regist">
                已有账户？<a @click="toLogin">立即登录</a>
              </div>
            </div>
            <div class="login-form">
              <div class="login-top">
                <div class="login-email" :class="isEmailOrPhone? 'active':null"
                  @click="isEmailOrPhone = true">电子邮箱
                </div>
                <div class="login-phone" :class="!isEmailOrPhone? 'active':null"
                  @click="isEmailOrPhone = false">手机号码
                </div>
              </div>
              <div class="form-main">
                <div class="form-item">
                  <el-input v-if="isEmailOrPhone" v-model="formData.email"
                    :placeholder="lang.login_email"></el-input>
                  <el-input v-else class="input-with-select select-input" v-model="formData.phone"
                    :placeholder="lang.login_phone">
                    <el-select filterable slot="prepend" v-model="formData.countryCode">
                      <el-option v-for="item in countryList" :key="item.name"
                        :value="item.phone_code" :label="'+' + item.phone_code">
                        +{{item.phone_code}} {{item.name_zh}}
                      </el-option>
                    </el-select>
                  </el-input>
                </div>
                <div class="form-item code-item">
                  <el-input v-show="isEmailOrPhone" v-model="formData.emailCode"
                    :placeholder="lang.email_code">
                  </el-input>
                  <count-down-button v-show="isEmailOrPhone" key="emailCodebtn" ref="emailCodebtn"
                    :loading="emailCodeLoading" @click.native="sendEmailCode" my-class="code-btn">
                  </count-down-button>
                  <el-input v-show="!isEmailOrPhone" v-model="formData.phoneCode"
                    :placeholder="lang.login_phone_code">
                  </el-input>
                  <count-down-button v-show="!isEmailOrPhone" key="phoneCodebtn" ref="phoneCodebtn"
                    :loading="phoneCodeLoading" @click.native="sendPhoneCode" my-class="code-btn">
                  </count-down-button>
                </div>
                <div class="form-item password-rule-form-item">
                  <el-input :placeholder="lang.tip1" v-model="formData.password" type="password"
                    @focus="passwordFocused = true" @blur="passwordFocused = false">
                  </el-input>
                  <div class="password-rule-popover" v-if="showStrongPasswordRule">
                    <div class="password-rule-title">{{passwordRuleTitle}}</div>
                    <div class="password-rule-item" :class="{'is-pass': item.passed}"
                      v-for="item in passwordRuleItems" :key="item.key">
                      <i :class="item.passed ? 'el-icon-success' : 'el-icon-circle-check'"></i>
                      <span>{{item.text}}</span>
                    </div>
                  </div>
                </div>
                <div class="form-item">
                  <el-input :placeholder="lang.tip2" v-model="formData.repassword"
                    type="password"></el-input>
                </div>
                <div class="form-item read-item">
                  <el-checkbox v-model="checked">
                    {{lang.login_read}}<a
                      @click="toService">{{lang.read_service}}</a>{{lang.read_and}}<a
                      @click="toPrivacy">{{lang.read_privacy}}</a>
                  </el-checkbox>
                </div>
                <div class="read-item" v-if="errorText.length !== 0">
                  <el-alert :title="errorText" type="error" show-icon :closable="false">
                  </el-alert>
                </div>
                <div class="form-item">
                  <el-button type="primary" class="login-btn"
                    @click="doResetPass">确认并登录</el-button>
                </div>
              </div>
            </div>
          </section>

          <!-- 右侧宣传区 -->
          <section class="fb-lg-promo">
            <h2>欢迎来到{{ commonData.website_name }}</h2>
            <p class="fb-lg-promo-desc">👉 通过注册邮箱或手机号即可快速找回账号密码</p>
            <a class="fb-lg-promo-btn" v-if="commonData.login_register_redirect_show"
              :href="commonData.login_register_redirect_url"
              :target="commonData.login_register_redirect_blank ? '_blank' : '_self'">
              {{commonData.login_register_redirect_text}}
            </a>
          </section>
        </main>

        <footer class="fb-lg-foot">
          <span v-if="commonData.icp_info">{{ commonData.icp_info }}</span>
          <span>Copyright © {{ new Date().getFullYear() }} {{ commonData.website_name }}</span>
        </footer>
      </div>

      <!-- 验证码 -->
      <captcha-dialog :is-show-captcha="isShowCaptcha" ref="captcha" captcha-id="forget-captcha"
        @get-captcha-data="getData" @captcha-cancel="captchaCancel"></captcha-dialog>
      <!-- 安全验证 -->
      <safe-confirm ref="safeRef" :is-login="true" :password.sync="client_operate_password"
        @confirm="hadelSafeConfirm">
      </safe-confirm>
    </div>
  </div>

  <!-- =======页面独有======= -->
  <script>(function () { function fbFixGroup() { document.querySelectorAll(".input-with-select").forEach(function (el) { el.style.setProperty("display", "flex", "important"); }); } window.addEventListener("load", fbFixGroup); new MutationObserver(fbFixGroup).observe(document.getElementById("forget"), { subtree: true, childList: true }); if (history.scrollRestoration !== undefined) { history.scrollRestoration = "manual"; } window.addEventListener("load", function () { window.scrollTo(0, 0); }); })();</script>
  <script src="/{$template_catalog}/template/{$themes}/components/countDownButton/countDownButton.js"></script>
  <script src="/{$template_catalog}/template/{$themes}/components/safeConfirm/safeConfirm.js"></script>
  <script src="/{$template_catalog}/template/{$themes}/js/common/jquery.mini.js"></script>
  <script src="/{$template_catalog}/template/{$themes}/js/common/crypto-js.min.js"></script>
  <script src="/{$template_catalog}/template/{$themes}/components/captchaDialog/captchaDialog.js"></script>
  <script src="/common/passwordStrength.js"></script>
  <script src="/{$template_catalog}/template/{$themes}/js/forget.js"></script>
  {include file="footer"}
