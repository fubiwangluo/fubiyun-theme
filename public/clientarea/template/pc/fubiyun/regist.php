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
    <div id="regist">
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
              <div class="login-text-title">新用户注册</div>
              <div class="login-text-regist">
                已有账户？<a @click="toLogin">立即登录</a>
              </div>
            </div>
            <div class="login-form">
              <div class="login-top">
                <div v-if="commonData.register_email == 1" class="login-email" :class="isEmailOrPhone? 'active':null"
                  @click="changeType(true)">
                  {{ lang.login_email }}
                </div>
                <div v-if="commonData.register_phone == 1" class="login-phone" :class="!isEmailOrPhone? 'active':null"
                  @click="changeType(false)">
                  {{ lang.login_phone }}
                </div>
              </div>
              <div class="form-main" v-if="commonData.register_email == 1 || commonData.register_phone == 1">
                <div class="form-item">
                  <input type="password" class="empty-input">
                  <el-input v-if="isEmailOrPhone" v-model="formData.email" :placeholder="lang.login_email"></el-input>
                  <el-input v-else class="input-with-select select-input" v-model="formData.phone"
                    :placeholder="lang.login_phone">
                    <el-select filterable slot="prepend" v-model="formData.countryCode">
                      <el-option v-for="item in countryList" :key="item.name" :value="item.phone_code"
                        :label="'+' + item.phone_code">
                        +{{item.phone_code}} {{item.name_zh}}
                      </el-option>
                    </el-select>

                  </el-input>
                </div>
                <template v-if="commonData.code_client_phone_register == 1 && !isEmailOrPhone">
                  <div class="form-item code-item" v-if="!(commonData.code_client_email_register==0 && isEmailOrPhone)">
                    <el-input v-if="!isEmailOrPhone" v-model="formData.phoneCode" :placeholder="lang.login_phone_code">
                    </el-input>
                    <count-down-button ref="phoneCodebtn" @click.native="sendPhoneCode" v-if="!isEmailOrPhone"
                      :loading="phoneCodeLoading" my-class="code-btn">
                    </count-down-button>
                  </div>
                </template>
                <template v-if="commonData.code_client_email_register == 1 && isEmailOrPhone">
                  <div class="form-item code-item">
                    <el-input v-if="isEmailOrPhone" v-model="formData.emailCode" :placeholder="lang.email_code">
                    </el-input>
                    <count-down-button ref="emailCodebtn" @click.native="sendEmailCode" v-if="isEmailOrPhone"
                      my-class="code-btn" :loading="emailCodeLoading"></count-down-button>
                  </div>
                </template>

                <div class="form-item password-form-item">
                  <el-input :placeholder="lang.tip1" v-model="formData.password" type="password"
                    @focus="passwordFocused = true" @blur="passwordFocused = false">
                  </el-input>
                  <div class="password-rule-popover" v-if="showStrongPasswordRule">
                    <div class="password-rule-title">{{passwordRuleTitle}}</div>
                    <div class="password-rule-item" :class="{'is-pass': item.passed}" v-for="item in passwordRuleItems"
                      :key="item.key">
                      <i :class="item.passed ? 'el-icon-success' : 'el-icon-circle-check'"></i>
                      <span>{{item.text}}</span>
                    </div>
                  </div>
                </div>
                <div class="form-item">
                  <el-input :placeholder="lang.tip2" v-model="formData.repassword" type="password"></el-input>
                </div>

                <el-form :model="ruleForm" ref="ruleForm" :rules="rules" label-position="top" class="custom-form"
                  v-plugin="'ClientCustomField'">
                  <el-form-item :prop="item.id + ''" :label="item.name" v-for="item in customFieldList" :key="item.id">
                    <el-select v-model="ruleForm[item.id]" :placeholder="item.description"
                      v-if="item.type === 'dropdown'">
                      <el-option :label="items" :value="items" v-for="(items,indexs) in item.options"
                        :key="indexs"></el-option>
                    </el-select>
                    <el-checkbox true-label="1" false-label="0" :label="item.name" v-model="ruleForm[item.id]"
                      v-else-if="item.type === 'tickbox'">
                      {{item.description}}
                    </el-checkbox>
                    <el-input :placeholder="item.description" v-model="ruleForm[item.id]"
                      v-else-if="item.type === 'dropdown_text'">
                      <el-select v-model="item.select_select" slot="prepend" style="width: 1.3rem;">
                        <el-option :label="items" :value="items" v-for="(items,indexs) in item.options"
                          :key="indexs"></el-option>
                      </el-select>
                    </el-input>
                    <el-input type="textarea" v-model="ruleForm[item.id]" v-else-if="item.type === 'textarea'"
                      :placeholder="item.description">
                    </el-input>
                    <el-input v-model="ruleForm[item.id]" :placeholder="item.description" v-else></el-input>
                  </el-form-item>
                </el-form>


                <div class="form-item read-item">
                  <el-checkbox v-model="checked" class="check-div">
                  </el-checkbox>
                  <span class="read-text" @click="checked = !checked">
                    {{ lang.tip3
                    }}<a @click="goHelpUrl('terms_service_url')">{{
                      lang.read_service
                    }}</a>{{ lang.read_and
                    }}<a @click="goHelpUrl('terms_privacy_url')">{{
                      lang.read_privacy
                    }}</a>
                  </span>
                </div>
                <template v-if="showSale">
                  <div class="form-item read-item">
                    <el-checkbox v-model="checked1">{{lang.tip4}}</el-checkbox>
                  </div>
                  <template v-if="checked1">
                    <div class="read-item">
                      <el-input :placeholder="lang.tip5" v-model="customfield.sale_number"
                        v-if="register_select_sale == 0">
                      </el-input>
                      <el-select v-model="customfield.sale_number" filterable v-else style="width: 100%;">
                        <el-option :label="item.name" :value="item.sale_number" v-for="(item,index) in salesList"
                          :key="item.sale_number">
                        </el-option>
                      </el-select>
                    </div>
                  </template>
                </template>
                <div class="read-item" v-if="errorText.length !== 0">
                  <el-alert :title="errorText" type="error" show-icon :closable="false">
                  </el-alert>
                </div>
                <div class="form-item">
                  <el-button type="primary" class="login-btn" @click="doRegist">确认并登录</el-button>
                </div>
              </div>
            </div>
          </section>

          <!-- 右侧宣传区 -->
          <section class="fb-lg-promo">
            <h2>{{ lang.login_welcome }}{{ commonData.website_name }}</h2>
            <p class="fb-lg-promo-line"></p>
            <p class="fb-lg-promo-desc">👉 专业云计算服务，注册即享新人专属礼包</p>
            <a class="fb-lg-promo-btn" v-if="commonData.login_register_redirect_show"
              :href="commonData.login_register_redirect_url"
              :target="commonData.login_register_redirect_blank ? '_blank' : '_self'">
              {{commonData.login_register_redirect_text}}
            </a>
          </section>
        </main>

        <footer class="fb-lg-foot">
          <span>Copyright © {{ new Date().getFullYear() }} {{ commonData.website_name }}</span>
        </footer>
      </div>

      <!-- 验证码 -->
      <captcha-dialog ref="captcha" :is-show-captcha="isShowCaptcha" captcha-id="regist-captcha"
        @get-captcha-data="getData" @captcha-cancel="captchaCancel"></captcha-dialog>
    </div>
  </div>
  <!-- =======页面独有======= -->
  <script src="/{$template_catalog}/template/{$themes}/components/countDownButton/countDownButton.js"></script>
  <script src="/{$template_catalog}/template/{$themes}/js/common/crypto-js.min.js"></script>
  <script src="/{$template_catalog}/template/{$themes}/js/common/jquery.mini.js"></script>
  <script src="/{$template_catalog}/template/{$themes}/components/captchaDialog/captchaDialog.js"></script>
  <script src="/common/passwordStrength.js"></script>
  <script>(function () { function fbFixGroup() { document.querySelectorAll(".input-with-select").forEach(function (el) { el.style.setProperty("display", "flex", "important"); }); } window.addEventListener("load", fbFixGroup); new MutationObserver(fbFixGroup).observe(document.getElementById("regist"), { subtree: true, childList: true }); })();</script>
  <script>if (history.scrollRestoration !== undefined) { history.scrollRestoration = "manual"; } window.addEventListener("load", function () { window.scrollTo(0, 0); });</script>
  <script src="/{$template_catalog}/template/{$themes}/js/regist.js"></script>
  {include file="footer"}
